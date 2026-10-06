<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Deposit;
use App\Models\MoorePark\Utility;
use App\Services\MoorePark\MonthlyInitializationService;
use Carbon\Carbon;
use Tests\IntegrationTestCase;

class MonthlyInitializationTest extends IntegrationTestCase
{
    public function test_it_generates_pending_rent_and_utility_transactions(): void
    {
        // Clear any utilities from migrations (e.g., Bell) to isolate this test.
        Utility::query()->delete();

        Assignment::factory()->create(['monthly_rent' => 1000, 'start_date' => now()->subMonths(3)]);
        Utility::factory()->create(['name' => 'Hydro', 'amount' => 120, 'is_active' => true]);

        $month = now()->startOfMonth();

        $result = app(MonthlyInitializationService::class)->runForMonth($month);

        $this->assertSame(1, $result['rent_transactions_created']);
        $this->assertSame(1, $result['utility_transactions_created']);

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => 'rent_income',
            'amount' => 1000,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => 'utility_expense',
            'amount' => 120,
            'status' => 'pending',
        ]);
    }

    public function test_it_is_idempotent_when_run_twice_for_the_same_month(): void
    {
        // Clear any utilities from migrations to isolate this test.
        Utility::query()->delete();

        Assignment::factory()->create(['monthly_rent' => 1000, 'start_date' => now()->subMonths(3)]);

        $service = app(MonthlyInitializationService::class);
        $month = now()->startOfMonth();

        $service->runForMonth($month);
        $second = $service->runForMonth($month);

        $this->assertSame(0, $second['rent_transactions_created']);
        $this->assertDatabaseCount('MoorePark_Transactions', 1);
    }

    public function test_final_month_rent_is_auto_covered_by_a_held_deposit(): void
    {
        $month = Carbon::create(2026, 9, 1);

        $assignment = Assignment::factory()->create([
            'monthly_rent' => 1000,
            'start_date' => Carbon::create(2026, 1, 1),
            'end_date' => Carbon::create(2026, 9, 15),
            'is_long_term' => false,
        ]);

        $deposit = Deposit::create([
            'assignment_id' => $assignment->id,
            'amount' => 1000,
            'status' => Deposit::STATUS_HELD,
        ]);

        app(MonthlyInitializationService::class)->runForMonth($month);

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'assignment_id' => $assignment->id,
            'type' => 'rent_income',
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('MoorePark_Deposits', [
            'id' => $deposit->id,
            'status' => Deposit::STATUS_APPLIED,
        ]);
    }

    public function test_whole_period_short_term_is_billed_once_in_the_start_month(): void
    {
        // Clear any utilities from migrations to isolate this test.
        Utility::query()->delete();

        $start = Carbon::create(2026, 8, 5);
        $end = Carbon::create(2026, 8, 20);

        $assignment = Assignment::factory()->create([
            'monthly_rent' => 1000,
            'rent_pricing_mode' => Assignment::PRICING_WHOLE_PERIOD,
            'period_rent' => 750,
            'start_date' => $start,
            'end_date' => $end,
            'is_long_term' => false,
        ]);

        $service = app(MonthlyInitializationService::class);

        $first = $service->runForMonth(Carbon::create(2026, 8, 1));
        $this->assertSame(1, $first['rent_transactions_created']);

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'assignment_id' => $assignment->id,
            'type' => 'rent_income',
            'amount' => 750,
            'status' => 'pending',
        ]);

        $second = $service->runForMonth(Carbon::create(2026, 8, 1));
        $this->assertSame(0, $second['rent_transactions_created']);
        $this->assertDatabaseCount('MoorePark_Transactions', 1);
    }

    public function test_daily_rate_short_term_is_billed_by_nights_in_each_month(): void
    {
        // Clear any utilities from migrations to isolate this test.
        Utility::query()->delete();

        $assignment = Assignment::factory()->create([
            'monthly_rent' => 900,
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 30,
            'period_rent' => null,
            'start_date' => Carbon::create(2026, 8, 21),
            'end_date' => Carbon::create(2026, 9, 3),
            'is_long_term' => false,
        ]);

        $service = app(MonthlyInitializationService::class);

        $august = $service->runForMonth(Carbon::create(2026, 8, 1));
        $this->assertSame(1, $august['rent_transactions_created']);
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'assignment_id' => $assignment->id,
            'type' => 'rent_income',
            'amount' => 330,
            'description' => 'Daily rent - 11 nights × $30.00',
        ]);

        $september = $service->runForMonth(Carbon::create(2026, 9, 1));
        $this->assertSame(1, $september['rent_transactions_created']);
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'assignment_id' => $assignment->id,
            'type' => 'rent_income',
            'amount' => 60,
            'description' => 'Daily rent - 2 nights × $30.00',
        ]);

        $this->assertSame(0, $service->runForMonth(Carbon::create(2026, 8, 1))['rent_transactions_created']);
        $this->assertDatabaseCount('MoorePark_Transactions', 2);
    }

    public function test_ended_daily_stay_is_still_billed_when_the_month_is_initialized(): void
    {
        $assignment = Assignment::factory()->create([
            'monthly_rent' => 900,
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 30,
            'period_rent' => null,
            'start_date' => Carbon::create(2026, 8, 21),
            'end_date' => Carbon::create(2026, 9, 3),
            'is_long_term' => false,
            'status' => Assignment::STATUS_ENDED,
        ]);

        $service = app(MonthlyInitializationService::class);

        $this->assertSame(1, $service->runForMonth(Carbon::create(2026, 8, 1))['rent_transactions_created']);
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'assignment_id' => $assignment->id,
            'amount' => 330,
        ]);
    }

    public function test_variable_amount_utility_creates_a_zero_pending_line(): void
    {
        // Clear any utilities from migrations (e.g., Bell) to isolate this test.
        Utility::query()->delete();

        Utility::factory()->create([
            'name' => 'Hydro',
            'amount' => 0,
            'is_variable_amount' => true,
            'is_active' => true,
        ]);

        $month = now()->startOfMonth();
        $result = app(MonthlyInitializationService::class)->runForMonth($month);

        $this->assertSame(1, $result['utility_transactions_created']);
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => 'utility_expense',
            'amount' => 0,
            'status' => 'pending',
        ]);
    }

    public function test_pending_work_is_false_after_the_month_is_initialized(): void
    {
        Assignment::factory()->create(['monthly_rent' => 1000, 'start_date' => now()->subMonths(3)]);
        $service = app(MonthlyInitializationService::class);
        $month = now()->startOfMonth();

        $this->assertTrue($service->hasPendingWorkForMonth($month));

        $service->runForMonth($month);

        $this->assertFalse($service->hasPendingWorkForMonth($month));
    }
}
