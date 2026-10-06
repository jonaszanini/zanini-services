<?php

namespace Database\Factories\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MoorePark\Assignment>
 */
class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'room_id' => Room::factory(),
            'guest_id' => Guest::factory(),
            'start_date' => now()->subMonths(2)->startOfMonth(),
            'end_date' => null,
            'is_long_term' => true,
            'paid_last_month_upfront' => false,
            'monthly_rent' => $this->faker->randomElement([800, 900, 1000, 1100, 1200]),
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
            'period_rent' => null,
            'daily_rent' => null,
            'status' => Assignment::STATUS_ACTIVE,
        ];
    }
}
