<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public static function markPaidValidationRules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'payment_method' => ['required', 'string', 'in:'.implode(',', array_diff(Transaction::METHODS, [Transaction::METHOD_CREDIT]))],
            'paid_date' => ['nullable', 'date'],
            'paid_by' => ['nullable', 'string', 'in:'.implode(',', Transaction::PARTNERS)],
            'etransfer_email_id' => ['nullable', 'exists:MoorePark_EtransferEmails,id'],
            'save_excess_as_credit' => ['nullable', 'boolean'],
        ];
    }

    public function markPaid(Transaction $transaction, array $data): Transaction
    {
        $paidAt = ! empty($data['paid_date'])
            ? Carbon::parse($data['paid_date'])->endOfDay()
            : now();

        $paidAmount = round((float) $data['amount'], 2);
        $dueAmount = round((float) $transaction->amount, 2);
        $expectedAmount = $transaction->expected_amount !== null
            ? round((float) $transaction->expected_amount, 2)
            : $dueAmount;

        // Variable utilities start at $0 — the amount entered on Mark Paid is the bill.
        if ($expectedAmount < 0.01 && $paidAmount >= 0.01) {
            $expectedAmount = $paidAmount;
        }

        // Determine e-transfer email ID: use provided, keep existing, or clear
        $etransferEmailId = $data['etransfer_email_id'] ?? $transaction->etransfer_email_id;

        // Duplicate protection: check if this e-transfer is already linked to another paid transaction
        if ($etransferEmailId) {
            $existingLink = Transaction::where('etransfer_email_id', $etransferEmailId)
                ->where('status', Transaction::STATUS_PAID)
                ->where('id', '!=', $transaction->id)
                ->exists();

            if ($existingLink) {
                throw new \InvalidArgumentException('This e-transfer is already linked to another payment.');
            }
        }

        $saveExcessAsCredit = ! empty($data['save_excess_as_credit']);

        return DB::transaction(function () use ($transaction, $data, $paidAt, $paidAmount, $dueAmount, $expectedAmount, $etransferEmailId, $saveExcessAsCredit) {
            $excessAmount = 0;
            $rentAmount = $paidAmount;

            // Handle overpayment for rent transactions
            if (
                $transaction->type === Transaction::TYPE_RENT_INCOME
                && $paidAmount > $dueAmount
                && $saveExcessAsCredit
            ) {
                $excessAmount = round($paidAmount - $dueAmount, 2);
                $rentAmount = $dueAmount; // Rent transaction gets only what was due
            }

            // Record the rent portion on the rent transaction
            $updateData = [
                'amount' => $rentAmount,
                'expected_amount' => $expectedAmount,
                'status' => Transaction::STATUS_PAID,
                'paid_at' => $paidAt,
                'payment_method' => $data['payment_method'],
                'etransfer_email_id' => $etransferEmailId,
            ];

            if (in_array($transaction->type, Transaction::EXPENSE_TYPES, true)) {
                $updateData['paid_by'] = $data['paid_by'] ?? null;
            }

            $transaction->update($updateData);

            // Record overpayment: create income transaction + credit balance entry
            if ($excessAmount > 0 && $transaction->assignment?->guest) {
                $guest = $transaction->assignment->guest;

                // Create income transaction for the excess (money is income when received)
                $creditTransaction = Transaction::create([
                    'type' => Transaction::TYPE_CREDIT_RECEIVED,
                    'amount' => $excessAmount,
                    'expected_amount' => $excessAmount,
                    'status' => Transaction::STATUS_PAID,
                    'month' => $transaction->month,
                    'paid_at' => $paidAt,
                    'payment_method' => $data['payment_method'],
                    'guest_id' => $guest->id,
                    'description' => sprintf(
                        'Overpayment credited - %s',
                        $transaction->assignment->room->name ?? 'Unknown'
                    ),
                    'notes' => sprintf(
                        'Excess from $%s payment (due $%s)',
                        number_format($paidAmount, 2),
                        number_format($dueAmount, 2)
                    ),
                ]);

                // Track in credit ledger
                $creditService = app(\App\Services\MoorePark\TenantCreditService::class);
                $creditService->recordOverpayment(
                    $guest,
                    $excessAmount,
                    $creditTransaction,
                    sprintf('Excess from $%s payment (due $%s)', number_format($paidAmount, 2), number_format($dueAmount, 2))
                );
            }

            // Partial rent payment: leave the unpaid balance as a new pending line.
            if (
                $transaction->type === Transaction::TYPE_RENT_INCOME
                && $dueAmount > $paidAmount
            ) {
                $remainder = round($dueAmount - $paidAmount, 2);

                Transaction::create([
                    'type' => Transaction::TYPE_RENT_INCOME,
                    'amount' => $remainder,
                    'expected_amount' => $remainder,
                    'status' => Transaction::STATUS_PENDING,
                    'month' => $transaction->month,
                    'due_date' => $transaction->due_date,
                    'assignment_id' => $transaction->assignment_id,
                    'description' => 'Rent balance remaining',
                    'notes' => sprintf(
                        'Balance after partial payment of $%s on %s (original due $%s).',
                        number_format($paidAmount, 2),
                        $paidAt->format('Y-m-d'),
                        number_format($dueAmount, 2)
                    ),
                ]);
            }

            return $transaction->fresh();
        });
    }

    /**
     * Undo a paid rent line back to pending.
     * If a partial-payment "Rent balance remaining" sibling is still pending,
     * its amount is merged back onto this line and that sibling is deleted.
     */
    public function revertRentPayment(Transaction $transaction): Transaction
    {
        if ($transaction->type !== Transaction::TYPE_RENT_INCOME) {
            throw new \InvalidArgumentException('Only rent payments can be reverted.');
        }

        if ($transaction->status !== Transaction::STATUS_PAID) {
            throw new \InvalidArgumentException('Only paid rent can be reverted.');
        }

        return DB::transaction(function () use ($transaction) {
            $amount = round((float) $transaction->amount, 2);
            $expectedAmount = $transaction->expected_amount !== null
                ? round((float) $transaction->expected_amount, 2)
                : $amount;

            // Re-merge any unpaid balance left from a prior partial payment.
            $balanceQuery = Transaction::query()
                ->where('type', Transaction::TYPE_RENT_INCOME)
                ->where('status', Transaction::STATUS_PENDING)
                ->where('description', 'Rent balance remaining')
                ->whereDate('month', $transaction->month->toDateString())
                ->where('id', '!=', $transaction->id);

            if ($transaction->assignment_id) {
                $balanceQuery->where('assignment_id', $transaction->assignment_id);
            } else {
                $balanceQuery->whereNull('assignment_id');
            }

            $balance = $balanceQuery->orderBy('id')->first();

            if ($balance) {
                $amount = round($amount + (float) $balance->amount, 2);
                $expectedAmount = $amount;
                $balance->delete();
            }

            $transaction->update([
                'amount' => $amount,
                'expected_amount' => $expectedAmount,
                'status' => Transaction::STATUS_PENDING,
                'paid_at' => null,
                'payment_method' => null,
                'etransfer_email_id' => null,
            ]);

            return $transaction->fresh();
        });
    }

    public static function expenseValidationRules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'month' => ['required', 'date_format:Y-m-d'],
            'description' => ['required', 'string', 'max:255'],
            'paid_by' => ['nullable', 'string', 'in:'.implode(',', Transaction::PARTNERS)],
            'status' => ['required', 'string', 'in:'.implode(',', Transaction::STATUSES)],
            'payment_method' => ['nullable', 'string', 'in:'.implode(',', Transaction::selectablePaymentMethods(Transaction::TYPE_SUPPLY_EXPENSE))],
            'category' => ['nullable', 'string', 'in:'.implode(',', Transaction::EXPENSE_CATEGORIES)],
            'paid_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_owner_cost' => ['nullable', 'boolean'],
            'owner_contribution' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
        ];
    }

    public static function refundValidationRules(): array
    {
        return [
            'guest_id' => ['required', 'exists:MoorePark_Guests,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'month' => ['required', 'date_format:Y-m-d'],
            'paid_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function createExpense(array $data): Transaction
    {
        $isPaid = $data['status'] === Transaction::STATUS_PAID;
        $amount = round((float) $data['amount'], 2);

        $paidAt = null;
        if ($isPaid) {
            $paidAt = ! empty($data['paid_date'])
                ? Carbon::parse($data['paid_date'])->endOfDay()
                : now();
        }

        $isOwnerCost = ! empty($data['is_owner_cost']);
        $ownerContribution = $isOwnerCost && isset($data['owner_contribution'])
            ? round((float) $data['owner_contribution'], 2)
            : null;

        return Transaction::create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => $amount,
            'expected_amount' => $amount,
            'status' => $data['status'],
            'month' => Carbon::parse($data['month'])->startOfMonth(),
            'due_date' => Carbon::parse($data['month'])->startOfMonth(),
            'paid_at' => $paidAt,
            'payment_method' => self::resolveExpensePaymentMethod($data, $isPaid),
            'paid_by' => $data['paid_by'] ?? null,
            'is_owner_cost' => $isOwnerCost,
            'owner_contribution' => $ownerContribution,
            'description' => $data['description'],
            'category' => $data['category'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function createRefund(array $data): Transaction
    {
        $amount = round((float) $data['amount'], 2);

        $paidAt = ! empty($data['paid_date'])
            ? Carbon::parse($data['paid_date'])->endOfDay()
            : now();

        return Transaction::create([
            'type' => Transaction::TYPE_GUEST_REFUND,
            'amount' => $amount,
            'expected_amount' => $amount,
            'status' => Transaction::STATUS_PAID,
            'month' => Carbon::parse($data['month'])->startOfMonth(),
            'paid_at' => $paidAt,
            'payment_method' => Transaction::METHOD_CASH,
            'guest_id' => $data['guest_id'],
            'description' => 'Guest refund',
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function updateExpense(Transaction $transaction, array $data): Transaction
    {
        if ($transaction->type !== Transaction::TYPE_SUPPLY_EXPENSE) {
            throw new \InvalidArgumentException('Only supply expenses can be updated with this method.');
        }

        $isPaid = $data['status'] === Transaction::STATUS_PAID;
        $amount = round((float) $data['amount'], 2);

        $paidAt = null;
        if ($isPaid) {
            $paidAt = ! empty($data['paid_date'])
                ? Carbon::parse($data['paid_date'])->endOfDay()
                : ($transaction->paid_at ?? now());
        }

        $isOwnerCost = ! empty($data['is_owner_cost']);
        $ownerContribution = $isOwnerCost && isset($data['owner_contribution'])
            ? round((float) $data['owner_contribution'], 2)
            : null;

        $transaction->update([
            'amount' => $amount,
            'expected_amount' => $amount,
            'status' => $data['status'],
            'month' => Carbon::parse($data['month'])->startOfMonth(),
            'due_date' => Carbon::parse($data['month'])->startOfMonth(),
            'paid_at' => $paidAt,
            'payment_method' => self::resolveExpensePaymentMethod($data, $isPaid),
            'paid_by' => $data['paid_by'] ?? null,
            'is_owner_cost' => $isOwnerCost,
            'owner_contribution' => $ownerContribution,
            'description' => $data['description'],
            'category' => array_key_exists('category', $data) ? ($data['category'] ?: null) : $transaction->category,
            'notes' => $data['notes'] ?? null,
        ]);

        return $transaction->fresh();
    }

    public function updateRefund(Transaction $transaction, array $data): Transaction
    {
        if ($transaction->type !== Transaction::TYPE_GUEST_REFUND) {
            throw new \InvalidArgumentException('Only guest refunds can be updated with this method.');
        }

        $amount = round((float) $data['amount'], 2);

        $paidAt = ! empty($data['paid_date'])
            ? Carbon::parse($data['paid_date'])->endOfDay()
            : ($transaction->paid_at ?? now());

        $transaction->update([
            'amount' => $amount,
            'expected_amount' => $amount,
            'month' => Carbon::parse($data['month'])->startOfMonth(),
            'paid_at' => $paidAt,
            'guest_id' => $data['guest_id'],
            'notes' => $data['notes'] ?? null,
        ]);

        return $transaction->fresh();
    }

    public function updateDistribution(Transaction $transaction, array $data): Transaction
    {
        if ($transaction->type !== Transaction::TYPE_DISTRIBUTION) {
            throw new \InvalidArgumentException('Only distributions can be updated with this method.');
        }

        $paidAt = ! empty($data['paid_date'])
            ? Carbon::parse($data['paid_date'])->endOfDay()
            : ($transaction->paid_at ?? now());

        $transaction->update([
            'amount' => $data['amount'],
            'month' => Carbon::parse($data['month'])->startOfMonth(),
            'paid_at' => $paidAt,
            'notes' => $data['notes'] ?? null,
        ]);

        return $transaction->fresh();
    }

    public function updatePaidUtility(Transaction $transaction, array $data): Transaction
    {
        if ($transaction->type !== Transaction::TYPE_UTILITY_EXPENSE) {
            throw new \InvalidArgumentException('Only utility expenses can be updated with this method.');
        }

        if ($transaction->status !== Transaction::STATUS_PAID) {
            throw new \InvalidArgumentException('Only paid utilities can be edited. Mark it paid first.');
        }

        $paidAt = ! empty($data['paid_date'])
            ? Carbon::parse($data['paid_date'])->endOfDay()
            : ($transaction->paid_at ?? now());

        $transaction->update([
            'amount' => $data['amount'],
            'paid_at' => $paidAt,
            'payment_method' => self::resolveExpensePaymentMethod($data, true),
            'paid_by' => $data['paid_by'] ?? null,
        ]);

        return $transaction->fresh();
    }

    public function revertUtilityPayment(Transaction $transaction): Transaction
    {
        if ($transaction->type !== Transaction::TYPE_UTILITY_EXPENSE) {
            throw new \InvalidArgumentException('Only utility expenses can be reverted with this method.');
        }

        if ($transaction->status !== Transaction::STATUS_PAID) {
            throw new \InvalidArgumentException('Only paid utilities can be reverted.');
        }

        $transaction->update([
            'status' => Transaction::STATUS_PENDING,
            'paid_at' => null,
            'payment_method' => null,
            'paid_by' => null,
        ]);

        return $transaction->fresh();
    }

    public function deleteTransaction(Transaction $transaction): void
    {
        $allowedTypes = [
            Transaction::TYPE_SUPPLY_EXPENSE,
            Transaction::TYPE_GUEST_REFUND,
            Transaction::TYPE_DISTRIBUTION,
        ];

        if (! in_array($transaction->type, $allowedTypes, true)) {
            throw new \InvalidArgumentException('Only expenses, refunds, and distributions can be deleted.');
        }

        $transaction->delete();
    }

    public static function distributionValidationRules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'month' => ['required', 'date_format:Y-m-d'],
            'paid_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public static function paidUtilityValidationRules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'paid_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'in:'.implode(',', Transaction::selectablePaymentMethods(Transaction::TYPE_UTILITY_EXPENSE))],
            'paid_by' => ['nullable', 'string', 'in:'.implode(',', Transaction::PARTNERS)],
        ];
    }

    /**
     * Paid expenses default to eTransfer only when the field is omitted.
     * An explicit empty value stays null so older rows are not rewritten.
     */
    public static function resolveExpensePaymentMethod(array $data, bool $isPaid): ?string
    {
        if (! $isPaid) {
            return null;
        }

        if (! array_key_exists('payment_method', $data)) {
            return Transaction::METHOD_ETRANSFER;
        }

        $method = $data['payment_method'];

        if ($method === null || $method === '') {
            return null;
        }

        return $method;
    }
}
