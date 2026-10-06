<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Setting;
use App\Models\MoorePark\Transaction;
use Carbon\Carbon;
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

        $transactions = Transaction::where('month', $monthStart->toDateString())->get();

        $estimatedIncome = (float) $transactions->whereIn('type', Transaction::INCOME_TYPES)->sum('amount');
        $estimatedExpenses = (float) $transactions->whereIn('type', Transaction::EXPENSE_TYPES)->sum('amount');

        $paid = $transactions->where('status', Transaction::STATUS_PAID);

        $realIncome = (float) $paid->whereIn('type', Transaction::INCOME_TYPES)->sum('amount');
        $realExpenses = (float) $paid->whereIn('type', Transaction::EXPENSE_TYPES)->sum('amount');

        $netBalance = round($realIncome - $realExpenses, 2);

        // Out-of-pocket reimbursements: paid expenses where a specific
        // partner personally fronted the cash. They get that money back
        // on top of their percentage share of the net balance.
        $reimbursements = [
            Transaction::PARTNER_LANDLORD => (float) $paid
                ->whereIn('type', Transaction::EXPENSE_TYPES)
                ->where('paid_by', Transaction::PARTNER_LANDLORD)
                ->sum('amount'),
            Transaction::PARTNER_MANAGER => (float) $paid
                ->whereIn('type', Transaction::EXPENSE_TYPES)
                ->where('paid_by', Transaction::PARTNER_MANAGER)
                ->sum('amount'),
        ];

        $totalReimbursements = round(array_sum($reimbursements), 2);

        $settings = Setting::current();
        $landlordPct = $settings->landlordPercentageDecimal();
        $managerPct = $settings->managerPercentageDecimal();

        // The pool to split is the net balance (real income minus real expenses).
        // This represents the economic profit of the property for the month.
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
    public function recordManagerDistribution(Carbon $month, float $managerReceivedAmount, ?string $notes = null): array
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

        return DB::transaction(function () use ($monthStart, $managerReceivedAmount, $landlordAmount, $totalPool, $notes) {
            $manager = Transaction::create([
                'type' => Transaction::TYPE_DISTRIBUTION,
                'amount' => $managerReceivedAmount,
                'expected_amount' => $managerReceivedAmount,
                'status' => Transaction::STATUS_PAID,
                'month' => $monthStart,
                'paid_at' => now(),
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
                'paid_at' => now(),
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
