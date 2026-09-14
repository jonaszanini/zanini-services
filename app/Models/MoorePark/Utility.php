<?php

namespace App\Models\MoorePark;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Utility extends Model
{
    use HasFactory;

    protected $table = 'MoorePark_Utilities';

    protected $fillable = [
        'name',
        'amount',
        'is_variable_amount',
        'is_active',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_variable_amount' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function isVariableAmount(): bool
    {
        return (bool) $this->is_variable_amount;
    }

    /**
     * Amount used when generating the monthly pending expense.
     * Variable utilities start at 0 until the bill is known.
     */
    public function monthlyChargeAmount(): float
    {
        if ($this->isVariableAmount()) {
            return 0.0;
        }

        return (float) $this->amount;
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'utility_id');
    }
}
