<?php

namespace App\Models\MoorePark;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Short-term stays (e.g. Airbnb bookings) that don't create a monthly tenant.
 * Their payouts count as income in the month the payout is received.
 */
class ShortStay extends Model
{
    use HasFactory;

    protected $table = 'MoorePark_ShortStays';

    public const PLATFORM_AIRBNB = 'airbnb';
    public const PLATFORM_VRBO = 'vrbo';
    public const PLATFORM_DIRECT = 'direct';
    public const PLATFORM_OTHER = 'other';

    public const PLATFORMS = [
        self::PLATFORM_AIRBNB,
        self::PLATFORM_VRBO,
        self::PLATFORM_DIRECT,
        self::PLATFORM_OTHER,
    ];

    public const PLATFORM_LABELS = [
        self::PLATFORM_AIRBNB => 'Airbnb',
        self::PLATFORM_VRBO => 'VRBO',
        self::PLATFORM_DIRECT => 'Direct Booking',
        self::PLATFORM_OTHER => 'Other',
    ];

    protected $fillable = [
        'guest_name',
        'room_id',
        'check_in',
        'check_out',
        'amount',
        'is_nightly_rate',
        'platform',
        'payout_date',
        'is_paid',
        'notes',
    ];

    protected $casts = [
        'check_in' => 'date',
        'check_out' => 'date',
        'amount' => 'decimal:2',
        'is_nightly_rate' => 'boolean',
        'payout_date' => 'date',
        'is_paid' => 'boolean',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function platformLabel(): string
    {
        return self::PLATFORM_LABELS[$this->platform] ?? ucfirst($this->platform);
    }

    /**
     * Number of nights for this stay.
     */
    public function nightsCount(): int
    {
        if (! $this->check_in || ! $this->check_out) {
            return 0;
        }

        $nights = (int) $this->check_in->diffInDays($this->check_out, true);

        return $nights > 0 ? $nights : 1;
    }

    /**
     * Total amount for the stay.
     */
    public function totalAmount(): float
    {
        if ($this->is_nightly_rate) {
            return round($this->nightsCount() * (float) $this->amount, 2);
        }

        return round((float) $this->amount, 2);
    }

    /**
     * The month this stay's payout belongs to (for split calculation).
     * Returns the payout_date month if paid, otherwise null.
     */
    public function payoutMonth(): ?Carbon
    {
        if (! $this->is_paid || ! $this->payout_date) {
            return null;
        }

        return $this->payout_date->copy()->startOfMonth();
    }

    /**
     * Short description for display.
     */
    public function displaySummary(): string
    {
        $nights = $this->nightsCount();

        return sprintf(
            '%s · %s · %d %s · %s',
            $this->platformLabel(),
            $this->guest_name,
            $nights,
            $nights === 1 ? 'night' : 'nights',
            $this->check_in->format('M j').'–'.$this->check_out->format('M j')
        );
    }
}
