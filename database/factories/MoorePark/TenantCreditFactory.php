<?php

namespace Database\Factories\MoorePark;

use App\Models\MoorePark\Guest;
use App\Models\MoorePark\TenantCredit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MoorePark\TenantCredit>
 */
class TenantCreditFactory extends Factory
{
    protected $model = TenantCredit::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'guest_id' => Guest::factory(),
            'amount' => $this->faker->randomFloat(2, 100, 1000),
            'type' => TenantCredit::TYPE_DEPOSIT,
            'description' => 'Deposit',
            'month' => now()->startOfMonth(),
            'recorded_at' => now(),
        ];
    }
}
