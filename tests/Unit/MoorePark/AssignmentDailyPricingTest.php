<?php

namespace Tests\Unit\MoorePark;

use App\Models\MoorePark\Assignment;
use Carbon\Carbon;
use Tests\TestCase;

class AssignmentDailyPricingTest extends TestCase
{
    public function test_ankit_style_stay_is_thirteen_nights_at_thirty_dollars(): void
    {
        $assignment = new Assignment([
            'start_date' => '2026-08-21',
            'end_date' => '2026-09-03',
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 30,
        ]);

        $this->assertSame(13, $assignment->nightsCount());
        $this->assertSame(11, $assignment->nightsInMonth(Carbon::create(2026, 8, 1)));
        $this->assertSame(2, $assignment->nightsInMonth(Carbon::create(2026, 9, 1)));
        $this->assertSame(0, $assignment->nightsInMonth(Carbon::create(2026, 7, 1)));
        $this->assertEquals(330.0, $assignment->dailyRentForMonth(Carbon::create(2026, 8, 1)));
        $this->assertEquals(60.0, $assignment->dailyRentForMonth(Carbon::create(2026, 9, 1)));
        $this->assertStringContainsString('$30.00/night', $assignment->rentLabel());
        $this->assertStringContainsString('13 nights', $assignment->rentLabel());
    }

    public function test_same_day_stay_counts_as_one_night(): void
    {
        $assignment = new Assignment([
            'start_date' => '2026-08-21',
            'end_date' => '2026-08-21',
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 30,
        ]);

        $this->assertSame(1, $assignment->nightsCount());
        $this->assertSame(1, $assignment->nightsInMonth(Carbon::create(2026, 8, 1)));
        $this->assertEquals(30.0, $assignment->dailyRentForMonth(Carbon::create(2026, 8, 1)));
    }
}
