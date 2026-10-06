<?php

namespace Database\Factories\MoorePark;

use App\Models\MoorePark\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MoorePark\Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'floor' => $this->faker->randomElement(Room::FLOORS),
            'name' => 'Room '.$this->faker->unique()->numberBetween(1, 99),
            'has_ensuite' => $this->faker->boolean(),
            'rent_amount' => $this->faker->randomElement([800, 900, 1000, 1100, 1200]),
            'is_active' => true,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
