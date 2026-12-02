<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\AuditLog;
use App\Models\MoorePark\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RentLedgerService
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {
    }

    public static function rentAmountValidationRules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public static function createRentLineValidationRules(): array
    {
        return [
            'assignment_id' => ['required', 'exists:MoorePark_Assignments,id'],
            'month' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'confirm_duplicate' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public static function removeRentValidationRules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function isUnpaidPendingRent(Transaction $transaction): bool
    {
        return $transaction->type === Transaction::TYPE_RENT_INCOME
            && $transaction->status === Transaction::STATUS_PENDING;
    }

    public function hasRecordedPayment(Transaction $transaction): bool
    {
        return in_array($transaction->status, [
            Transaction::STATUS_PAID,
            Transaction::STATUS_PENDING_ACCEPTANCE,
        ], true);
    }

    /**
     * Delete pending rent lines for months after the move-out month.
     * The move-out month is left alone (admin can edit or remove it).
     * Months that already have any payment are skipped entirely.
     */
    public function removeUnpaidRentAfterMoveOut(Assignment $assignment): int
    {
        if (! $assignment->end_date) {
            return 0;
        }

        $moveOutMonth = $assignment->end_date->copy()->startOfMonth();
        $removed = 0;

        $lines = Transaction::query()
            ->where('type', Transaction::TYPE_RENT_INCOME)
            ->where('assignment_id', $assignment->id)
            ->get()
            ->filter(function (Transaction $line) use ($moveOutMonth) {
                return $line->month->copy()->startOfMonth()->gt($moveOutMonth);
            })
            ->groupBy(function (Transaction $line) {
                return $line->month->copy()->startOfMonth()->toDateString();
            });

        foreach ($lines as $monthLines) {
            $hasPayment = $monthLines->contains(function (Transaction $line) {
                return $this->hasRecordedPayment($line);
            });

            if ($hasPayment) {
                continue;
            }

            foreach ($monthLines as $line) {
                if (! $this->isUnpaidPendingRent($line)) {
                    continue;
                }

                $this->auditLog->record(AuditLog::ACTION_RENT_AUTO_REMOVED, [
                    'transaction_id' => $line->id,
                    'assignment_id' => $assignment->id,
                    'month' => $line->month->toDateString(),
                    'amount' => round((float) $line->amount, 2),
                    'details' => sprintf(
                        'Removed unpaid rent of $%s for %s after move-out on %s.',
                        number_format((float) $line->amount, 2),
                        $line->month->format('F Y'),
                        $assignment->end_date->format('Y-m-d')
                    ),
                ]);

                $line->delete();
                $removed++;
            }
        }

        return $removed;
    }

    public function removeUnpaidPendingRent(Transaction $transaction, ?string $reason = null): void
    {
        if ($transaction->type !== Transaction::TYPE_RENT_INCOME) {
            throw new InvalidArgumentException('Only rent lines can be removed with this action.');
        }

        if (! $this->isUnpaidPendingRent($transaction)) {
            throw new InvalidArgumentException('Rent that has a payment cannot be deleted.');
        }

        $amount = round((float) $transaction->amount, 2);
        $month = $transaction->month;
        $assignmentId = $transaction->assignment_id;
        $reason = $this->nullableString($reason);

        $this->auditLog->record(AuditLog::ACTION_RENT_REMOVED, [
            'transaction_id' => $transaction->id,
            'assignment_id' => $assignmentId,
            'month' => $month->toDateString(),
            'amount' => $amount,
            'reason' => $reason,
            'details' => sprintf(
                'Removed unpaid rent line #%d of $%s for %s.',
                $transaction->id,
                number_format($amount, 2),
                $month->format('F Y')
            ),
        ]);

        $transaction->delete();
    }

    public function billedAmountForLine(Transaction $transaction): float
    {
        if (! $transaction->assignment_id) {
            return $transaction->expectedAmount();
        }

        $paid = $this->recordedPaidForAssignmentMonth($transaction->assignment_id, $transaction->month);
        $pending = $this->pendingAmountForAssignmentMonth($transaction->assignment_id, $transaction->month);
        $total = round($paid + $pending, 2);

        return $total >= 0.01 ? $total : $transaction->expectedAmount();
    }

    public function recordedPaidForAssignmentMonth(int $assignmentId, Carbon $month): float
    {
        return round((float) Transaction::query()
            ->where('type', Transaction::TYPE_RENT_INCOME)
            ->where('assignment_id', $assignmentId)
            ->whereDate('month', $month->toDateString())
            ->whereIn('status', [Transaction::STATUS_PAID, Transaction::STATUS_PENDING_ACCEPTANCE])
            ->sum('amount'), 2);
    }

    public function pendingAmountForAssignmentMonth(int $assignmentId, Carbon $month): float
    {
        return round((float) Transaction::query()
            ->where('type', Transaction::TYPE_RENT_INCOME)
            ->where('assignment_id', $assignmentId)
            ->whereDate('month', $month->toDateString())
            ->where('status', Transaction::STATUS_PENDING)
            ->sum('amount'), 2);
    }

    public function updateRentBilledAmount(Transaction $transaction, float $newAmount, ?string $reason = null): Transaction
    {
        if ($transaction->type !== Transaction::TYPE_RENT_INCOME) {
            throw new InvalidArgumentException('Only rent amounts can be edited with this action.');
        }

        if (! $transaction->assignment_id) {
            throw new InvalidArgumentException('This rent line is not linked to an assignment.');
        }

        $newAmount = round($newAmount, 2);
        $assignmentId = (int) $transaction->assignment_id;
        $month = $transaction->month->copy()->startOfMonth();
        $paid = $this->recordedPaidForAssignmentMonth($assignmentId, $month);
        $oldAmount = $this->billedAmountForLine($transaction);
        $reason = $this->nullableString($reason);

        if ($newAmount < $paid) {
            throw new InvalidArgumentException('Billed amount cannot be below the amount already paid.');
        }

        return DB::transaction(function () use ($transaction, $assignmentId, $month, $newAmount, $paid, $oldAmount, $reason) {
            $this->syncMonthBilledAmount($assignmentId, $month, $newAmount, $paid, $transaction);

            $this->auditLog->record(AuditLog::ACTION_RENT_AMOUNT_EDITED, [
                'transaction_id' => $transaction->id,
                'assignment_id' => $assignmentId,
                'month' => $month->toDateString(),
                'old_amount' => $oldAmount,
                'new_amount' => $newAmount,
                'reason' => $reason,
                'details' => sprintf(
                    'Changed billed rent for %s from $%s to $%s.',
                    $month->format('F Y'),
                    number_format($oldAmount, 2),
                    number_format($newAmount, 2)
                ),
            ]);

            return $transaction->fresh() ?? $transaction;
        });
    }

    /**
     * Set unpaid (pending or partial) rent lines from the effective month onward
     * to the new monthly amount. Fully paid months are left unchanged.
     */
    public function applyMonthlyRentFrom(Assignment $assignment, float $newRent, Carbon $effectiveOn): int
    {
        $newRent = round($newRent, 2);
        $effectiveMonth = $effectiveOn->copy()->startOfMonth();
        $updated = 0;

        $months = Transaction::query()
            ->where('type', Transaction::TYPE_RENT_INCOME)
            ->where('assignment_id', $assignment->id)
            ->get()
            ->filter(function (Transaction $line) use ($effectiveMonth) {
                return ! $line->month->copy()->startOfMonth()->lt($effectiveMonth);
            })
            ->groupBy(function (Transaction $line) {
                return $line->month->copy()->startOfMonth()->toDateString();
            });

        foreach ($months as $monthKey => $monthLines) {
            $month = Carbon::parse($monthKey)->startOfMonth();
            $paid = $this->recordedPaidForAssignmentMonth($assignment->id, $month);
            $pending = $this->pendingAmountForAssignmentMonth($assignment->id, $month);
            $expectedFromPaid = round((float) $monthLines
                ->filter(function (Transaction $line) {
                    return $this->hasRecordedPayment($line);
                })
                ->max(function (Transaction $line) {
                    return $line->expectedAmount();
                }) ?? 0, 2);
            $billed = max(round($paid + $pending, 2), $expectedFromPaid);

            $isUnpaid = $pending >= 0.01 || ($paid >= 0.01 && $paid + 0.009 < $billed);

            if (! $isUnpaid) {
                continue;
            }

            if (abs($billed - $newRent) < 0.005) {
                continue;
            }

            if ($newRent < $paid) {
                continue;
            }

            $this->syncMonthBilledAmount($assignment->id, $month, $newRent, $paid);
            $updated++;
        }

        if ($updated > 0) {
            $this->auditLog->record(AuditLog::ACTION_RENT_RATE_APPLIED, [
                'assignment_id' => $assignment->id,
                'month' => $effectiveMonth->toDateString(),
                'new_amount' => $newRent,
                'details' => sprintf(
                    'Set unpaid rent from %s onward to $%s (%d month(s)).',
                    $effectiveMonth->format('F Y'),
                    number_format($newRent, 2),
                    $updated
                ),
            ]);
        }

        return $updated;
    }

    public function createRentLine(array $data): Transaction
    {
        $assignment = Assignment::findOrFail($data['assignment_id']);
        $month = Carbon::parse($data['month'])->startOfMonth();
        $amount = round((float) $data['amount'], 2);
        $confirmDuplicate = ! empty($data['confirm_duplicate']);
        $reason = $this->nullableString($data['reason'] ?? null);

        $existing = Transaction::query()
            ->where('type', Transaction::TYPE_RENT_INCOME)
            ->where('assignment_id', $assignment->id)
            ->whereDate('month', $month->toDateString())
            ->exists();

        if ($existing && ! $confirmDuplicate) {
            throw new InvalidArgumentException(
                'A rent line already exists for this assignment and month. Check add anyway to create another.'
            );
        }

        return DB::transaction(function () use ($assignment, $month, $amount, $reason) {
            $transaction = Transaction::create([
                'type' => Transaction::TYPE_RENT_INCOME,
                'amount' => $amount,
                'expected_amount' => $amount,
                'status' => Transaction::STATUS_PENDING,
                'month' => $month,
                'due_date' => $month,
                'assignment_id' => $assignment->id,
                'description' => 'Rent - '.$month->format('F Y'),
            ]);

            $this->auditLog->record(AuditLog::ACTION_RENT_LINE_CREATED, [
                'transaction_id' => $transaction->id,
                'assignment_id' => $assignment->id,
                'month' => $month->toDateString(),
                'amount' => $amount,
                'reason' => $reason,
                'details' => sprintf(
                    'Added unpaid rent of $%s for %s (assignment #%d).',
                    number_format($amount, 2),
                    $month->format('F Y'),
                    $assignment->id
                ),
            ]);

            return $transaction;
        });
    }

    protected function syncMonthBilledAmount(int $assignmentId, Carbon $month, float $newExpected, float $paid, ?Transaction $preferredPending = null): void
    {
        $remainder = round($newExpected - $paid, 2);

        $paidLines = Transaction::query()
            ->where('type', Transaction::TYPE_RENT_INCOME)
            ->where('assignment_id', $assignmentId)
            ->whereDate('month', $month->toDateString())
            ->whereIn('status', [Transaction::STATUS_PAID, Transaction::STATUS_PENDING_ACCEPTANCE])
            ->orderBy('id')
            ->get();

        $pendingLines = Transaction::query()
            ->where('type', Transaction::TYPE_RENT_INCOME)
            ->where('assignment_id', $assignmentId)
            ->whereDate('month', $month->toDateString())
            ->where('status', Transaction::STATUS_PENDING)
            ->orderBy('id')
            ->get();

        if ($paidLines->isNotEmpty()) {
            $primary = $paidLines->first();
            $primary->update(['expected_amount' => $newExpected]);
        }

        if ($remainder < 0.01) {
            foreach ($pendingLines as $pending) {
                $pending->delete();
            }

            return;
        }

        $firstPending = null;

        if (
            $preferredPending
            && $preferredPending->status === Transaction::STATUS_PENDING
            && (int) $preferredPending->assignment_id === $assignmentId
        ) {
            $firstPending = $pendingLines->firstWhere('id', $preferredPending->id);
            $pendingLines = $pendingLines->reject(function (Transaction $line) use ($preferredPending) {
                return $line->id === $preferredPending->id;
            })->values();
        }

        if (! $firstPending) {
            $firstPending = $pendingLines->shift();
        }

        if ($firstPending) {
            $firstPending->update([
                'amount' => $remainder,
                'expected_amount' => $remainder,
            ]);
        } elseif ($paidLines->isEmpty()) {
            Transaction::create([
                'type' => Transaction::TYPE_RENT_INCOME,
                'amount' => $remainder,
                'expected_amount' => $remainder,
                'status' => Transaction::STATUS_PENDING,
                'month' => $month,
                'due_date' => $month,
                'assignment_id' => $assignmentId,
                'description' => 'Rent - '.$month->format('F Y'),
            ]);
        } else {
            $primary = $paidLines->first();

            Transaction::create([
                'type' => Transaction::TYPE_RENT_INCOME,
                'amount' => $remainder,
                'expected_amount' => $remainder,
                'status' => Transaction::STATUS_PENDING,
                'month' => $month,
                'due_date' => $primary->due_date ?? $month,
                'assignment_id' => $assignmentId,
                'description' => 'Rent balance remaining',
            ]);
        }

        foreach ($pendingLines as $extra) {
            $extra->delete();
        }
    }

    protected function nullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
