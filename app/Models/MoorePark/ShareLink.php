<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShareLink extends Model
{
    public const DEFAULT_LABEL = 'Whitney';

    protected $table = 'MoorePark_ShareLinks';

    protected $fillable = [
        'token_hash',
        'label',
        'open_count',
        'last_opened_at',
        'revoked_at',
    ];

    protected $casts = [
        'last_opened_at' => 'datetime',
        'revoked_at' => 'datetime',
        'open_count' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }
}