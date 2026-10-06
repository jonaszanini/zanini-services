<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $table = 'MoorePark_Rooms';

    public const FLOOR_BASEMENT = 'basement';
    public const FLOOR_FIRST = 'first_floor';
    public const FLOOR_SECOND = 'second_floor';

    public const FLOORS = [
        self::FLOOR_BASEMENT,
        self::FLOOR_FIRST,
        self::FLOOR_SECOND,
    ];

    public const FLOOR_LABELS = [
        self::FLOOR_BASEMENT => 'Basement',
        self::FLOOR_FIRST => '1st Floor',
        self::FLOOR_SECOND => '2nd Floor',
    ];

    protected $fillable = [
        'floor',
        'name',
        'has_ensuite',
        'rent_amount',
        'is_active',
        'archived_at',
    ];

    protected $casts = [
        'has_ensuite' => 'boolean',
        'is_active' => 'boolean',
        'rent_amount' => 'decimal:2',
        'archived_at' => 'datetime',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'room_id');
    }

    public function currentAssignments(): HasMany
    {
        return $this->assignments()->currentlyOccupying();
    }

    public function currentAssignment(): ?Assignment
    {
        return $this->currentAssignments()
            ->latest('start_date')
            ->first();
    }

    public function floorLabel(): string
    {
        return self::FLOOR_LABELS[$this->floor] ?? $this->floor;
    }

    /**
     * Check if room has any payment history (transactions linked to its assignments).
     */
    public function hasPaymentHistory(): bool
    {
        return $this->assignments()
            ->whereHas('transactions')
            ->exists();
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): void
    {
        $this->update(['archived_at' => now()]);
    }

    public function unarchive(): void
    {
        $this->update(['archived_at' => null]);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }
}
