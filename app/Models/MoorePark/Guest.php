<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guest extends Model
{
    use HasFactory;

    protected $table = 'MoorePark_Guests';

    public const SOURCE_DIRECT = 'direct';
    public const SOURCE_AIRBNB = 'airbnb';

    /** Virtual guest_id posted by the assignment form. */
    public const AIRBNB_SELECT_VALUE = 'airbnb';

    protected $fillable = [
        'name',
        'source',
        'email',
        'phone',
        'photo_id_path',
        'notes',
        'archived_at',
    ];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    public function isAirbnb(): bool
    {
        return $this->source === self::SOURCE_AIRBNB;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function displayName(): string
    {
        if ($this->isAirbnb()) {
            return 'Airbnb · '.$this->name;
        }

        return $this->name;
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'guest_id');
    }

    public function refundTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'guest_id');
    }
}
