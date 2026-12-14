<?php

namespace App\Console\Commands;

use App\Models\VisitCalendarConnection;
use App\Services\VisitGoogleCalendar;
use Illuminate\Console\Command;

class SyncVisitGoogleCalendars extends Command
{
    protected $signature = 'visit-planner:sync-google';

    protected $description = 'Sincroniza las visitas con los calendarios de Google conectados';

    public function handle(VisitGoogleCalendar $calendar): int
    {
        if (! $calendar->configured()) {
            return self::SUCCESS;
        }

        VisitCalendarConnection::whereNotNull('refresh_token')->with('user')->chunkById(50, function ($connections) use ($calendar) {
            foreach ($connections as $connection) {
                $user = $connection->user;
                if ($user && (int) $user->tenant_id === (int) $connection->tenant_id) {
                    $calendar->sync($user);
                }
            }
        });

        return self::SUCCESS;
    }
}
