<?php

namespace App\Services;

use App\Models\PlannedVisit;
use App\Models\User;
use App\Models\VisitCalendarConnection;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use DomainException;

class VisitGoogleCalendar
{
    public const SCOPE = 'https://www.googleapis.com/auth/calendar.app.created';

    public function configured(): bool
    {
        return filled(config('services.visit_google_calendar.client_id'))
            && filled(config('services.visit_google_calendar.client_secret'));
    }

    public function authorizationUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.visit_google_calendar.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function connection(User $user): ?VisitCalendarConnection
    {
        return VisitCalendarConnection::where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)->first();
    }

    public function connect(User $user, string $code): void
    {
        Cache::lock($this->lockKey($user), 600)->block(3, function () use ($user, $code) {
            $tokens = $this->token([
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $this->redirectUri(),
            ]);
            if (empty($tokens['refresh_token'])) {
                throw new DomainException('Google no concedió acceso sin conexión. Vuelve a conectar y acepta el permiso de Calendar.');
            }

            $connection = $this->connection($user);
            $calendarId = $connection?->calendar_id;
            $client = $this->client($tokens['access_token']);

            if ($calendarId) {
                $existing = $client->get('calendars/'.rawurlencode($calendarId));
                if (in_array($existing->status(), [403, 404, 410], true)) {
                    $calendarId = null;
                } elseif (! $existing->successful()) {
                    throw new RuntimeException('Google no pudo comprobar el calendario.');
                }
            }

            if (! $calendarId) {
                $calendar = $client->post('calendars', [
                    'summary' => 'Visitas VetSys',
                    'timeZone' => $this->timezone($user),
                ]);
                $calendarId = $calendar->json('id');
                if (! $calendar->successful() || ! is_string($calendarId) || $calendarId === '') {
                    $reasons = collect($calendar->json('error.details', []))->pluck('reason')
                        ->merge(collect($calendar->json('error.errors', []))->pluck('reason'));
                    if ($reasons->intersect(['SERVICE_DISABLED', 'accessNotConfigured'])->isNotEmpty()) {
                        throw new DomainException('Habilita Google Calendar API en el proyecto de Google Cloud que contiene el cliente OAuth de VetSys y vuelve a conectar.');
                    }
                    if ($calendar->forbidden()) {
                        throw new DomainException('Google no permitió crear el calendario. Revisa el permiso de Calendar de la cuenta y vuelve a conectar.');
                    }

                    throw new DomainException('Google no pudo crear el calendario (HTTP '.$calendar->status().').');
                }
            }

            ($connection ?? new VisitCalendarConnection([
                'tenant_id' => $user->tenant_id,
                'user_id' => $user->id,
            ]))->fill([
                'calendar_id' => $calendarId,
                'refresh_token' => $tokens['refresh_token'],
                'last_synced_at' => null,
                'sync_error' => null,
            ])->save();
        });
    }

    public function disconnect(User $user): void
    {
        Cache::lock($this->lockKey($user), 600)->block(3, function () use ($user) {
            $this->connection($user)?->update([
                'refresh_token' => null,
                'last_synced_at' => null,
                'sync_error' => null,
            ]);
        });
    }

    public function sync(User $user, ?array $visibleRange = null): ?int
    {
        $result = Cache::lock($this->lockKey($user), 600)->get(function () use ($user, $visibleRange) {
            $connection = $this->connection($user);
            if (! $connection?->refresh_token || ! $user->can('view-visit-planner')) {
                return null;
            }

            try {
                $tokens = $this->token([
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $connection->refresh_token,
                ]);
                if (! empty($tokens['refresh_token'])) {
                    $connection->update(['refresh_token' => $tokens['refresh_token']]);
                }
                $client = $this->client($tokens['access_token']);
                $timezone = $this->timezone($user);
                $today = CarbonImmutable::today($timezone)->toDateString();

                $changed = 0;
                PlannedVisit::where('tenant_id', $user->tenant_id)->where('created_by', $user->id)
                    ->where(function ($query) use ($today, $visibleRange) {
                        $query->where('visit_date', '>=', $today)->orWhereNotNull('google_calendar_hash');
                        if ($visibleRange !== null) {
                            $query->orWhereBetween('visit_date', $visibleRange);
                        }
                    })
                    ->chunkById(100, function ($visits) use ($client, $connection, $timezone, &$changed) {
                        foreach ($visits as $visit) {
                            $changed += (int) $this->syncVisit($client, $connection, $visit, $timezone);
                        }
                    });

                $connection->update(['last_synced_at' => now(), 'sync_error' => null]);

                return $changed;
            } catch (\Exception) {
                $connection->update(['sync_error' => 'No se pudo sincronizar. Reintenta o vuelve a conectar Google Calendar.']);

                return null;
            }
        });

        return $result === false ? null : $result;
    }

    public function fingerprint(VisitCalendarConnection $connection, PlannedVisit $visit, string $timezone): string
    {
        return hash('sha256', json_encode([
            $connection->calendar_id,
            $visit->cancelled_at !== null,
            $this->event($visit, $timezone),
        ], JSON_THROW_ON_ERROR));
    }

    public function timezone(User $user): string
    {
        return $user->tenant->appointmentSetting?->timezone ?: 'America/Mexico_City';
    }

    private function syncVisit(PendingRequest $client, VisitCalendarConnection $connection, PlannedVisit $visit, string $timezone): bool
    {
        $hash = $this->fingerprint($connection, $visit, $timezone);
        if ($visit->google_calendar_hash === $hash || ($visit->cancelled_at && ! $visit->google_calendar_hash)) {
            return false;
        }

        $events = 'calendars/'.rawurlencode($connection->calendar_id).'/events';
        $eventId = 'v'.str_pad(dechex($visit->id), 4, '0', STR_PAD_LEFT);
        $path = $events.'/'.$eventId;
        if ($visit->cancelled_at) {
            $result = $client->delete($path);
            if (! $result->successful() && ! in_array($result->status(), [404, 410], true)) {
                throw new RuntimeException('Google no pudo quitar el evento.');
            }
        } else {
            $event = $this->event($visit, $timezone);
            $result = $client->patch($path, $event);
            if ($result->status() === 404) {
                $result = $client->post($events, ['id' => $eventId] + $event);
                if ($result->status() === 409) {
                    $result = $client->patch($path, $event);
                }
            }
            if (! $result->successful()) {
                throw new RuntimeException('Google no pudo guardar el evento.');
            }
        }

        PlannedVisit::whereKey($visit->id)->update(['google_calendar_hash' => $hash]);

        return true;
    }

    private function event(PlannedVisit $visit, string $timezone): array
    {
        $date = $visit->visit_date->toDateString();

        if ($visit->visit_time) {
            $start = CarbonImmutable::parse($date.' '.$visit->visit_time, $timezone);
            $range = [
                'start' => ['dateTime' => $start->toRfc3339String(), 'timeZone' => $timezone],
                'end' => ['dateTime' => $start->addMinutes(30)->toRfc3339String(), 'timeZone' => $timezone],
            ];
        } else {
            $range = [
                'start' => ['date' => $date],
                'end' => ['date' => CarbonImmutable::parse($date, $timezone)->addDay()->toDateString()],
            ];
        }

        return $range + [
            'summary' => 'Visita VetSys',
            'description' => rtrim(config('app.url'), '/').route('client.visit-planner.index', ['vista' => 'dia', 'fecha' => $date], false),
            'visibility' => 'private',
        ];
    }

    private function token(array $params): array
    {
        $response = Http::asForm()->acceptJson()->timeout(10)->post('https://oauth2.googleapis.com/token', $params + [
            'client_id' => config('services.visit_google_calendar.client_id'),
            'client_secret' => config('services.visit_google_calendar.client_secret'),
        ]);

        if (! $response->successful() || ! is_string($response->json('access_token')) || $response->json('access_token') === '') {
            if ($params['grant_type'] === 'authorization_code') {
                throw new DomainException(match ($response->json('error')) {
                    'invalid_client' => 'Google rechazó las credenciales OAuth de VetSys. Revisa el ID y el secreto del servidor.',
                    'invalid_grant' => 'Google rechazó el código de autorización. Inicia la conexión de nuevo desde el Planificador.',
                    default => 'Google no entregó el acceso al calendario (HTTP '.$response->status().').',
                });
            }

            throw new RuntimeException('Google no concedió acceso al calendario.');
        }

        return $response->json();
    }

    private function client(string $accessToken): PendingRequest
    {
        return Http::baseUrl('https://www.googleapis.com/calendar/v3')
            ->withToken($accessToken)->acceptJson()->timeout(10);
    }

    private function redirectUri(): string
    {
        return config('services.visit_google_calendar.redirect_uri') ?: route('client.visit-planner.google.callback');
    }

    private function lockKey(User $user): string
    {
        return 'visit-google-calendar:'.$user->tenant_id.':'.$user->id;
    }
}
