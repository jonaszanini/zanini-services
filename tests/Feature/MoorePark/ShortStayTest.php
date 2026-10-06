<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Room;
use App\Models\MoorePark\ShortStay;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\SplitEngineService;
use Carbon\Carbon;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class ShortStayTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    protected SplitEngineService $splitEngine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->splitEngine = app(SplitEngineService::class);
    }

    public function test_admin_can_create_a_short_stay(): void
    {
        $room = Room::factory()->create();

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.short-stays.store'), [
                'guest_name' => 'John Doe',
                'room_id' => $room->id,
                'check_in' => '2026-10-15',
                'check_out' => '2026-10-18',
                'amount' => 150.00,
                'is_nightly_rate' => true,
                'platform' => ShortStay::PLATFORM_AIRBNB,
                'is_paid' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('MoorePark_ShortStays', [
            'guest_name' => 'John Doe',
            'room_id' => $room->id,
            'amount' => 150.00,
            'is_nightly_rate' => true,
            'platform' => ShortStay::PLATFORM_AIRBNB,
        ]);
    }

    public function test_short_stay_calculates_total_from_nightly_rate(): void
    {
        $room = Room::factory()->create();

        $stay = ShortStay::create([
            'guest_name' => 'Jane Doe',
            'room_id' => $room->id,
            'check_in' => Carbon::create(2026, 10, 15),
            'check_out' => Carbon::create(2026, 10, 18),
            'amount' => 100.00,
            'is_nightly_rate' => true,
            'platform' => ShortStay::PLATFORM_AIRBNB,
        ]);

        $this->assertEquals(3, $stay->nightsCount());
        $this->assertEquals(300.00, $stay->totalAmount());
    }

    public function test_admin_can_mark_short_stay_payout_received(): void
    {
        $room = Room::factory()->create();

        $stay = ShortStay::create([
            'guest_name' => 'Test Guest',
            'room_id' => $room->id,
            'check_in' => Carbon::create(2026, 10, 15),
            'check_out' => Carbon::create(2026, 10, 18),
            'amount' => 300.00,
            'is_nightly_rate' => false,
            'platform' => ShortStay::PLATFORM_AIRBNB,
            'is_paid' => false,
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.short-stays.mark-paid', $stay), [
                'payout_date' => '2026-10-20',
            ])
            ->assertRedirect();

        $stay->refresh();

        $this->assertTrue($stay->is_paid);
        $this->assertEquals('2026-10-20', $stay->payout_date->format('Y-m-d'));
    }

    public function test_short_stay_payouts_count_as_income_in_payout_month(): void
    {
        $room = Room::factory()->create();

        ShortStay::create([
            'guest_name' => 'Airbnb Guest',
            'room_id' => $room->id,
            'check_in' => Carbon::create(2026, 10, 15),
            'check_out' => Carbon::create(2026, 10, 18),
            'amount' => 500.00,
            'is_nightly_rate' => false,
            'platform' => ShortStay::PLATFORM_AIRBNB,
            'is_paid' => true,
            'payout_date' => Carbon::create(2026, 10, 25),
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 1000.00,
            'month' => Carbon::create(2026, 10, 1),
        ]);

        $figures = $this->splitEngine->calculateForMonth(Carbon::create(2026, 10, 1));

        $this->assertEquals(1500.00, $figures['real_income']);
        $this->assertEquals(500.00, $figures['short_stay_income']);
    }

    public function test_short_stays_appear_on_dashboard(): void
    {
        $room = Room::factory()->create(['name' => 'Test Room']);

        ShortStay::create([
            'guest_name' => 'Dashboard Guest',
            'room_id' => $room->id,
            'check_in' => now()->startOfMonth()->addDays(5),
            'check_out' => now()->startOfMonth()->addDays(8),
            'amount' => 200.00,
            'is_nightly_rate' => false,
            'platform' => ShortStay::PLATFORM_AIRBNB,
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', ['month' => now()->format('Y-m-d')]))
            ->assertOk()
            ->assertSee('Dashboard Guest')
            ->assertSee('Airbnb')
            ->assertSee('Test Room');
    }

    public function test_admin_can_delete_a_short_stay(): void
    {
        $room = Room::factory()->create();

        $stay = ShortStay::create([
            'guest_name' => 'Delete Me',
            'room_id' => $room->id,
            'check_in' => now(),
            'check_out' => now()->addDays(2),
            'amount' => 100.00,
            'is_nightly_rate' => false,
            'platform' => ShortStay::PLATFORM_AIRBNB,
        ]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.short-stays.destroy', $stay))
            ->assertRedirect();

        $this->assertDatabaseMissing('MoorePark_ShortStays', ['id' => $stay->id]);
    }
}
