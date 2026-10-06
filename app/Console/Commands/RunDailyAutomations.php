<?php

namespace App\Console\Commands;

use App\Services\MoorePark\AssignmentService;
use App\Services\MoorePark\MonthlyInitializationService;
use Illuminate\Console\Command;

/**
 * Central place to register daily automation jobs. Add each new job's
 * closure to registeredJobs() as the app grows and it will run both from
 * `php artisan automations:run-daily` and from the HTTP cron trigger
 * (GET /cron/run) used on shared hosting without a reliable crontab.
 */
class RunDailyAutomations extends Command
{
    protected $signature = 'automations:run-daily';

    protected $description = 'Run all registered daily automation jobs for Zanini Services.';

    public function handle(): int
    {
        $this->info('Running daily automations...');

        $jobs = $this->registeredJobs();

        if (empty($jobs)) {
            $this->line('No automations registered yet.');

            return self::SUCCESS;
        }

        foreach ($jobs as $label => $job) {
            $this->line("- {$label}");
            $job();
        }

        $this->info('Daily automations completed.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, callable>
     */
    protected function registeredJobs(): array
    {
        return [
            'Moore Park: close stays whose move-out date has passed' => function () {
                app(AssignmentService::class)->expireCompletedStays();
            },
            'Moore Park: monthly initialization (rent + utility transactions)' => function () {
                // Only actually generate anything on the 1st - the service
                // itself is also idempotent, so running this daily is safe,
                // it just skips doing work on every other day.
                if (now()->day !== 1) {
                    return;
                }

                app(MonthlyInitializationService::class)->runForMonth(now());
            },
        ];
    }
}
