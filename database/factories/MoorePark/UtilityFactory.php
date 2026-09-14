<?php

namespace Database\Factories\MoorePark;

use App\Models\MoorePark\Utility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MoorePark\Utility>
 */
class UtilityFactory extends Factory
{
    protected $model = Utility::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'name' => $this->faker->randomElement(['Bell', 'Hydro', 'Water', 'Internet']),
            'amount' => $this->faker->randomFloat(2, 50, 250),
            'is_variable_amount' => false,
            'is_active' => true,
        ];
    }
}
