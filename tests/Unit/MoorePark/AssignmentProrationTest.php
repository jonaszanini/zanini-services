<?php

namespace Tests\Unit\MoorePark;

use App\Models\MoorePark\Assignment;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Pins monthly-rent proration math so Carbon 3 diffIn* behaviour cannot drift totals.
 */
class AssignmentProrationTest extends TestCase
{
    public function test_full_calendar_month_returns_whole_monthly_rent(): void
    {
        $assignment = new Assignment([
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'monthly_rent' => 930,
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
        ]);

        $this->assertEquals(930.0, $assignment->proratedRentFor(Carbon::create(2026, 6, 1)));
    }

    public function test_move_in_mid_month_prorates_occupied_days_inclusive(): void
    {
        // June 2026 has 30 days; $900 / 30 = $30 per day; Jun 15–30 inclusive = 16 days → $480
        $assignment = new Assignment([
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-30',
            'monthly_rent' => 900,
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
        ]);

        $this->assertEquals(480.0, $assignment->proratedRentFor(Carbon::create(2026, 6, 1)));
    }

    public function test_move_out_mid_month_prorates_occupied_days_inclusive(): void
    {
        // August 2026 has 31 days; $620 / 31 ≈ $20/day; Aug 1–15 inclusive = 15 days → $300
        $assignment = new Assignment([
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-15',
            'monthly_rent' => 620,
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
        ]);

        $this->assertEquals(300.0, $assignment->proratedRentFor(Carbon::create(2026, 8, 1)));
    }

    public function test_stay_entirely_after_month_returns_zero(): void
    {
        $assignment = new Assignment([
            'start_date' => '2026-09-05',
            'end_date' => '2026-09-20',
            'monthly_rent' => 800,
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
        ]);

        $this->assertEquals(0.0, $assignment->proratedRentFor(Carbon::create(2026, 8, 1)));
    }

    public function test_rent_amount_for_month_delegates_to_proration_for_monthly_mode(): void
    {
        $assignment = new Assignment([
            'start_date' => '2026-07-10',
            'end_date' => '2026-07-31',
            'monthly_rent' => 775,
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
        ]);

        $month = Carbon::create(2026, 7, 1);
        $this->assertEquals($assignment->proratedRentFor($month), $assignment->rentAmountForMonth($month));
    }
}