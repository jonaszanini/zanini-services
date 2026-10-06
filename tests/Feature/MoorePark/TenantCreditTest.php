<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\TenantCredit;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\TenantCreditService;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class TenantCreditTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    protected TenantCreditService $creditService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creditService = app(TenantCreditService::class);
    }

    public function test_admin_can_view_guest_credit_ledger(): void
    {
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.credits.show', $guest))
            ->assertOk()
            ->assertSee($guest->name)
            ->assertSee('Available Credit')
            ->assertSee('$0.00');
    }

    public function test_admin_can_record_a_deposit(): void
    {
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.credits.store'), [
                'guest_id' => $guest->id,
                'amount' => 820.00,
                'type' => TenantCredit::TYPE_DEPOSIT,
                'description' => 'Last month rent deposit',
            ])
            ->assertRedirect(route('admin.moore-park.credits.show', $guest));

        $this->assertDatabaseHas('MoorePark_TenantCredits', [
            'guest_id' => $guest->id,
            'amount' => 820.00,
            'type' => TenantCredit::TYPE_DEPOSIT,
        ]);

        $this->assertEquals(820.00, $guest->fresh()->creditBalance());
    }

    public function test_overpayment_creates_credit(): void
    {
        $guest = Guest::factory()->create();
        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'monthly_rent' => 820.00,
        ]);

        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 820.00,
            'expected_amount' => 820.00,
            'status' => Transaction::STATUS_PENDING,
            'assignment_id' => $assignment->id,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
                'amount' => 1640.00,
                'payment_method' => Transaction::METHOD_ETRANSFER,
                'paid_date' => now()->format('Y-m-d'),
                'save_excess_as_credit' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('MoorePark_TenantCredits', [
            'guest_id' => $guest->id,
            'amount' => 820.00,
            'type' => TenantCredit::TYPE_OVERPAYMENT,
        ]);

        $this->assertEquals(820.00, $guest->fresh()->creditBalance());
    }

    public function test_credit_can_be_applied_to_pending_rent(): void
    {
        $guest = Guest::factory()->create();
        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'monthly_rent' => 820.00,
        ]);

        $this->creditService->recordDeposit([
            'guest_id' => $guest->id,
            'amount' => 820.00,
            'type' => TenantCredit::TYPE_DEPOSIT,
        ]);

        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 820.00,
            'expected_amount' => 820.00,
            'status' => Transaction::STATUS_PENDING,
            'assignment_id' => $assignment->id,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.credits.apply', $guest), [
                'transaction_id' => $transaction->id,
                'amount' => 820.00,
            ])
            ->assertRedirect();

        $transaction->refresh();

        $this->assertEquals(Transaction::STATUS_PAID, $transaction->status);
        $this->assertEquals(Transaction::METHOD_CREDIT, $transaction->payment_method);
        $this->assertEquals(0.00, $guest->fresh()->creditBalance());
    }

    public function test_credit_payments_are_not_counted_as_income(): void
    {
        $guest = Guest::factory()->create();
        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'monthly_rent' => 1000.00,
        ]);

        $this->creditService->recordDeposit([
            'guest_id' => $guest->id,
            'amount' => 1000.00,
            'type' => TenantCredit::TYPE_DEPOSIT,
        ]);

        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 1000.00,
            'expected_amount' => 1000.00,
            'status' => Transaction::STATUS_PENDING,
            'assignment_id' => $assignment->id,
            'month' => now()->startOfMonth(),
        ]);

        $this->creditService->applyCredit($transaction, 1000.00);

        $splitEngine = app(\App\Services\MoorePark\SplitEngineService::class);
        $figures = $splitEngine->calculateForMonth(now());

        $this->assertEquals(0.00, $figures['real_income']);
    }

    public function test_guest_credit_balance_shows_on_guest_list(): void
    {
        $guest = Guest::factory()->create();

        $this->creditService->recordDeposit([
            'guest_id' => $guest->id,
            'amount' => 500.00,
            'type' => TenantCredit::TYPE_DEPOSIT,
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.guests.index'))
            ->assertOk()
            ->assertSee('$500.00');
    }
}
