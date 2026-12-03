<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Deposit;
use App\Models\MoorePark\Transaction;
use App\Models\MoorePark\Utility;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;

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
            if ($this->utilityLineExists($utility, $monthStart)) {
                return;
            }

            $this->createUtilityLineTransaction($utility, $monthStart);

            $created++;
        });

        return $created;
    }

    /**
     * Create any missing daily / flat-stay rent lines that overlap this month.
     * Ended stays are included so a past booking still appears on the ledger.
     */
    public function ensureShortTermRentForMonth(Carbon $month): int
    {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $created = 0;

        $this->assignmentsOverlapping($monthStart, $monthEnd)
            ->whereIn('rent_pricing_mode', [Assignment::PRICING_DAILY, Assignment::PRICING_WHOLE_PERIOD])
            ->with('deposit')
            ->each(function (Assignment $assignment) use ($monthStart, $monthEnd, &$created) {
                if ($this->createRentForAssignmentMonth($assignment, $monthStart, $monthEnd)) {
                    $created++;
                }
            });

        return $created;
    }

    /**
     * Bill every month a short-term stay covers (used when the assignment is created).
     */
    public function ensureRentForAssignment(Assignment $assignment): int
    {
        if ($assignment->isWholePeriodPricing()) {
            $monthStart = $assignment->start_date->copy()->startOfMonth();

            return $this->createRentForAssignmentMonth(
                $assignment,
                $monthStart,
                $monthStart->copy()->endOfMonth()
            ) ? 1 : 0;
        }

        if (! $assignment->isDailyPricing()) {
            return 0;
        }

        $cursor = $assignment->start_date->copy()->startOfMonth();
        $last = ($assignment->end_date ?? now())->copy()->startOfMonth();
        $created = 0;

        while ($cursor->lessThanOrEqualTo($last)) {
            if ($this->createRentForAssignmentMonth($assignment, $cursor->copy(), $cursor->copy()->endOfMonth())) {
                $created++;
            }

            $cursor->addMonth();
        }

        return $created;
    }

    protected function initializeRent(Carbon $monthStart, Carbon $monthEnd): int
    {
        $created = 0;

        $this->assignmentsOverlapping($monthStart, $monthEnd)
            ->with('deposit')
            ->each(function (Assignment $assignment) use ($monthStart, $monthEnd, &$created) {
                if ($this->createRentForAssignmentMonth($assignment, $monthStart, $monthEnd)) {
                    $created++;
                }
            });

        return $created;
    }

    protected function createRentForAssignmentMonth(Assignment $assignment, Carbon $monthStart, Carbon $monthEnd): bool
    {
        if ($assignment->isWholePeriodPricing()) {
            return $this->createWholePeriodRentIfNeeded($assignment, $monthStart);
        }

        $existing = Transaction::where('type', Transaction::TYPE_RENT_INCOME)
            ->where('assignment_id', $assignment->id)
            ->whereDate('month', $monthStart->toDateString())
            ->first();

        if ($existing) {
            return false;
        }

        $amount = $assignment->rentAmountForMonth($monthStart);

        if ($amount <= 0) {
            return false;
        }

        $isFinalMonth = $assignment->end_date
            && $assignment->end_date->between($monthStart, $monthEnd);

        $deposit = $assignment->deposit;
        $description = $this->rentDescription($assignment, $monthStart);

        if ($isFinalMonth && $deposit && $deposit->isHeld()) {
            $transaction = Transaction::create([
                'type' => Transaction::TYPE_RENT_INCOME,
                'amount' => $amount,
                'expected_amount' => $amount,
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
                'expected_amount' => $amount,
                'status' => Transaction::STATUS_PENDING,
                'month' => $monthStart,
                'due_date' => $monthStart,
                'assignment_id' => $assignment->id,
                'description' => $description,
            ]);
        }

        return true;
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

        $amount = (float) $assignment->period_rent;

        Transaction::create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => $amount,
            'expected_amount' => $amount,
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

    /**
     * Sync any missing recurring utilities for an already-initialized month.
     *
     * This is idempotent: it only adds utilities that are active but not yet
     * billed for the given month. Use when a new utility (e.g. Bell) was added
     * after a month was already initialized.
     */
    public function syncMissingUtilitiesForMonth(Carbon $month): int
    {
        $monthStart = $month->copy()->startOfMonth();

        return $this->initializeUtilities($monthStart);
    }

    /**
     * Active recurring utilities that do not yet have a utility line for this month.
     *
     * @return Collection<int, Utility>
     */
    public function missingUtilitiesForMonth(Carbon $month): Collection
    {
        $monthStart = $month->copy()->startOfMonth();

        return Utility::query()
            ->where('is_active', true)
            ->whereDoesntHave('transactions', function ($query) use ($monthStart) {
                $query->where('type', Transaction::TYPE_UTILITY_EXPENSE)
                    ->whereDate('month', $monthStart->toDateString());
            })
            ->orderBy('name')
            ->get()
            ->reject(fn (Utility $utility) => $this->utilityCoveredBySupplyExpenseForMonth($monthStart, $utility))
            ->values();
    }

    public function utilityCoveredBySupplyExpenseForMonth(Carbon $monthStart, Utility $utility): bool
    {
        return Transaction::query()
            ->whereDate('month', $monthStart->toDateString())
            ->where('type', Transaction::TYPE_SUPPLY_EXPENSE)
            ->where('category', Transaction::CATEGORY_UTILITIES)
            ->get()
            ->contains(
                fn (Transaction $expense) => self::expenseDescriptionMatchesUtilityName(
                    $expense->description,
                    $utility->name
                )
            );
    }

    /**
     * Add one missing recurring utility line for an already-initialized month.
     */
    public function addUtilityLineForMonth(Carbon $month, Utility $utility): Transaction
    {
        if (! $utility->is_active) {
            throw new InvalidArgumentException('This utility is inactive and cannot be added to the ledger.');
        }

        $monthStart = $month->copy()->startOfMonth();

        if ($this->utilityLineExists($utility, $monthStart)) {
            throw new InvalidArgumentException(
                sprintf(
                    '%s already has a utility line for %s.',
                    $utility->name,
                    $monthStart->format('F Y')
                )
            );
        }

        if ($this->utilityCoveredBySupplyExpenseForMonth($monthStart, $utility)) {
            throw new InvalidArgumentException(
                sprintf('%s is already covered by an expense this month.', $utility->name)
            );
        }

        return $this->createUtilityLineTransaction($utility, $monthStart);
    }

    public static function expenseDescriptionMatchesUtilityName(?string $description, string $utilityName): bool
    {
        return Str::lower(trim((string) $description)) === Str::lower(trim($utilityName));
    }

    protected function utilityLineExists(Utility $utility, Carbon $monthStart): bool
    {
        return Transaction::where('type', Transaction::TYPE_UTILITY_EXPENSE)
            ->where('utility_id', $utility->id)
            ->whereDate('month', $monthStart)
            ->exists();
    }

    protected function createUtilityLineTransaction(Utility $utility, Carbon $monthStart): Transaction
    {
        $charge = $utility->monthlyChargeAmount();

        return Transaction::create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'utility_id' => $utility->id,
            'month' => $monthStart,
            'amount' => $charge,
            'expected_amount' => $charge,
            'status' => Transaction::STATUS_PENDING,
            'due_date' => $monthStart,
            'description' => $utility->isVariableAmount()
                ? "{$utility->name} - ".$monthStart->format('F Y').' (enter amount)'
                : "{$utility->name} - ".$monthStart->format('F Y'),
        ]);
    }

    /**
     * Check if there are missing utilities for a month that could be synced.
     */
    public function hasMissingUtilitiesForMonth(Carbon $month): bool
    {
        return $this->hasPendingUtilityWork($month->copy()->startOfMonth());
    }

    protected function hasPendingRentWork(Carbon $monthStart, Carbon $monthEnd): bool
    {
        $pending = false;

        $this->assignmentsOverlapping($monthStart, $monthEnd)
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

    protected function assignmentsOverlapping(Carbon $monthStart, Carbon $monthEnd): Builder
    {
        return Assignment::query()
            ->whereIn('status', [Assignment::STATUS_ACTIVE, Assignment::STATUS_ENDED])
            ->where('start_date', '<=', $monthEnd)
            ->where(function ($query) use ($monthStart) {
                $query->whereNull('end_date')->orWhere('end_date', '>=', $monthStart);
            });
    }
}
