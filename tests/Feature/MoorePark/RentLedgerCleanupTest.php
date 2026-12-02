<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\AuditLog;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Transaction;
use Carbon\Carbon;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class RentLedgerCleanupTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_move_out_removes_pending_rent_after_the_move_out_month_and_keeps_paid_history(): void
    {
        Carbon::setTestNow('2026-06-20');

        $assignment = Assignment::factory()->create([
            'start_date' => '2026-04-01',
            'end_date' => null,
            'is_long_term' => true,
            'monthly_rent' => 800,
        ]);

        $aprilPaid = Transaction::factory()->paid()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 800,
            'expected_amount' => 800,
            'month' => '2026-04-01',
            'description' => 'Rent - April 2026',
        ]);

        $junePending = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 800,
            'expected_amount' => 800,
            'month' => '2026-06-01',
            'description' => 'Rent - June 2026',
        ]);

        $julyPending = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 800,
            'expected_amount' => 800,
            'month' => '2026-07-01',
            'description' => 'Rent - July 2026',
        ]);

        $augustPending = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 800,
            'expected_amount' => 800,
            'month' => '2026-08-01',
            'description' => 'Rent - August 2026',
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.assignments.update', $assignment), [
            'end_date' => '2026-06-15',
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
            'monthly_rent' => 800,
        ])->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertDatabaseHas('MoorePark_Transactions', ['id' => $aprilPaid->id, 'amount' => 800]);
        $this->assertDatabaseHas('MoorePark_Transactions', ['id' => $junePending->id, 'status' => Transaction::STATUS_PENDING]);
        $this->assertDatabaseMissing('MoorePark_Transactions', ['id' => $julyPending->id]);
        $this->assertDatabaseMissing('MoorePark_Transactions', ['id' => $augustPending->id]);

        $this->assertDatabaseHas('MoorePark_AuditLogs', [
            'action' => AuditLog::ACTION_RENT_AUTO_REMOVED,
            'assignment_id' => $assignment->id,
        ]);

        Carbon::setTestNow();
    }

    public function test_move_out_does_not_remove_a_future_month_that_has_a_payment(): void
    {
        $assignment = Assignment::factory()->create([
            'start_date' => '2026-04-01',
            'is_long_term' => true,
            'monthly_rent' => 800,
        ]);

        $julyPaid = Transaction::factory()->paid()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 400,
            'expected_amount' => 800,
            'month' => '2026-07-01',
        ]);

        $julyRemainder = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 400,
            'expected_amount' => 400,
            'month' => '2026-07-01',
            'description' => 'Rent balance remaining',
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.assignments.update', $assignment), [
            'end_date' => '2026-06-15',
            'is_long_term' => '0',
            'rent_pricing_mode' => Assignment::PRICING_MONTHLY,
            'monthly_rent' => 800,
        ])->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', ['id' => $julyPaid->id]);
        $this->assertDatabaseHas('MoorePark_Transactions', ['id' => $julyRemainder->id]);
    }

    public function test_ending_an_assignment_now_removes_later_unpaid_pending_rent(): void
    {
        Carbon::setTestNow('2026-06-20');

        $assignment = Assignment::factory()->create([
            'start_date' => '2026-04-01',
            'is_long_term' => true,
            'monthly_rent' => 800,
        ]);

        $junePending = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 800,
            'month' => '2026-06-01',
        ]);

        $julyPending = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 800,
            'month' => '2026-07-01',
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.assignments.end', $assignment))
            ->assertRedirect(route('admin.moore-park.rooms.index'));

        $this->assertSame(Assignment::STATUS_ENDED, $assignment->fresh()->status);
        $this->assertDatabaseHas('MoorePark_Transactions', ['id' => $junePending->id]);
        $this->assertDatabaseMissing('MoorePark_Transactions', ['id' => $julyPending->id]);

        Carbon::setTestNow();
    }

    public function test_archiving_a_guest_removes_later_unpaid_pending_rent(): void
    {
        Carbon::setTestNow('2026-06-20');

        $guest = Guest::factory()->create(['name' => 'Alex Tenant']);
        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'start_date' => '2026-04-01',
            'is_long_term' => true,
            'monthly_rent' => 750,
        ]);

        $thisMonth = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 750,
            'month' => '2026-06-01',
        ]);

        $nextMonth = Transaction::factory()->create([
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 750,
            'month' => '2026-07-01',
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.guests.archive', $guest))
            ->assertRedirect();

        $this->assertNotNull($guest->fresh()->archived_at);
        $this->assertSame(Assignment::STATUS_ENDED, $assignment->fresh()->status);
        $this->assertDatabaseHas('MoorePark_Transactions', ['id' => $thisMonth->id]);
        $this->assertDatabaseMissing('MoorePark_Transactions', ['id' => $nextMonth->id]);

        Carbon::setTestNow();
    }

    public function test_admin_can_remove_unpaid_pending_rent_with_a_reason(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 880,
            'month' => now()->startOfMonth(),
            'description' => 'Rent - leftover month',
        ]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.transactions.destroy', $transaction), [
                'reason' => 'Line was created for a month after move-out',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('MoorePark_Transactions', ['id' => $transaction->id]);
        $this->assertDatabaseHas('MoorePark_AuditLogs', [
            'action' => AuditLog::ACTION_RENT_REMOVED,
            'transaction_id' => $transaction->id,
            'amount' => 880,
            'reason' => 'Line was created for a month after move-out',
        ]);
    }

    public function test_cannot_remove_pending_acceptance_rent(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING_ACCEPTANCE,
            'amount' => 880,
            'month' => now()->startOfMonth(),
            'paid_at' => now(),
            'payment_method' => Transaction::METHOD_ETRANSFER,
        ]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.transactions.destroy', $transaction))
            ->assertRedirect()
            ->assertSessionHas('flash_error');

        $this->assertDatabaseHas('MoorePark_Transactions', ['id' => $transaction->id]);
    }

    public function test_remove_rent_modal_is_admin_only(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 500,
        ]);

        $this->get(route('admin.moore-park.transactions.rent.remove', $transaction))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_remove_for_pending_rent(): void
    {
        Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 500,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard'))
            ->assertOk()
            ->assertSee('Remove')
            ->assertSee('+ Rent line');
    }
}
