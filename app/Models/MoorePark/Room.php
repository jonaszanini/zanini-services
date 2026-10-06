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
    ];

    protected $casts = [
        'has_ensuite' => 'boolean',
        'is_active' => 'boolean',
        'rent_amount' => 'decimal:2',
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

    public function isArchived(): bool
    {
        return ! $this->is_active;
    }
}
