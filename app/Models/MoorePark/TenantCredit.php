<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Auditable per-tenant credit ledger entry. Tracks credit balance for
 * overpayments and advance payments.
 *
 * NOTE: This is NOT for last-month-rent deposits. Those use the Deposit
 * model which is tied to assignments and auto-applied by MonthlyInitializationService.
 *
 * Positive amounts = credit added (money in)
 * Negative amounts = credit applied (money out)
 *
 * ACCOUNTING: All credit received is counted as income via a TYPE_CREDIT_RECEIVED
 * transaction. This ledger only tracks the balance. When credit is applied,
 * the rent is marked paid with payment_method='credit' (excluded from income
 * to prevent double-counting).
 */
class TenantCredit extends Model
{
    use HasFactory;

    protected $table = 'MoorePark_TenantCredits';

    public const TYPE_OVERPAYMENT = 'overpayment';
    public const TYPE_ADVANCE = 'advance';
    public const TYPE_APPLICATION = 'application';
    public const TYPE_REFUND = 'refund';
    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPES = [
        self::TYPE_OVERPAYMENT,
        self::TYPE_ADVANCE,
        self::TYPE_APPLICATION,
        self::TYPE_REFUND,
        self::TYPE_ADJUSTMENT,
    ];

    public const TYPE_LABELS = [
        self::TYPE_OVERPAYMENT => 'Overpayment',
        self::TYPE_ADVANCE => 'Advance Payment',
        self::TYPE_APPLICATION => 'Applied to Rent',
        self::TYPE_REFUND => 'Refunded',
        self::TYPE_ADJUSTMENT => 'Adjustment',
    ];

    protected $fillable = [
        'guest_id',
        'amount',
        'type',
        'description',
        'notes',
        'applied_to_transaction_id',
        'source_transaction_id',
        'month',
        'recorded_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'month' => 'date',
        'recorded_at' => 'datetime',
    ];

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'guest_id');
    }

    public function appliedToTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'applied_to_transaction_id');
    }

    public function sourceTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'source_transaction_id');
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
    }

    /**
     * True if this entry adds credit (positive amount).
     */
    public function isCredit(): bool
    {
        return (float) $this->amount > 0;
    }

    /**
     * True if this entry uses credit (negative amount).
     */
    public function isDebit(): bool
    {
        return (float) $this->amount < 0;
    }
}
