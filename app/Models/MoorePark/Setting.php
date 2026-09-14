<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Model;

/**
 * Single-row settings table - always id=1. Use Setting::current() rather
 * than querying directly.
 */
class Setting extends Model
{
    protected $table = 'MoorePark_Settings';

    protected $fillable = [
        'landlord_split_percentage',
        'manager_split_percentage',
    ];

    protected $casts = [
        'landlord_split_percentage' => 'decimal:2',
        'manager_split_percentage' => 'decimal:2',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'landlord_split_percentage' => 55.00,
            'manager_split_percentage' => 45.00,
        ]);
    }

    public function landlordPercentageDecimal(): float
    {
        return ((float) $this->landlord_split_percentage) / 100;
    }

    public function managerPercentageDecimal(): float
    {
        return ((float) $this->manager_split_percentage) / 100;
    }
}
