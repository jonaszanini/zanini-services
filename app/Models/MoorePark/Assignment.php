<?php

namespace App\Models\MoorePark;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Assignment extends Model
{
    use HasFactory;

    protected $table = 'MoorePark_Assignments';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ENDED = 'ended';

    public const PRICING_MONTHLY = 'monthly';
    public const PRICING_WHOLE_PERIOD = 'whole_period';

    public const PRICING_MODES = [
        self::PRICING_MONTHLY,
        self::PRICING_WHOLE_PERIOD,
    ];

    protected $fillable = [
        'room_id',
        'guest_id',
        'start_date',
        'end_date',
        'is_long_term',
        'paid_last_month_upfront',
        'monthly_rent',
        'rent_pricing_mode',
        'period_rent',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_long_term' => 'boolean',
        'paid_last_month_upfront' => 'boolean',
        'monthly_rent' => 'decimal:2',
        'period_rent' => 'decimal:2',
    ];

    public function isWholePeriodPricing(): bool
    {
        return $this->rent_pricing_mode === self::PRICING_WHOLE_PERIOD;
    }

    public function rentLabel(): string
    {
        if ($this->isWholePeriodPricing()) {
            return '$'.number_format((float) $this->period_rent, 2).' for stay';
        }

        return '$'.number_format((float) $this->monthly_rent, 2).'/mo';
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'guest_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'assignment_id');
    }

    public function deposit(): HasOne
    {
        return $this->hasOne(Deposit::class, 'assignment_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Prorated rent for a given calendar month, based on this assignment's
     * exact start/end dates. Full months (no move-in/move-out inside the
     * month) return the full monthly_rent unchanged.
     */
    public function proratedRentFor(Carbon $monthStart): float
    {
        $monthStart = $monthStart->copy()->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $daysInMonth = $monthStart->daysInMonth;

        $periodStart = $this->start_date->greaterThan($monthStart) ? $this->start_date->copy() : $monthStart;
        $periodEnd = ($this->end_date && $this->end_date->lessThan($monthEnd)) ? $this->end_date->copy() : $monthEnd;

        if ($periodStart->greaterThan($periodEnd)) {
            return 0.0;
        }

        $isPartialMonth = $periodStart->notEqualTo($monthStart) || $periodEnd->notEqualTo($monthEnd);

        if (! $isPartialMonth) {
            return (float) $this->monthly_rent;
        }

        $occupiedDays = $periodStart->diffInDays($periodEnd) + 1;
        $dailyRate = ((float) $this->monthly_rent) / $daysInMonth;

        return round($dailyRate * $occupiedDays, 2);
    }
}
