<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Deposit;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Room;
use App\Models\MoorePark\Transaction;
use Carbon\Carbon;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class AssignmentsTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_admin_can_assign_a_guest_to_a_room_with_a_deposit(): void
    {
        $room = Room::factory()->create(['rent_amount' => 1000]);
        $guest = Guest::factory()->create();

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => now()->toDateString(),
            'is_long_term' => '1',
            // Hidden short-term CAD fields may still post 0.00 (currency mask).
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
            'monthly_rent' => '0.00',
            'period_rent' => '0.00',
            'paid_last_month_upfront' => '1',
            'deposit_amount' => 1000,
        ]);

        $response->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'monthly_rent' => 1000,
            'is_long_term' => 1,
            'status' => Assignment::STATUS_ACTIVE,
        ]);

        $this->assertDatabaseHas('MoorePark_Deposits', [
            'amount' => 1000,
            'status' => Deposit::STATUS_HELD,
        ]);
    }

    public function test_admin_can_add_an_end_date_to_a_long_term_assignment(): void
    {
        $assignment = Assignment::factory()->create(['is_long_term' => true, 'end_date' => null]);

        $endDate = now()->addMonths(2)->toDateString();

        $this->actingAsAdmin()->put(route('admin.moore-park.assignments.update', $assignment), [
            'end_date' => $endDate,
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
            'monthly_rent' => $assignment->monthly_rent,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'id' => $assignment->id,
            'end_date' => $endDate,
            'is_long_term' => 0,
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
        ]);
    }

    public function test_ending_an_assignment_refunds_a_held_deposit(): void
    {
        $assignment = Assignment::factory()->create();
        $deposit = Deposit::create([
            'assignment_id' => $assignment->id,
            'amount' => 500,
            'status' => Deposit::STATUS_HELD,
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.end', $assignment))
            ->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'id' => $assignment->id,
            'status' => Assignment::STATUS_ENDED,
        ]);

        $this->assertDatabaseHas('MoorePark_Deposits', [
            'id' => $deposit->id,
            'status' => Deposit::STATUS_REFUNDED,
        ]);
    }

    public function test_short_term_assignment_can_use_a_custom_monthly_rate(): void
    {
        $room = Room::factory()->create(['rent_amount' => 1000]);
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
            'monthly_rent' => 1400,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'is_long_term' => 0,
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
            'monthly_rent' => 1400,
            'period_rent' => null,
        ]);
    }

    public function test_short_term_assignment_can_use_a_flat_whole_period_price(): void
    {
        $room = Room::factory()->create(['rent_amount' => 1000]);
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_WHOLE_PERIOD,
            'period_rent' => 650,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'is_long_term' => 0,
            'rent_pricing_mode' => Assignment::PRICING_WHOLE_PERIOD,
            'period_rent' => 650,
        ]);
    }

    public function test_short_term_assignment_can_use_a_daily_rate(): void
    {
        Carbon::setTestNow('2026-09-14');

        $room = Room::factory()->create(['rent_amount' => 900]);
        $guest = Guest::factory()->create(['name' => 'Ankit']);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.assignments.create', ['room_id' => $room->id]))
            ->assertOk()
            ->assertSee('Daily rate (nights × rate)')
            ->assertSee('Airbnb');

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => '2026-08-21',
            'end_date' => '2026-09-03',
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 30,
            'monthly_rent' => '0.00',
            'period_rent' => '0.00',
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'is_long_term' => 0,
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 30,
            'period_rent' => null,
            'start_date' => '2026-08-21',
            'end_date' => '2026-09-03',
        ]);

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'guest_id' => $guest->id,
            'status' => Assignment::STATUS_ENDED,
        ]);

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 330,
            'month' => '2026-08-01',
            'description' => 'Daily rent - 11 nights × $30.00',
        ]);
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 60,
            'month' => '2026-09-01',
            'description' => 'Daily rent - 2 nights × $30.00',
        ]);

        Carbon::setTestNow();
    }

    public function test_short_term_daily_assignment_requires_a_daily_rate(): void
    {
        $room = Room::factory()->create();
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => '2026-08-21',
            'end_date' => '2026-09-03',
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
        ])->assertSessionHasErrors(['daily_rent']);
    }

    public function test_short_term_assignment_requires_an_end_date_and_price(): void
    {
        $room = Room::factory()->create();
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => now()->toDateString(),
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_WHOLE_PERIOD,
        ])->assertSessionHasErrors(['end_date', 'period_rent']);
    }

    public function test_admin_can_assign_two_guests_to_the_same_room(): void
    {
        $room = Room::factory()->create(['rent_amount' => 1000, 'name' => 'Shared Room']);
        $guestA = Guest::factory()->create(['name' => 'Alex Roommate']);
        $guestB = Guest::factory()->create(['name' => 'Bailey Roommate']);

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => $guestA->id,
            'start_date' => now()->toDateString(),
            'is_long_term' => '1',
            'monthly_rent' => 500,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => $guestB->id,
            'start_date' => now()->toDateString(),
            'is_long_term' => '1',
            'monthly_rent' => 500,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertSame(2, Assignment::where('room_id', $room->id)->where('status', Assignment::STATUS_ACTIVE)->count());

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.rooms.index'))
            ->assertOk()
            ->assertSee('Alex Roommate')
            ->assertSee('Bailey Roommate')
            ->assertSee('Add Roommate')
            ->assertSee('Occupied');
    }

    public function test_long_term_assignment_can_use_a_custom_monthly_rent_share(): void
    {
        $room = Room::factory()->create(['rent_amount' => 1000]);
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => now()->toDateString(),
            'is_long_term' => '1',
            'monthly_rent' => 450,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'is_long_term' => 1,
            'monthly_rent' => 450,
        ]);
    }

    public function test_past_short_term_stay_does_not_occupy_the_room(): void
    {
        Carbon::setTestNow('2026-09-14');

        $room = Room::factory()->create(['name' => '1B Unique', 'floor' => Room::FLOOR_FIRST]);
        $guest = Guest::factory()->create(['name' => 'Ankit Past Stay']);

        Assignment::factory()->create([
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => '2026-08-21',
            'end_date' => '2026-09-03',
            'is_long_term' => false,
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 30,
            'status' => Assignment::STATUS_ACTIVE,
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.rooms.index'))
            ->assertOk()
            ->assertSee('1B Unique')
            ->assertSee('Vacant')
            ->assertDontSee('Occupied')
            ->assertDontSee('Ankit Past Stay');

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'guest_id' => $guest->id,
            'status' => Assignment::STATUS_ENDED,
        ]);

        Carbon::setTestNow();
    }

    public function test_current_short_term_stay_still_occupies_the_room(): void
    {
        Carbon::setTestNow('2026-08-25');

        $room = Room::factory()->create(['name' => '1B Current', 'floor' => Room::FLOOR_FIRST]);
        $guest = Guest::factory()->create(['name' => 'Ankit Current Stay']);

        Assignment::factory()->create([
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => '2026-08-21',
            'end_date' => '2026-09-03',
            'is_long_term' => false,
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 30,
            'status' => Assignment::STATUS_ACTIVE,
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.rooms.index'))
            ->assertOk()
            ->assertSee('Occupied')
            ->assertSee('Ankit Current Stay');

        Carbon::setTestNow();
    }

    public function test_airbnb_is_always_listed_and_creates_a_named_guest(): void
    {
        $room = Room::factory()->create(['rent_amount' => 900]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.assignments.create', ['room_id' => $room->id]))
            ->assertOk()
            ->assertSee('Airbnb')
            ->assertSee('Airbnb guest name')
            ->assertSee('USD (convert to CAD)');

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => Guest::AIRBNB_SELECT_VALUE,
            'airbnb_guest_name' => 'Priya Traveler',
            'amount_currency' => 'CAD',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 80,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Guests', [
            'name' => 'Priya Traveler',
            'source' => Guest::SOURCE_AIRBNB,
        ]);

        $guest = Guest::where('name', 'Priya Traveler')->first();
        $this->assertNotNull($guest);
        $this->assertSame('Airbnb · Priya Traveler', $guest->displayName());

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 80,
        ]);
    }

    public function test_airbnb_usd_amount_is_converted_to_cad(): void
    {
        $room = Room::factory()->create(['rent_amount' => 900]);

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => Guest::AIRBNB_SELECT_VALUE,
            'airbnb_guest_name' => 'USD Guest',
            'amount_currency' => 'USD',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_WHOLE_PERIOD,
            'period_rent' => 200,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Assignments', [
            'rent_pricing_mode' => Assignment::PRICING_WHOLE_PERIOD,
            'period_rent' => 276,
        ]);
    }

    public function test_airbnb_assignment_requires_a_guest_name(): void
    {
        $room = Room::factory()->create();

        $this->actingAsAdmin()->post(route('admin.moore-park.assignments.store'), [
            'room_id' => $room->id,
            'guest_id' => Guest::AIRBNB_SELECT_VALUE,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 50,
        ])->assertSessionHasErrors('airbnb_guest_name');
    }

    public function test_airbnb_stays_in_the_guest_list_even_when_an_airbnb_guest_occupies_a_room(): void
    {
        $room = Room::factory()->create();
        $guest = Guest::factory()->create([
            'name' => 'Booked Traveler',
            'source' => Guest::SOURCE_AIRBNB,
        ]);
        Assignment::factory()->create([
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => null,
            'is_long_term' => true,
            'status' => Assignment::STATUS_ACTIVE,
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.assignments.create'))
            ->assertOk()
            ->assertSee('value="airbnb"', false)
            ->assertDontSee('Booked Traveler');
    }
}
