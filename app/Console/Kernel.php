<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Documents intent for hosts that *do* offer a real crontab. On
        // shared hosting without one, GET /cron/run?token=... (see
        // CronController) triggers the same command via an external
        // scheduler such as cron-job.org.
        $schedule->command('automations:run-daily')->dailyAt('06:00')->timezone('America/Toronto');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
