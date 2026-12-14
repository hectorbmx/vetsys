<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\VisitGoogleCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VisitGoogleCalendarController extends Controller
{
    public function connect(Request $request, VisitGoogleCalendar $calendar)
    {
        abort_unless($calendar->configured(), 503);

        $state = Str::random(64);
        $request->session()->put('visit_google_oauth', [
            'state' => $state,
            'user' => $request->user()->id,
            'tenant' => $request->user()->tenant_id,
            'expires' => now()->addMinutes(10)->getTimestamp(),
        ]);

        return redirect()->away($calendar->authorizationUrl($state));
    }

    public function callback(Request $request, VisitGoogleCalendar $calendar)
    {
        $flow = $request->session()->pull('visit_google_oauth');
        $state = $request->query('state');
        $user = $request->user();

        abort_unless($flow && is_string($state) && hash_equals($flow['state'], $state)
            && $flow['user'] === $user->id && $flow['tenant'] === $user->tenant_id
            && $flow['expires'] >= now()->getTimestamp(), 403);

        $code = $request->query('code');
        if (! $calendar->configured() || ! is_string($code) || $code === '' || $request->query('error')) {
            return redirect()->route('client.visit-planner.index')->with('error', 'La conexión con Google se canceló o no se pudo autorizar.');
        }

        try {
            $calendar->connect($user, $code);
        } catch (\DomainException $exception) {
            return redirect()->route('client.visit-planner.index')->with('error', $exception->getMessage());
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return redirect()->route('client.visit-planner.index')->with('error', 'El servidor de VetSys no pudo comunicarse con Google. Revisa su conexión y certificados HTTPS.');
        } catch (\Exception $exception) {
            \Illuminate\Support\Facades\Log::warning('No se completó la conexión de Google Calendar.', [
                'exception_type' => $exception::class,
            ]);
            return redirect()->route('client.visit-planner.index')->with('error', 'No se pudo conectar Google Calendar. Intenta de nuevo.');
        }

        return redirect()->route('client.visit-planner.index')->with('success', 'Google Calendar conectado. Puedes sincronizar tus visitas ahora.');
    }

    public function sync(Request $request, VisitGoogleCalendar $calendar)
    {
        abort_unless($calendar->configured(), 503);
        $data = $request->validate([
            'vista' => ['required', 'in:dia,semana,mes'],
            'fecha' => ['required', 'date_format:Y-m-d'],
        ]);
        $date = \Carbon\CarbonImmutable::parse($data['fecha'], $calendar->timezone($request->user()));
        [$start, $end] = match ($data['vista']) {
            'dia' => [$date, $date],
            'mes' => [$date->startOfMonth(), $date->endOfMonth()],
            default => [$date->startOfWeek(1), $date->endOfWeek(0)],
        };
        $changed = $calendar->sync($request->user(), [$start->toDateString(), $end->toDateString()]);

        return redirect()->route('client.visit-planner.index', $data)->with(
            $changed === null ? 'error' : 'success',
            match ($changed) {
                null => 'La sincronización no terminó. Revisa el estado de Google Calendar.',
                0 => 'Google Calendar está al día. No hubo visitas nuevas ni cambios que publicar.',
                1 => 'Se actualizó 1 evento en Google Calendar.',
                default => "Se actualizaron {$changed} eventos en Google Calendar.",
            },
        );
    }

    public function disconnect(Request $request, VisitGoogleCalendar $calendar)
    {
        try {
            $calendar->disconnect($request->user());
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return redirect()->route('client.visit-planner.index')->with('error', 'Hay una sincronización en curso. Intenta desconectar en unos segundos.');
        }

        return redirect()->route('client.visit-planner.index')->with('success', 'Google Calendar desconectado.');
    }
}
