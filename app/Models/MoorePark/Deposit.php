<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Last-month-rent deposit liability ledger. A deposit sits in "held" status
 * (not counted as income/profit) until it is "applied" against the guest's
 * final month's rent transaction, or "refunded" if they move out early.
 */
class Deposit extends Model
{
    use HasFactory;

    protected $table = 'MoorePark_Deposits';

    public const STATUS_HELD = 'held';
    public const STATUS_APPLIED = 'applied';
    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_HELD,
        self::STATUS_APPLIED,
        self::STATUS_REFUNDED,
    ];

    protected $fillable = [
        'assignment_id',
        'amount',
        'status',
        'applied_transaction_id',
        'applied_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'applied_at' => 'datetime',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function appliedTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'applied_transaction_id');
    }

    public function isHeld(): bool
    {
        return $this->status === self::STATUS_HELD;
    }
}
