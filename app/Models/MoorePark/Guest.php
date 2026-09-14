<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guest extends Model
{
    use HasFactory;

    protected $table = 'MoorePark_Guests';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'photo_id_path',
        'notes',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'guest_id');
    }

    public function refundTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'guest_id');
    }
}
