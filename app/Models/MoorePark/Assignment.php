<?php

namespace App\Models\MoorePark;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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
    public const PRICING_DAILY = 'daily';

    public const PRICING_MODES = [
        self::PRICING_MONTHLY,
        self::PRICING_WHOLE_PERIOD,
        self::PRICING_DAILY,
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
        'daily_rent',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_long_term' => 'boolean',
        'paid_last_month_upfront' => 'boolean',
        'monthly_rent' => 'decimal:2',
        'period_rent' => 'decimal:2',
        'daily_rent' => 'decimal:2',
    ];

    public function isWholePeriodPricing(): bool
    {
        return $this->rent_pricing_mode === self::PRICING_WHOLE_PERIOD;
    }

    public function isDailyPricing(): bool
    {
        return $this->rent_pricing_mode === self::PRICING_DAILY;
    }

    public function rentLabel(): string
    {
        if ($this->isWholePeriodPricing()) {
            return '$'.number_format((float) $this->period_rent, 2).' for stay';
        }

        if ($this->isDailyPricing()) {
            $label = '$'.number_format((float) $this->daily_rent, 2).'/night';
            $nights = $this->nightsCount();

            if ($nights > 0) {
                $label .= ' · '.$nights.' '.($nights === 1 ? 'night' : 'nights');
            }

            return $label;
        }

        return '$'.number_format((float) $this->monthly_rent, 2).'/mo';
    }

    /**
     * Hotel-style nights for the whole stay. Move-out day is not billed,
     * so Aug 21–Sep 3 is 13 nights. Same-day stays count as 1 night.
     */
    public function nightsCount(): int
    {
        if (! $this->start_date || ! $this->end_date) {
            return 0;
        }

        $nights = (int) $this->start_date->diffInDays($this->end_date, true);

        return $nights > 0 ? $nights : 1;
    }

    /**
     * Occupied nights that fall inside a calendar month.
     * The stay is the half-open range [start_date, end_date).
     */
    public function nightsInMonth(Carbon $monthStart): int
    {
        if (! $this->start_date || ! $this->end_date) {
            return 0;
        }

        $monthStart = $monthStart->copy()->startOfMonth()->startOfDay();
        $monthEndExclusive = $monthStart->copy()->addMonth();

        $stayStart = $this->start_date->copy()->startOfDay();
        $stayEndExclusive = $this->end_date->copy()->startOfDay();

        if ($stayEndExclusive->lessThanOrEqualTo($stayStart)) {
            $stayEndExclusive = $stayStart->copy()->addDay();
        }

        $overlapStart = $stayStart->greaterThan($monthStart) ? $stayStart : $monthStart;
        $overlapEnd = $stayEndExclusive->lessThan($monthEndExclusive) ? $stayEndExclusive : $monthEndExclusive;

        if ($overlapStart->greaterThanOrEqualTo($overlapEnd)) {
            return 0;
        }

        return (int) $overlapStart->diffInDays($overlapEnd, true);
    }

    public function dailyRentForMonth(Carbon $monthStart): float
    {
        $nights = $this->nightsInMonth($monthStart);

        if ($nights <= 0) {
            return 0.0;
        }

        return round($nights * (float) $this->daily_rent, 2);
    }

    public function rentAmountForMonth(Carbon $monthStart): float
    {
        if ($this->isDailyPricing()) {
            return $this->dailyRentForMonth($monthStart);
        }

        return $this->proratedRentFor($monthStart);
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
     * True when the guest is in the room today. Move-out day of a multi-night
     * stay is vacant (hotel-style: [start, end)). A same-day stay occupies
     * that one date.
     */
    public static function stayHasAlreadyEnded($startDate, $endDate, $on = null): bool
    {
        if (! $endDate) {
            return false;
        }

        $on = Carbon::parse($on ?? now())->startOfDay();
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($end->lessThan($on)) {
            return true;
        }

        return $end->equalTo($on) && $end->greaterThan($start);
    }

    public function scopeCurrentlyOccupying(Builder $query, $on = null): Builder
    {
        $on = Carbon::parse($on ?? now())->toDateString();

        return $query->where('status', self::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', $on)
            ->where(function ($q) use ($on) {
                $q->whereNull('end_date')
                    ->orWhereDate('end_date', '>', $on)
                    ->orWhere(function ($sameDay) use ($on) {
                        $sameDay->whereColumn('start_date', 'end_date')
                            ->whereDate('end_date', '=', $on);
                    });
            });
    }

    public function scopeDueToEnd(Builder $query, $on = null): Builder
    {
        $on = Carbon::parse($on ?? now())->toDateString();

        return $query->where('status', self::STATUS_ACTIVE)
            ->whereNotNull('end_date')
            ->where(function ($q) use ($on) {
                $q->whereDate('end_date', '<', $on)
                    ->orWhere(function ($checkoutDay) use ($on) {
                        $checkoutDay->whereDate('end_date', '=', $on)
                            ->whereColumn('end_date', '>', 'start_date');
                    });
            });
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

        $occupiedDays = (int) $periodStart->diffInDays($periodEnd, true) + 1;
        $dailyRate = ((float) $this->monthly_rent) / $daysInMonth;

        return round($dailyRate * $occupiedDays, 2);
    }
}
