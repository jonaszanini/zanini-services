<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Transaction;
use Carbon\Carbon;

/**
 * Read only partner share payload. Uses SplitEngineService for figures and
 * strips tenant PII from rent rows.
 */
class PartnerShareReportService
{
    public function __construct(
        protected SplitEngineService $splitEngine
    ) {
    }

    /**
     * @return array{
     *     month: \Carbon\Carbon,
     *     figures: array<string, mixed>,
     *     tenant_rows: list<array{room_label: string, tenant_first_name: ?string, billed: float, received: float, unpaid: float}>,
     *     expense_rows: list<array{label: string, amount: float, paid: bool, is_owner_cost: bool}>,
     *     distribution_rows: list<array{partner: string, amount: float}>
     * }
     */
    public function buildForMonth(Carbon $month): array
    {
        $monthStart = $month->copy()->startOfMonth();
        $figures = $this->splitEngine->calculateForMonth($monthStart);

        return [
            'month' => $monthStart,
            'figures' => $figures,
            'tenant_rows' => $this->tenantRentRows($monthStart),
            'expense_rows' => $this->expenseRows($monthStart),
            'distribution_rows' => $this->distributionRows($monthStart),
        ];
    }

    /**
     * @return list<array{room_label: string, tenant_first_name: ?string, billed: float, received: float, unpaid: float}>
     */
    protected function tenantRentRows(Carbon $monthStart): array
    {
        $rentLines = Transaction::query()
            ->with(['assignment.room', 'assignment.guest'])
            ->whereDate('month', $monthStart->toDateString())
            ->where('type', Transaction::TYPE_RENT_INCOME)
            ->get();

        $rows = [];

        foreach ($rentLines->groupBy('assignment_id') as $assignmentId => $lines) {
            if (! $assignmentId) {
                continue;
            }

            /** @var \App\Models\MoorePark\Transaction $first */
            $first = $lines->first();
            $roomLabel = $this->publicRoomLabel($first->assignment);
            $tenantFirstName = $this->publicTenantFirstName($first->assignment);

            $billed = round($lines->sum(fn (Transaction $transaction) => $transaction->expectedAmount()), 2);
            $received = round((float) $lines
                ->where('status', Transaction::STATUS_PAID)
                ->sum('amount'), 2);

            $unpaid = 0.0;
            foreach ($lines as $transaction) {
                if ($transaction->status === Transaction::STATUS_PENDING
                    || $transaction->status === Transaction::STATUS_PENDING_ACCEPTANCE) {
                    $unpaid += $transaction->expectedAmount();
                    continue;
                }

                if ($transaction->status === Transaction::STATUS_PAID) {
                    $remaining = round($transaction->expectedAmount() - (float) $transaction->amount, 2);
                    if ($remaining >= 0.01) {
                        $unpaid += $remaining;
                    }
                }
            }

            $rows[] = [
                'room_label' => $roomLabel,
                'tenant_first_name' => $tenantFirstName,
                'billed' => $billed,
                'received' => $received,
                'unpaid' => round($unpaid, 2),
            ];
        }

        usort($rows, fn (array $a, array $b) => strcmp($a['room_label'], $b['room_label']));

        return $rows;
    }

    /**
     * @return list<array{label: string, amount: float, paid: bool, is_owner_cost: bool}>
     */
    protected function expenseRows(Carbon $monthStart): array
    {
        return Transaction::query()
            ->with(['utility'])
            ->whereDate('month', $monthStart->toDateString())
            ->whereIn('type', Transaction::EXPENSE_TYPES)
            ->orderBy('due_date')
            ->orderBy('id')
            ->get()
            ->map(function (Transaction $transaction) {
                $label = $transaction->utility?->name
                    ?? ($transaction->category ? (Transaction::CATEGORY_LABELS[$transaction->category] ?? 'Expense') : 'Expense');

                return [
                    'label' => $label,
                    'amount' => (float) $transaction->amount,
                    'paid' => $transaction->status === Transaction::STATUS_PAID,
                    'is_owner_cost' => (bool) $transaction->is_owner_cost,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{partner: string, amount: float}>
     */
    protected function distributionRows(Carbon $monthStart): array
    {
        return Transaction::query()
            ->whereDate('month', $monthStart->toDateString())
            ->where('type', Transaction::TYPE_DISTRIBUTION)
            ->where('status', Transaction::STATUS_PAID)
            ->orderBy('id')
            ->get()
            ->map(fn (Transaction $transaction) => [
                'partner' => Transaction::partnerLabel((string) $transaction->partner),
                'amount' => (float) $transaction->amount,
            ])
            ->values()
            ->all();
    }

    protected function publicRoomLabel(?Assignment $assignment): string
    {
        if ($assignment === null) {
            return 'Room';
        }

        if ($assignment->room !== null) {
            return $assignment->room->name;
        }

        if ($assignment->guest !== null) {
            $parts = preg_split('/\s+/', trim($assignment->guest->name)) ?: [];

            return $parts[0] !== '' ? $parts[0] : 'Tenant';
        }

        return 'Tenant';
    }

    protected function publicTenantFirstName(?Assignment $assignment): ?string
    {
        if ($assignment?->guest === null) {
            return null;
        }

        $parts = preg_split('/\s+/', trim($assignment->guest->name)) ?: [];
        $first = $parts[0] ?? '';

        return $first !== '' ? $first : null;
    }
}