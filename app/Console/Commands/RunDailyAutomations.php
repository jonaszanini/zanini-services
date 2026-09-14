<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Central place to register daily automation jobs. Add each new job's
 * class to $jobs below (or call a Service directly) and it will run both
 * from `php artisan automations:run-daily` and from the HTTP cron trigger
 * (GET /cron/run) used on shared hosting without a reliable crontab.
 */
class RunDailyAutomations extends Command
{
    protected $signature = 'automations:run-daily';

    protected $description = 'Run all registered daily automation jobs for Zanini Services.';

    /**
     * Register daily automation callables here as the app grows, e.g.:
     *   fn () => app(SomeReminderService::class)->sendDueReminders(),
     *
     * @var array<int, callable>
     */
    protected array $jobs = [];

    public function handle(): int
    {
        $this->info('Running daily automations...');

        if (empty($this->jobs)) {
            $this->line('No automations registered yet.');

            return self::SUCCESS;
        }

        foreach ($this->jobs as $job) {
            $job();
        }

        $this->info('Daily automations completed.');

        return self::SUCCESS;
    }
}
