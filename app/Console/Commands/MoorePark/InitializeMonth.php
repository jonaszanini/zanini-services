<?php

namespace App\Console\Commands\MoorePark;

use App\Services\MoorePark\MonthlyInitializationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class InitializeMonth extends Command
{
    protected $signature = 'moorepark:initialize-month {--month=}';

    protected $description = 'Generate pending rent and utility transactions for the given (or current) month.';

    public function handle(MonthlyInitializationService $service): int
    {
        $month = $this->option('month')
            ? Carbon::parse($this->option('month'))
            : now();

        $result = $service->runForMonth($month);

        $this->info(sprintf(
            'Moore Park: initialized %s - %d rent transaction(s), %d utility transaction(s) created.',
            $result['month']->format('F Y'),
            $result['rent_transactions_created'],
            $result['utility_transactions_created']
        ));

        return self::SUCCESS;
    }
}
