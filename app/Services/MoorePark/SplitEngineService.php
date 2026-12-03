<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Setting;
use App\Models\MoorePark\ShortStay;
use App\Models\MoorePark\Transaction;
use App\Models\MoorePark\Utility;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Core financial engine for Moore Park.
 *
 * Two responsibilities:
 * 1. calculateForMonth() - read-only dashboard numbers: estimated vs real
 *    income/expenses, net balance, and each partner's split after
 *    reimbursements and already-logged distributions.
 * 2. recordManagerDistribution() - the "reverse percentage" calculation:
 *    the manager logs what they actually *received* (their cut), and the
 *    landlord's matching cut is derived from it and recorded alongside it.
 */
class SplitEngineService
{
    public function calculateForMonth(Carbon $month): array
    {
        $monthStart = $month->copy()->startOfMonth();

        $transactions = Transaction::whereDate('month', $monthStart->toDateString())->get();

        $estimatedIncome = (float) $transactions->whereIn('type', Transaction::INCOME_TYPES)->sum('amount');
        $estimatedExpenses = $this->estimatedExpensesForMonth($monthStart, $transactions);

        $paid = $transactions->where('status', Transaction::STATUS_PAID);

        // Credit payments are excluded from real income because the money was
        // already counted when the credit was received (overpayment/deposit).
        $realIncome = (float) $paid
            ->whereIn('type', Transaction::INCOME_TYPES)
            ->where('payment_method', '!=', Transaction::METHOD_CREDIT)
            ->sum('amount');

        // Add short-stay payouts received this month.
        $shortStayPayouts = ShortStay::query()
            ->where('is_paid', true)
            ->whereNotNull('payout_date')
            ->whereYear('payout_date', $monthStart->year)
            ->whereMonth('payout_date', $monthStart->month)
            ->get();

        $shortStayIncome = (float) $shortStayPayouts->sum(fn ($s) => $s->totalAmount());
        $realIncome += $shortStayIncome;

        // Separate partnership expenses from owner costs.
        // Owner costs are excluded from the partnership expense pool.
        $partnershipExpenses = $paid
            ->whereIn('type', Transaction::EXPENSE_TYPES)
            ->filter(fn ($t) => ! $t->is_owner_cost);

        $ownerCostTransactions = $paid
            ->whereIn('type', Transaction::EXPENSE_TYPES)
            ->filter(fn ($t) => $t->is_owner_cost);

        $realExpenses = (float) $partnershipExpenses->sum('amount');
        $ownerCostsTotal = (float) $ownerCostTransactions->sum('amount');
        $ownerContributionTotal = (float) $ownerCostTransactions->sum('owner_contribution');

        $netBalance = round($realIncome - $realExpenses, 2);

        // Out-of-pocket reimbursements for PARTNERSHIP expenses only.
        // Owner cost reimbursements are tracked separately.
        $reimbursements = [
            Transaction::PARTNER_LANDLORD => (float) $partnershipExpenses
                ->where('paid_by', Transaction::PARTNER_LANDLORD)
                ->sum('amount'),
            Transaction::PARTNER_MANAGER => (float) $partnershipExpenses
                ->where('paid_by', Transaction::PARTNER_MANAGER)
                ->sum('amount'),
        ];

        // Owner cost reimbursements: what each partner paid out of pocket for
        // owner costs, minus any owner contributions already received.
        $ownerCostReimbursements = [
            Transaction::PARTNER_LANDLORD => (float) $ownerCostTransactions
                ->where('paid_by', Transaction::PARTNER_LANDLORD)
                ->sum(fn ($t) => (float) $t->amount - (float) ($t->owner_contribution ?? 0)),
            Transaction::PARTNER_MANAGER => (float) $ownerCostTransactions
                ->where('paid_by', Transaction::PARTNER_MANAGER)
                ->sum(fn ($t) => (float) $t->amount - (float) ($t->owner_contribution ?? 0)),
        ];

        $totalReimbursements = round(array_sum($reimbursements), 2);

        $settings = Setting::current();
        $landlordPct = $settings->landlordPercentageDecimal();
        $managerPct = $settings->managerPercentageDecimal();

        // The pool to split is the net balance (real income minus partnership expenses).
        // Owner costs are excluded from this calculation.
        // Reimbursements are paid on top of the split share, not subtracted from
        // the pool first — otherwise out-of-pocket expenses get double-counted.
        $splitShare = [
            Transaction::PARTNER_LANDLORD => round($netBalance * $landlordPct, 2),
            Transaction::PARTNER_MANAGER => round($netBalance * $managerPct, 2),
        ];

        $totalShare = [
            Transaction::PARTNER_LANDLORD => round($reimbursements[Transaction::PARTNER_LANDLORD] + $splitShare[Transaction::PARTNER_LANDLORD], 2),
            Transaction::PARTNER_MANAGER => round($reimbursements[Transaction::PARTNER_MANAGER] + $splitShare[Transaction::PARTNER_MANAGER], 2),
        ];

        $distributed = [
            Transaction::PARTNER_LANDLORD => (float) $paid
                ->where('type', Transaction::TYPE_DISTRIBUTION)
                ->where('partner', Transaction::PARTNER_LANDLORD)
                ->sum('amount'),
            Transaction::PARTNER_MANAGER => (float) $paid
                ->where('type', Transaction::TYPE_DISTRIBUTION)
                ->where('partner', Transaction::PARTNER_MANAGER)
                ->sum('amount'),
        ];

        $partialRentLines = $transactions->filter(function (Transaction $transaction) {
            if ($transaction->type !== Transaction::TYPE_RENT_INCOME || $transaction->status !== Transaction::STATUS_PAID) {
                return false;
            }

            return round($transaction->expectedAmount() - (float) $transaction->amount, 2) >= 0.01;
        });

        $partialRentPaid = round((float) $partialRentLines->sum('amount'), 2);
        $partialRentExpected = round($partialRentLines->sum(function (Transaction $transaction) {
            return $transaction->expectedAmount();
        }), 2);

        $remainingToDistribute = [
            Transaction::PARTNER_LANDLORD => round($totalShare[Transaction::PARTNER_LANDLORD] - $distributed[Transaction::PARTNER_LANDLORD], 2),
            Transaction::PARTNER_MANAGER => round($totalShare[Transaction::PARTNER_MANAGER] - $distributed[Transaction::PARTNER_MANAGER], 2),
        ];

        return [
            'month' => $monthStart,
            'estimated_income' => $estimatedIncome,
            'estimated_expenses' => $estimatedExpenses,
            'estimated_net' => round($estimatedIncome - $estimatedExpenses, 2),
            'real_income' => $realIncome,
            'real_expenses' => $realExpenses,
            'net_balance' => $netBalance,
            'reimbursements' => $reimbursements,
            'total_reimbursements' => $totalReimbursements,
            'split_percentages' => [
                Transaction::PARTNER_LANDLORD => (float) $settings->landlord_split_percentage,
                Transaction::PARTNER_MANAGER => (float) $settings->manager_split_percentage,
            ],
            'split_share' => $splitShare,
            'total_share' => $totalShare,
            'distributed' => $distributed,
            'remaining_to_distribute' => $remainingToDistribute,
            'owner_costs' => [
                'total' => round($ownerCostsTotal, 2),
                'owner_contribution' => round($ownerContributionTotal, 2),
                'owed_by_owner' => round($ownerCostsTotal - $ownerContributionTotal, 2),
                'reimbursements' => [
                    Transaction::PARTNER_LANDLORD => round($ownerCostReimbursements[Transaction::PARTNER_LANDLORD], 2),
                    Transaction::PARTNER_MANAGER => round($ownerCostReimbursements[Transaction::PARTNER_MANAGER], 2),
                ],
            ],
            'short_stay_income' => round($shortStayIncome, 2),
            'short_stay_payouts' => $shortStayPayouts,
            'partial_rent_paid' => $partialRentPaid,
            'partial_rent_expected' => $partialRentExpected,
            'partial_rent_remaining' => round($partialRentExpected - $partialRentPaid, 2),
        ];
    }

    /**
     * The manager logs the amount they actually received from the landlord
     * (their percentage cut). This derives the landlord's matching cut in
     * reverse and records both as "distribution" transactions for the month.
     *
     * Example: manager receives $1000 as their 45% cut ->
     *   total pool = 1000 / 0.45 = 2222.22
     *   landlord's 55% cut = 2222.22 - 1000 = 1222.22
     */
    /**
     * Sum ledger expense lines, plus implied recurring utility charges for active
     * utilities that have no utility line this month. When a Utilities-category
     * expense name matches that utility, the expense already in the ledger is
     * counted once and the recurring estimate is skipped (avoids double count).
     */
    protected function estimatedExpensesForMonth(Carbon $monthStart, Collection $transactions): float
    {
        $fromLedger = (float) $transactions->whereIn('type', Transaction::EXPENSE_TYPES)->sum('amount');

        $billedUtilityIds = $transactions
            ->where('type', Transaction::TYPE_UTILITY_EXPENSE)
            ->pluck('utility_id')
            ->filter()
            ->unique();

        $utilitiesCategoryExpenses = $transactions
            ->where('type', Transaction::TYPE_SUPPLY_EXPENSE)
            ->where('category', Transaction::CATEGORY_UTILITIES);

        $impliedRecurring = 0.0;

        Utility::query()
            ->where('is_active', true)
            ->each(function (Utility $utility) use ($billedUtilityIds, $utilitiesCategoryExpenses, &$impliedRecurring) {
                if ($billedUtilityIds->contains($utility->id)) {
                    return;
                }

                $hasMatchingExpense = $utilitiesCategoryExpenses->contains(
                    fn (Transaction $expense) => MonthlyInitializationService::expenseDescriptionMatchesUtilityName(
                        $expense->description,
                        $utility->name
                    )
                );

                if ($hasMatchingExpense) {
                    return;
                }

                $impliedRecurring += $utility->monthlyChargeAmount();
            });

        return round($fromLedger + $impliedRecurring, 2);
    }

    public function recordManagerDistribution(Carbon $month, float $managerReceivedAmount, ?string $notes = null, ?Carbon $receivedOn = null): array
    {
        if ($managerReceivedAmount <= 0) {
            throw new InvalidArgumentException('The received amount must be greater than zero.');
        }

        $settings = Setting::current();
        $managerPct = $settings->managerPercentageDecimal();

        if ($managerPct <= 0) {
            throw new InvalidArgumentException(
                Transaction::partnerLabel(Transaction::PARTNER_MANAGER).' split percentage must be greater than zero to reverse-calculate the total pool.'
            );
        }

        $monthStart = $month->copy()->startOfMonth();
        $totalPool = round($managerReceivedAmount / $managerPct, 2);
        $landlordAmount = round($totalPool - $managerReceivedAmount, 2);

        if ($receivedOn === null) {
            throw new InvalidArgumentException('Date received is required.');
        }

        $paidAt = $receivedOn->copy()->endOfDay();

        return DB::transaction(function () use ($monthStart, $managerReceivedAmount, $landlordAmount, $totalPool, $notes, $paidAt) {
            $manager = Transaction::create([
                'type' => Transaction::TYPE_DISTRIBUTION,
                'amount' => $managerReceivedAmount,
                'expected_amount' => $managerReceivedAmount,
                'status' => Transaction::STATUS_PAID,
                'month' => $monthStart,
                'paid_at' => $paidAt,
                'partner' => Transaction::PARTNER_MANAGER,
                'description' => 'Partner profit distribution - '.Transaction::partnerLabel(Transaction::PARTNER_MANAGER).' share',
                'notes' => $notes,
            ]);

            $landlord = Transaction::create([
                'type' => Transaction::TYPE_DISTRIBUTION,
                'amount' => $landlordAmount,
                'expected_amount' => $landlordAmount,
                'status' => Transaction::STATUS_PAID,
                'month' => $monthStart,
                'paid_at' => $paidAt,
                'partner' => Transaction::PARTNER_LANDLORD,
                'description' => 'Partner profit distribution - '.Transaction::partnerLabel(Transaction::PARTNER_LANDLORD).' share (auto-calculated)',
                'notes' => $notes,
            ]);

            return [
                'total_pool' => $totalPool,
                'manager_transaction' => $manager,
                'landlord_transaction' => $landlord,
                'manager_amount' => $managerReceivedAmount,
                'landlord_amount' => $landlordAmount,
            ];
        });
    }
}
