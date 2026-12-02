<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\AuditLog;
use App\Models\MoorePark\Room;
use App\Models\MoorePark\Transaction;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class RentAmountEditTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_admin_can_edit_a_pending_rent_amount(): void
    {
        $assignment = Assignment::factory()->create(['monthly_rent' => 500]);
        $transaction = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 500,
            'expected_amount' => 500,
            'month' => '2026-03-01',
        ]);

        $this->actingAsAdmin()
            ->put(route('admin.moore-park.transactions.rent.update', $transaction), [
                'amount' => 600,
                'reason' => 'Corrected the billed share',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $transaction->refresh();
        $this->assertEquals(600.0, (float) $transaction->amount);
        $this->assertEquals(600.0, (float) $transaction->expected_amount);

        $this->assertDatabaseHas('MoorePark_AuditLogs', [
            'action' => AuditLog::ACTION_RENT_AMOUNT_EDITED,
            'transaction_id' => $transaction->id,
            'old_amount' => 500,
            'new_amount' => 600,
            'reason' => 'Corrected the billed share',
        ]);
    }

    public function test_overpaid_paid_rent_shows_edit_on_dashboard_and_can_raise_billed_to_paid(): void
    {
        $assignment = Assignment::factory()->create(['monthly_rent' => 500]);
        $month = '2026-05-01';
        $paid = Transaction::factory()->paid()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 600,
            'expected_amount' => 500,
            'month' => $month,
        ]);

        $this->assertTrue($paid->canEditRentAmount());

        $editUrl = route('admin.moore-park.transactions.rent.edit', $paid);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', ['month' => $month]))
            ->assertOk()
            ->assertSee($editUrl, false);

        $this->actingAsAdmin()
            ->put(route('admin.moore-park.transactions.rent.update', $paid), [
                'amount' => 600,
                'reason' => 'Align billed amount with what was received',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $paid->refresh();
        $this->assertEquals(600.0, (float) $paid->amount);
        $this->assertEquals(600.0, (float) $paid->expected_amount);
    }

    public function test_cannot_set_billed_rent_below_the_amount_already_paid(): void
    {
        $assignment = Assignment::factory()->create(['monthly_rent' => 500]);
        $paid = Transaction::factory()->paid()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 200,
            'expected_amount' => 500,
            'month' => '2026-03-01',
        ]);
        Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 300,
            'expected_amount' => 300,
            'month' => '2026-03-01',
            'description' => 'Rent balance remaining',
        ]);

        $this->actingAsAdmin()
            ->put(route('admin.moore-park.transactions.rent.update', $paid), [
                'amount' => 100,
            ])
            ->assertSessionHasErrors('amount');

        $this->assertEquals(200.0, (float) $paid->fresh()->amount);
        $this->assertEquals(500.0, (float) $paid->fresh()->expected_amount);
    }

    public function test_editing_partial_rent_recomputes_the_remaining_balance(): void
    {
        $assignment = Assignment::factory()->create(['monthly_rent' => 500]);
        $paid = Transaction::factory()->paid()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 200,
            'expected_amount' => 500,
            'month' => '2026-03-01',
        ]);
        $remainder = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 300,
            'expected_amount' => 300,
            'month' => '2026-03-01',
            'description' => 'Rent balance remaining',
        ]);

        $this->actingAsAdmin()
            ->put(route('admin.moore-park.transactions.rent.update', $paid), [
                'amount' => 600,
            ])
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $this->assertEquals(200.0, (float) $paid->fresh()->amount);
        $this->assertEquals(600.0, (float) $paid->fresh()->expected_amount);
        $this->assertEquals(400.0, (float) $remainder->fresh()->amount);
    }

    public function test_changing_monthly_rent_updates_unpaid_lines_from_the_effective_month(): void
    {
        $room = Room::factory()->create(['rent_amount' => 1000, 'name' => 'Room A']);
        $first = Assignment::factory()->create([
            'room_id' => $room->id,
            'monthly_rent' => 500,
            'is_long_term' => true,
            'start_date' => '2026-01-01',
        ]);
        $second = Assignment::factory()->create([
            'room_id' => $room->id,
            'monthly_rent' => 500,
            'is_long_term' => true,
            'start_date' => '2026-01-01',
        ]);

        foreach ([$first, $second] as $assignment) {
            Transaction::factory()->paid()->create([
                'assignment_id' => $assignment->id,
                'type' => Transaction::TYPE_RENT_INCOME,
                'amount' => 500,
                'expected_amount' => 500,
                'month' => '2026-02-01',
            ]);
            Transaction::factory()->create([
                'assignment_id' => $assignment->id,
                'type' => Transaction::TYPE_RENT_INCOME,
                'status' => Transaction::STATUS_PENDING,
                'amount' => 500,
                'expected_amount' => 500,
                'month' => '2026-03-01',
            ]);
            Transaction::factory()->create([
                'assignment_id' => $assignment->id,
                'type' => Transaction::TYPE_RENT_INCOME,
                'status' => Transaction::STATUS_PENDING,
                'amount' => 500,
                'expected_amount' => 500,
                'month' => '2026-04-01',
            ]);
        }

        foreach ([$first, $second] as $assignment) {
            $this->actingAsAdmin()->put(route('admin.moore-park.assignments.update', $assignment), [
                'is_long_term' => '1',
                'monthly_rent' => 600,
                'rent_effective_on' => '2026-03-01',
            ])->assertRedirect(route('admin.moore-park.rooms.index'));
        }

        foreach ([$first, $second] as $assignment) {
            $this->assertEquals(600.0, (float) $assignment->fresh()->monthly_rent);
            $this->assertEquals(
                500.0,
                (float) Transaction::query()
                    ->where('assignment_id', $assignment->id)
                    ->whereDate('month', '2026-02-01')
                    ->value('amount')
            );
            $this->assertEquals(
                600.0,
                (float) Transaction::query()
                    ->where('assignment_id', $assignment->id)
                    ->whereDate('month', '2026-03-01')
                    ->where('status', Transaction::STATUS_PENDING)
                    ->value('amount')
            );
            $this->assertEquals(
                600.0,
                (float) Transaction::query()
                    ->where('assignment_id', $assignment->id)
                    ->whereDate('month', '2026-04-01')
                    ->where('status', Transaction::STATUS_PENDING)
                    ->value('amount')
            );
        }

        $this->assertDatabaseHas('MoorePark_AuditLogs', [
            'action' => AuditLog::ACTION_RENT_RATE_APPLIED,
            'assignment_id' => $first->id,
            'new_amount' => 600,
        ]);
    }

    public function test_rate_change_does_not_alter_a_fully_paid_month_on_or_after_the_effective_date(): void
    {
        $assignment = Assignment::factory()->create([
            'monthly_rent' => 500,
            'is_long_term' => true,
            'start_date' => '2026-01-01',
        ]);

        $paidMarch = Transaction::factory()->paid()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 500,
            'expected_amount' => 500,
            'month' => '2026-03-01',
        ]);

        $pendingApril = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 500,
            'expected_amount' => 500,
            'month' => '2026-04-01',
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.assignments.update', $assignment), [
            'is_long_term' => '1',
            'monthly_rent' => 600,
            'rent_effective_on' => '2026-03-01',
        ])->assertRedirect();

        $this->assertEquals(500.0, (float) $paidMarch->fresh()->amount);
        $this->assertEquals(500.0, (float) $paidMarch->fresh()->expected_amount);
        $this->assertEquals(600.0, (float) $pendingApril->fresh()->amount);
    }

    public function test_monthly_rent_change_requires_an_effective_date(): void
    {
        $assignment = Assignment::factory()->create(['monthly_rent' => 500, 'is_long_term' => true]);

        $this->actingAsAdmin()->put(route('admin.moore-park.assignments.update', $assignment), [
            'is_long_term' => '1',
            'monthly_rent' => 600,
        ])->assertSessionHasErrors('rent_effective_on');

        $this->assertEquals(500.0, (float) $assignment->fresh()->monthly_rent);
    }

    public function test_admin_can_add_a_one_off_rent_line_for_a_past_month(): void
    {
        $assignment = Assignment::factory()->create(['monthly_rent' => 500]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.rent.store'), [
                'assignment_id' => $assignment->id,
                'month' => '2026-02-01',
                'amount' => 250,
                'reason' => 'Leftover payment needs a month to apply to',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 250,
        ]);

        $this->assertDatabaseHas('MoorePark_AuditLogs', [
            'action' => AuditLog::ACTION_RENT_LINE_CREATED,
            'assignment_id' => $assignment->id,
            'amount' => 250,
        ]);
    }

    public function test_duplicate_rent_line_requires_explicit_confirmation(): void
    {
        $assignment = Assignment::factory()->create(['monthly_rent' => 500]);
        Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 500,
            'month' => '2026-02-01',
        ]);

        $this->actingAsAdmin()
            ->from(route('admin.moore-park.dashboard'))
            ->post(route('admin.moore-park.transactions.rent.store'), [
                'assignment_id' => $assignment->id,
                'month' => '2026-02-01',
                'amount' => 250,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('assignment_id');

        $this->assertSame(1, Transaction::query()->where('assignment_id', $assignment->id)->count());

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.rent.store'), [
                'assignment_id' => $assignment->id,
                'month' => '2026-02-01',
                'amount' => 250,
                'confirm_duplicate' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $this->assertSame(2, Transaction::query()->where('assignment_id', $assignment->id)->count());
    }

    public function test_rent_edit_and_create_are_admin_only(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 500,
        ]);

        $this->put(route('admin.moore-park.transactions.rent.update', $transaction), [
            'amount' => 600,
        ])->assertRedirect(route('login'));

        $this->post(route('admin.moore-park.transactions.rent.store'), [
            'assignment_id' => 1,
            'month' => '2026-02-01',
            'amount' => 250,
        ])->assertRedirect(route('login'));
    }
}
