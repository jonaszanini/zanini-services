<?php

namespace Database\Factories\MoorePark;

use App\Models\MoorePark\Room;
use App\Models\MoorePark\ShortStay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MoorePark\ShortStay>
 */
class ShortStayFactory extends Factory
{
    protected $model = ShortStay::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $checkIn = $this->faker->dateTimeBetween('now', '+30 days');
        $checkOut = (clone $checkIn)->modify('+'.rand(1, 7).' days');

        return [
            'guest_name' => $this->faker->name(),
            'room_id' => Room::factory(),
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'amount' => $this->faker->randomFloat(2, 100, 500),
            'is_nightly_rate' => false,
            'platform' => ShortStay::PLATFORM_AIRBNB,
            'is_paid' => false,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'is_paid' => true,
            'payout_date' => now(),
        ]);
    }
}
