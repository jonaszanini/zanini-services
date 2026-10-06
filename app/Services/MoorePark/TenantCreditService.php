<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Guest;
use App\Models\MoorePark\TenantCredit;
use App\Models\MoorePark\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Service for managing tenant credits (overpayments and advance payments).
 *
 * NOTE: This is NOT for last-month-rent deposits. Those use the Deposit
 * model which is tied to assignments and auto-applied by MonthlyInitializationService.
 *
 * ACCOUNTING RULE: Cash is income WHEN RECEIVED.
 * - All credit received creates a TYPE_CREDIT_RECEIVED transaction (income)
 * - The TenantCredit ledger tracks the balance only
 * - When credit is applied, rent is marked paid with payment_method='credit'
 * - Credit payments are excluded from real_income (already counted when received)
 */
class TenantCreditService
{
    public static function advanceValidationRules(): array
    {
        return [
            'guest_id' => ['required', 'exists:MoorePark_Guests,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'month' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public static function applyValidationRules(): array
    {
        return [
            'transaction_id' => ['required', 'exists:MoorePark_Transactions,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
        ];
    }

    /**
     * Record an advance payment as credit for a tenant.
     * Creates a credit_received transaction (income) and a credit ledger entry.
     */
    public function recordAdvance(array $data): TenantCredit
    {
        $amount = round((float) $data['amount'], 2);
        $month = isset($data['month']) && $data['month']
            ? Carbon::parse($data['month'])->startOfMonth()
            : now()->startOfMonth();

        $guest = Guest::findOrFail($data['guest_id']);

        return DB::transaction(function () use ($guest, $amount, $month, $data) {
            // Create income transaction (cash is income when received)
            $transaction = Transaction::create([
                'type' => Transaction::TYPE_CREDIT_RECEIVED,
                'amount' => $amount,
                'expected_amount' => $amount,
                'status' => Transaction::STATUS_PAID,
                'month' => $month,
                'paid_at' => now(),
                'payment_method' => Transaction::METHOD_ETRANSFER,
                'guest_id' => $guest->id,
                'description' => $data['description'] ?? 'Advance payment received',
                'notes' => $data['notes'] ?? null,
            ]);

            // Track in credit ledger
            return TenantCredit::create([
                'guest_id' => $guest->id,
                'amount' => $amount,
                'type' => TenantCredit::TYPE_ADVANCE,
                'description' => $data['description'] ?? 'Advance payment',
                'notes' => $data['notes'] ?? null,
                'source_transaction_id' => $transaction->id,
                'month' => $month,
                'recorded_at' => now(),
            ]);
        });
    }

    /**
     * Record an overpayment as credit, linked to the source transaction.
     */
    public function recordOverpayment(
        Guest $guest,
        float $amount,
        Transaction $sourceTransaction,
        ?string $notes = null
    ): TenantCredit {
        return TenantCredit::create([
            'guest_id' => $guest->id,
            'amount' => round($amount, 2),
            'type' => TenantCredit::TYPE_OVERPAYMENT,
            'description' => sprintf(
                'Overpayment from %s rent',
                $sourceTransaction->month->format('F Y')
            ),
            'notes' => $notes,
            'source_transaction_id' => $sourceTransaction->id,
            'month' => $sourceTransaction->month,
            'recorded_at' => now(),
        ]);
    }

    /**
     * Apply available credit to a pending rent transaction.
     * Returns the credit entry created (with negative amount).
     */
    public function applyCredit(Transaction $transaction, float $amount, ?string $notes = null): TenantCredit
    {
        if ($transaction->type !== Transaction::TYPE_RENT_INCOME) {
            throw new \InvalidArgumentException('Credit can only be applied to rent transactions.');
        }

        if ($transaction->status !== Transaction::STATUS_PENDING) {
            throw new \InvalidArgumentException('Credit can only be applied to pending transactions.');
        }

        $guest = $transaction->assignment?->guest;

        if (! $guest) {
            throw new \InvalidArgumentException('Transaction must have an assignment with a guest to apply credit.');
        }

        $availableCredit = $guest->creditBalance();
        $applyAmount = round(min($amount, $availableCredit, (float) $transaction->amount), 2);

        if ($applyAmount < 0.01) {
            throw new \InvalidArgumentException('No credit available to apply.');
        }

        return DB::transaction(function () use ($transaction, $guest, $applyAmount, $notes) {
            $creditEntry = TenantCredit::create([
                'guest_id' => $guest->id,
                'amount' => -$applyAmount,
                'type' => TenantCredit::TYPE_APPLICATION,
                'description' => sprintf(
                    'Applied to %s rent',
                    $transaction->month->format('F Y')
                ),
                'notes' => $notes,
                'applied_to_transaction_id' => $transaction->id,
                'month' => $transaction->month,
                'recorded_at' => now(),
            ]);

            $dueAmount = round((float) $transaction->amount, 2);
            $remainingDue = round($dueAmount - $applyAmount, 2);

            if ($remainingDue < 0.01) {
                $transaction->update([
                    'amount' => $applyAmount,
                    'status' => Transaction::STATUS_PAID,
                    'paid_at' => now(),
                    'payment_method' => 'credit',
                ]);
            } else {
                $transaction->update([
                    'amount' => $applyAmount,
                    'status' => Transaction::STATUS_PAID,
                    'paid_at' => now(),
                    'payment_method' => 'credit',
                ]);

                Transaction::create([
                    'type' => Transaction::TYPE_RENT_INCOME,
                    'amount' => $remainingDue,
                    'expected_amount' => $remainingDue,
                    'status' => Transaction::STATUS_PENDING,
                    'month' => $transaction->month,
                    'due_date' => $transaction->due_date,
                    'assignment_id' => $transaction->assignment_id,
                    'description' => 'Rent balance remaining after credit applied',
                ]);
            }

            return $creditEntry;
        });
    }

    /**
     * Adjust a tenant's credit balance (admin manual adjustment).
     */
    public function adjustCredit(Guest $guest, float $amount, string $reason, ?string $notes = null): TenantCredit
    {
        return TenantCredit::create([
            'guest_id' => $guest->id,
            'amount' => round($amount, 2),
            'type' => TenantCredit::TYPE_ADJUSTMENT,
            'description' => $reason,
            'notes' => $notes,
            'month' => now()->startOfMonth(),
            'recorded_at' => now(),
        ]);
    }

    /**
     * Record a credit refund (returning credit to tenant as cash).
     */
    public function refundCredit(Guest $guest, float $amount, ?string $notes = null): TenantCredit
    {
        if ($amount > $guest->creditBalance()) {
            throw new \InvalidArgumentException('Cannot refund more than available credit.');
        }

        return TenantCredit::create([
            'guest_id' => $guest->id,
            'amount' => -round($amount, 2),
            'type' => TenantCredit::TYPE_REFUND,
            'description' => 'Credit refunded to tenant',
            'notes' => $notes,
            'month' => now()->startOfMonth(),
            'recorded_at' => now(),
        ]);
    }

    /**
     * Get credit ledger entries for a tenant.
     */
    public function getLedger(Guest $guest): \Illuminate\Database\Eloquent\Collection
    {
        return $guest->creditEntries()
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get();
    }
}
