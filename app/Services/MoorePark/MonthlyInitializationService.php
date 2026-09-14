<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Deposit;
use App\Models\MoorePark\Transaction;
use App\Models\MoorePark\Utility;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Monthly Initialization" core flow: on the 1st of each month, generate
 * pending rent transactions for every active lease and pending expense
 * transactions for every active utility. Idempotent - safe to re-run for
 * the same month (e.g. after a partial failure) without creating
 * duplicates.
 */
class MonthlyInitializationService
{
    public function runForMonth(Carbon $month): array
    {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $utilityTransactions = $this->initializeUtilities($monthStart);
        $rentTransactions = $this->initializeRent($monthStart, $monthEnd);

        return [
            'month' => $monthStart,
            'utility_transactions_created' => $utilityTransactions,
            'rent_transactions_created' => $rentTransactions,
        ];
    }

    /**
     * True when Initialize would still create rent or utility lines.
     */
    public function hasPendingWorkForMonth(Carbon $month): bool
    {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        return $this->hasPendingUtilityWork($monthStart)
            || $this->hasPendingRentWork($monthStart, $monthEnd);
    }

    protected function initializeUtilities(Carbon $monthStart): int
    {
        $created = 0;

        Utility::where('is_active', true)->each(function (Utility $utility) use ($monthStart, &$created) {
            $transaction = Transaction::firstOrCreate(
                [
                    'type' => Transaction::TYPE_UTILITY_EXPENSE,
                    'utility_id' => $utility->id,
                    'month' => $monthStart->toDateString(),
                ],
                [
                    'amount' => $utility->monthlyChargeAmount(),
                    'status' => Transaction::STATUS_PENDING,
                    'due_date' => $monthStart,
                    'description' => $utility->isVariableAmount()
                        ? "{$utility->name} - ".$monthStart->format('F Y').' (enter amount)'
                        : "{$utility->name} - ".$monthStart->format('F Y'),
                ]
            );

            if ($transaction->wasRecentlyCreated) {
                $created++;
            }
        });

        return $created;
    }

    protected function initializeRent(Carbon $monthStart, Carbon $monthEnd): int
    {
        $created = 0;

        $this->activeAssignmentsOverlapping($monthStart, $monthEnd)
            ->with('deposit')
            ->each(function (Assignment $assignment) use ($monthStart, $monthEnd, &$created) {
                if ($assignment->isWholePeriodPricing()) {
                    if ($this->createWholePeriodRentIfNeeded($assignment, $monthStart)) {
                        $created++;
                    }

                    return;
                }

                $existing = Transaction::where('type', Transaction::TYPE_RENT_INCOME)
                    ->where('assignment_id', $assignment->id)
                    ->where('month', $monthStart->toDateString())
                    ->first();

                if ($existing) {
                    return;
                }

                $amount = $assignment->rentAmountForMonth($monthStart);

                if ($amount <= 0) {
                    return;
                }

                $isFinalMonth = $assignment->end_date
                    && $assignment->end_date->between($monthStart, $monthEnd);

                $deposit = $assignment->deposit;
                $description = $this->rentDescription($assignment, $monthStart);

                if ($isFinalMonth && $deposit && $deposit->isHeld()) {
                    // Assumption for v1: the held deposit fully covers the
                    // final prorated rent (this is the normal case - the
                    // deposit was collected as one month's rent up front).
                    $transaction = Transaction::create([
                        'type' => Transaction::TYPE_RENT_INCOME,
                        'amount' => $amount,
                        'status' => Transaction::STATUS_PAID,
                        'month' => $monthStart,
                        'due_date' => $monthStart,
                        'paid_at' => now(),
                        'assignment_id' => $assignment->id,
                        'description' => 'Final month rent - covered by last-month deposit',
                    ]);

                    $deposit->update([
                        'status' => Deposit::STATUS_APPLIED,
                        'applied_transaction_id' => $transaction->id,
                        'applied_at' => now(),
                    ]);
                } else {
                    Transaction::create([
                        'type' => Transaction::TYPE_RENT_INCOME,
                        'amount' => $amount,
                        'status' => Transaction::STATUS_PENDING,
                        'month' => $monthStart,
                        'due_date' => $monthStart,
                        'assignment_id' => $assignment->id,
                        'description' => $description,
                    ]);
                }

                $created++;
            });

        return $created;
    }

    /**
     * Whole-period stays are billed once for the entire stay (not monthly).
     * The single rent transaction is created in the stay's start month.
     */
    protected function createWholePeriodRentIfNeeded(Assignment $assignment, Carbon $monthStart): bool
    {
        if (! $this->needsWholePeriodRent($assignment, $monthStart)) {
            return false;
        }

        Transaction::create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => (float) $assignment->period_rent,
            'status' => Transaction::STATUS_PENDING,
            'month' => $monthStart,
            'due_date' => $assignment->start_date,
            'assignment_id' => $assignment->id,
            'description' => sprintf(
                'Short-term stay rent (%s – %s)',
                $assignment->start_date->format('M j'),
                $assignment->end_date ? $assignment->end_date->format('M j, Y') : 'n/a'
            ),
        ]);

        return true;
    }

    protected function hasPendingUtilityWork(Carbon $monthStart): bool
    {
        return Utility::where('is_active', true)
            ->whereDoesntHave('transactions', function ($query) use ($monthStart) {
                $query->where('type', Transaction::TYPE_UTILITY_EXPENSE)
                    ->whereDate('month', $monthStart->toDateString());
            })
            ->exists();
    }

    protected function hasPendingRentWork(Carbon $monthStart, Carbon $monthEnd): bool
    {
        $pending = false;

        $this->activeAssignmentsOverlapping($monthStart, $monthEnd)
            ->each(function (Assignment $assignment) use ($monthStart, &$pending) {
                if ($assignment->isWholePeriodPricing()) {
                    if ($this->needsWholePeriodRent($assignment, $monthStart)) {
                        $pending = true;

                        return false;
                    }

                    return;
                }

                $alreadyBilled = Transaction::where('type', Transaction::TYPE_RENT_INCOME)
                    ->where('assignment_id', $assignment->id)
                    ->whereDate('month', $monthStart->toDateString())
                    ->exists();

                if ($alreadyBilled || $assignment->rentAmountForMonth($monthStart) <= 0) {
                    return;
                }

                $pending = true;

                return false;
            });

        return $pending;
    }

    protected function rentDescription(Assignment $assignment, Carbon $monthStart): string
    {
        if ($assignment->isDailyPricing()) {
            $nights = $assignment->nightsInMonth($monthStart);

            return sprintf(
                'Daily rent - %d %s × $%s',
                $nights,
                $nights === 1 ? 'night' : 'nights',
                number_format((float) $assignment->daily_rent, 2)
            );
        }

        return 'Rent - '.$monthStart->format('F Y');
    }

    protected function needsWholePeriodRent(Assignment $assignment, Carbon $monthStart): bool
    {
        $alreadyBilled = Transaction::where('type', Transaction::TYPE_RENT_INCOME)
            ->where('assignment_id', $assignment->id)
            ->exists();

        if ($alreadyBilled) {
            return false;
        }

        $startMonth = $assignment->start_date->copy()->startOfMonth();

        if (! $startMonth->equalTo($monthStart)) {
            return false;
        }

        return (float) $assignment->period_rent > 0;
    }

    protected function activeAssignmentsOverlapping(Carbon $monthStart, Carbon $monthEnd): Builder
    {
        return Assignment::query()
            ->where('status', Assignment::STATUS_ACTIVE)
            ->where('start_date', '<=', $monthEnd)
            ->where(function ($query) use ($monthStart) {
                $query->whereNull('end_date')->orWhere('end_date', '>=', $monthStart);
            });
    }
}
