<?php

namespace App\Console;

use App\Jobs\ExpireAppointmentProposals;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('statements:generate-monthly')->dailyAt('01:00');
        $schedule->command('tenants:send-pending-payment-reminders')
            ->dailyAt('09:00')
            ->timezone('America/Mexico_City')
            ->withoutOverlapping();
        $schedule->command('visit-planner:sync-google')->everyFiveMinutes()->withoutOverlapping();
        $schedule->job(new ExpireAppointmentProposals)
            ->everyFiveMinutes()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
