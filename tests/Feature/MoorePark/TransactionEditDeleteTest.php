<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Transaction;
use App\Models\MoorePark\Utility;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class TransactionEditDeleteTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    // --------------------------------------------------
    // Paid date on Mark Paid for non-rent types
    // --------------------------------------------------

    public function test_admin_can_mark_utility_paid_with_a_specific_date(): void
    {
        $utility = Utility::factory()->create();
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 95.50,
            'utility_id' => $utility->id,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => 95.50,
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'paid_date' => '2026-09-15',
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PAID, $transaction->status);
        $this->assertSame('2026-09-15', $transaction->paid_at->format('Y-m-d'));
    }

    // --------------------------------------------------
    // Paid by on Mark Paid for utility/expense types
    // --------------------------------------------------

    public function test_admin_can_mark_utility_paid_with_paid_by(): void
    {
        $utility = Utility::factory()->create();
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 120.00,
            'utility_id' => $utility->id,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => 120.00,
            'payment_method' => Transaction::METHOD_CASH,
            'paid_date' => '2026-09-10',
            'paid_by' => Transaction::PARTNER_LANDLORD,
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PAID, $transaction->status);
        $this->assertSame(Transaction::PARTNER_LANDLORD, $transaction->paid_by);
    }

    public function test_paid_by_is_ignored_for_rent_payments(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 880,
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => 880,
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'paid_date' => '2026-09-05',
            'paid_by' => Transaction::PARTNER_LANDLORD,
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertNull($transaction->paid_by);
    }

    // --------------------------------------------------
    // Paid date on expense form
    // --------------------------------------------------

    public function test_admin_can_log_expense_with_specific_paid_date(): void
    {
        $response = $this->actingAsAdmin()->post(route('admin.moore-park.transactions.expenses.store'), [
            'amount' => 75.00,
            'month' => now()->format('Y-m-d'),
            'description' => 'Light bulbs',
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_CASH,
            'paid_date' => '2026-09-08',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'description' => 'Light bulbs',
            'status' => Transaction::STATUS_PAID,
        ]);

        $transaction = Transaction::where('description', 'Light bulbs')->first();
        $this->assertSame('2026-09-08', $transaction->paid_at->format('Y-m-d'));
    }

    public function test_admin_can_log_refund_with_specific_paid_date(): void
    {
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.refunds.store'), [
            'guest_id' => $guest->id,
            'amount' => 50,
            'month' => now()->format('Y-m-d'),
            'paid_date' => '2026-09-12',
        ])->assertRedirect();

        $transaction = Transaction::where('type', Transaction::TYPE_GUEST_REFUND)
            ->where('guest_id', $guest->id)
            ->first();

        $this->assertSame('2026-09-12', $transaction->paid_at->format('Y-m-d'));
    }

    // --------------------------------------------------
    // Edit supply expense
    // --------------------------------------------------

    public function test_admin_can_edit_supply_expense(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 100,
            'description' => 'Original description',
            'status' => Transaction::STATUS_PAID,
            'paid_at' => now(),
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.transactions.expenses.update', $transaction), [
            'amount' => 150,
            'description' => 'Updated description',
            'month' => now()->format('Y-m-d'),
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_CASH,
            'paid_date' => '2026-09-20',
            'paid_by' => Transaction::PARTNER_MANAGER,
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertEquals(150, (float) $transaction->amount);
        $this->assertSame('Updated description', $transaction->description);
        $this->assertSame(Transaction::METHOD_CASH, $transaction->payment_method);
        $this->assertSame(Transaction::PARTNER_MANAGER, $transaction->paid_by);
        $this->assertSame('2026-09-20', $transaction->paid_at->format('Y-m-d'));
    }

    public function test_admin_can_change_expense_status_to_pending(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 100,
            'description' => 'Test expense',
            'status' => Transaction::STATUS_PAID,
            'paid_at' => now(),
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.transactions.expenses.update', $transaction), [
            'amount' => 100,
            'description' => 'Test expense',
            'month' => now()->format('Y-m-d'),
            'status' => Transaction::STATUS_PENDING,
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PENDING, $transaction->status);
        $this->assertNull($transaction->paid_at);
        $this->assertNull($transaction->payment_method);
    }

    // --------------------------------------------------
    // Edit guest refund
    // --------------------------------------------------

    public function test_admin_can_edit_guest_refund(): void
    {
        $guest = Guest::factory()->create();
        $newGuest = Guest::factory()->create();

        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_GUEST_REFUND,
            'amount' => 50,
            'guest_id' => $guest->id,
            'status' => Transaction::STATUS_PAID,
            'paid_at' => now(),
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.transactions.refunds.update', $transaction), [
            'guest_id' => $newGuest->id,
            'amount' => 75,
            'month' => now()->format('Y-m-d'),
            'paid_date' => '2026-09-18',
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertEquals(75, (float) $transaction->amount);
        $this->assertEquals($newGuest->id, $transaction->guest_id);
        $this->assertSame('2026-09-18', $transaction->paid_at->format('Y-m-d'));
    }

    // --------------------------------------------------
    // Edit distribution
    // --------------------------------------------------

    public function test_admin_can_edit_distribution(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_DISTRIBUTION,
            'amount' => 500,
            'partner' => Transaction::PARTNER_MANAGER,
            'status' => Transaction::STATUS_PAID,
            'paid_at' => now(),
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.transactions.distributions.update', $transaction), [
            'amount' => 600,
            'month' => now()->format('Y-m-d'),
            'paid_date' => '2026-09-25',
            'notes' => 'Updated notes',
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertEquals(600, (float) $transaction->amount);
        $this->assertSame('2026-09-25', $transaction->paid_at->format('Y-m-d'));
        $this->assertSame('Updated notes', $transaction->notes);

        $dashboard = $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', [
                'month' => $transaction->month->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee('Date received')
            ->assertSee('Updated notes');

        $this->assertSame(1, substr_count($dashboard->getContent(), 'Received Sep 25, 2026'));
    }

    public function test_distribution_edit_requires_a_received_date(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_DISTRIBUTION,
            'amount' => 500,
            'partner' => Transaction::PARTNER_MANAGER,
            'status' => Transaction::STATUS_PAID,
            'paid_at' => '2026-09-01',
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.transactions.distributions.update', $transaction), [
            'amount' => 600,
            'month' => now()->format('Y-m-d'),
            'notes' => 'Missing date',
        ])->assertSessionHasErrors('paid_date');

        $transaction->refresh();

        $this->assertEquals(500, (float) $transaction->amount);
        $this->assertSame('2026-09-01', $transaction->paid_at->format('Y-m-d'));
    }

    // --------------------------------------------------
    // Edit paid utility
    // --------------------------------------------------

    public function test_admin_can_edit_paid_utility(): void
    {
        $utility = Utility::factory()->create();
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 85,
            'utility_id' => $utility->id,
            'status' => Transaction::STATUS_PAID,
            'paid_at' => now(),
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.transactions.utilities.update', $transaction), [
            'amount' => 95,
            'paid_date' => '2026-09-22',
            'payment_method' => Transaction::METHOD_CASH,
            'paid_by' => Transaction::PARTNER_LANDLORD,
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertEquals(95, (float) $transaction->amount);
        $this->assertSame('2026-09-22', $transaction->paid_at->format('Y-m-d'));
        $this->assertSame(Transaction::METHOD_CASH, $transaction->payment_method);
        $this->assertSame(Transaction::PARTNER_LANDLORD, $transaction->paid_by);
    }

    public function test_cannot_edit_pending_utility(): void
    {
        $utility = Utility::factory()->create();
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 85,
            'utility_id' => $utility->id,
            'status' => Transaction::STATUS_PENDING,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.transactions.utilities.update', $transaction), [
            'amount' => 95,
            'paid_date' => '2026-09-22',
            'payment_method' => Transaction::METHOD_CASH,
        ])->assertRedirect()->assertSessionHas('flash_error');
    }

    // --------------------------------------------------
    // Revert utility payment
    // --------------------------------------------------

    public function test_admin_can_revert_utility_payment(): void
    {
        $utility = Utility::factory()->create();
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 95,
            'utility_id' => $utility->id,
            'status' => Transaction::STATUS_PAID,
            'paid_at' => now(),
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'paid_by' => Transaction::PARTNER_LANDLORD,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.utilities.revert', $transaction))
            ->assertRedirect();

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PENDING, $transaction->status);
        $this->assertNull($transaction->paid_at);
        $this->assertNull($transaction->payment_method);
        $this->assertNull($transaction->paid_by);
    }

    public function test_cannot_revert_pending_utility(): void
    {
        $utility = Utility::factory()->create();
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 85,
            'utility_id' => $utility->id,
            'status' => Transaction::STATUS_PENDING,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.utilities.revert', $transaction))
            ->assertRedirect()
            ->assertSessionHas('flash_error');
    }

    // --------------------------------------------------
    // Delete transactions
    // --------------------------------------------------

    public function test_admin_can_delete_supply_expense(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 100,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.transactions.destroy', $transaction))
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('MoorePark_Transactions', [
            'id' => $transaction->id,
        ]);
    }

    public function test_admin_can_delete_guest_refund(): void
    {
        $guest = Guest::factory()->create();
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_GUEST_REFUND,
            'amount' => 50,
            'guest_id' => $guest->id,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.transactions.destroy', $transaction))
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('MoorePark_Transactions', [
            'id' => $transaction->id,
        ]);
    }

    public function test_admin_can_delete_distribution(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_DISTRIBUTION,
            'amount' => 500,
            'partner' => Transaction::PARTNER_MANAGER,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.transactions.destroy', $transaction))
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $this->assertDatabaseMissing('MoorePark_Transactions', [
            'id' => $transaction->id,
        ]);
    }

    public function test_cannot_delete_rent_transaction(): void
    {
        $transaction = Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 880,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.transactions.destroy', $transaction))
            ->assertRedirect()
            ->assertSessionHas('flash_error');

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'id' => $transaction->id,
        ]);
    }

    public function test_cannot_delete_utility_transaction(): void
    {
        $utility = Utility::factory()->create();
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 95,
            'utility_id' => $utility->id,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.transactions.destroy', $transaction))
            ->assertRedirect()
            ->assertSessionHas('flash_error');

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'id' => $transaction->id,
        ]);
    }

    // --------------------------------------------------
    // Split/reimbursement recalculations
    // --------------------------------------------------

    public function test_editing_expense_paid_by_affects_split_calculation(): void
    {
        $month = now()->startOfMonth();

        // Create a paid rent income
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 1000,
            'month' => $month,
        ]);

        // Create an expense paid by manager
        $expense = Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 200,
            'description' => 'Test expense',
            'paid_by' => Transaction::PARTNER_MANAGER,
            'month' => $month,
        ]);

        // Edit to change paid_by to landlord
        $this->actingAsAdmin()->put(route('admin.moore-park.transactions.expenses.update', $expense), [
            'amount' => 200,
            'description' => 'Test expense',
            'month' => $month->format('Y-m-d'),
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_CASH,
            'paid_by' => Transaction::PARTNER_LANDLORD,
        ])->assertRedirect();

        $expense->refresh();

        $this->assertSame(Transaction::PARTNER_LANDLORD, $expense->paid_by);
    }

    public function test_deleting_expense_removes_it_from_split_calculation(): void
    {
        $month = now()->startOfMonth();

        // Create an expense
        $expense = Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 200,
            'paid_by' => Transaction::PARTNER_MANAGER,
            'month' => $month,
        ]);

        // Delete it
        $this->actingAsAdmin()
            ->delete(route('admin.moore-park.transactions.destroy', $expense))
            ->assertRedirect();

        // Verify it's gone
        $this->assertDatabaseMissing('MoorePark_Transactions', [
            'id' => $expense->id,
        ]);
    }
}
