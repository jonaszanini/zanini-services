<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Room;
use App\Models\MoorePark\TenantCredit;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\SplitEngineService;
use App\Services\MoorePark\TenantCreditService;
use Carbon\Carbon;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class TenantCreditTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    protected TenantCreditService $creditService;
    protected SplitEngineService $splitEngine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creditService = app(TenantCreditService::class);
        $this->splitEngine = app(SplitEngineService::class);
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

    public function test_admin_can_record_an_advance_payment(): void
    {
        $guest = Guest::factory()->create();

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.credits.store'), [
                'guest_id' => $guest->id,
                'amount' => 820.00,
                'description' => 'Extra payment for October',
            ])
            ->assertRedirect(route('admin.moore-park.credits.show', $guest));

        // Credit ledger entry created
        $this->assertDatabaseHas('MoorePark_TenantCredits', [
            'guest_id' => $guest->id,
            'amount' => 820.00,
            'type' => TenantCredit::TYPE_ADVANCE,
        ]);

        // Income transaction created
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'guest_id' => $guest->id,
            'type' => Transaction::TYPE_CREDIT_RECEIVED,
            'amount' => 820.00,
            'status' => Transaction::STATUS_PAID,
        ]);

        $this->assertEquals(820.00, $guest->fresh()->creditBalance());
    }

    public function test_advance_payment_is_counted_as_income(): void
    {
        $guest = Guest::factory()->create();
        $month = Carbon::create(2026, 9, 1);

        $this->creditService->recordAdvance([
            'guest_id' => $guest->id,
            'amount' => 1000.00,
            'description' => 'Advance payment',
            'month' => $month->format('Y-m-d'),
        ]);

        $figures = $this->splitEngine->calculateForMonth($month);

        $this->assertEquals(1000.00, $figures['real_income']);
    }

    public function test_overpayment_creates_credit_and_income(): void
    {
        $guest = Guest::factory()->create();
        $room = Room::factory()->create();
        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'room_id' => $room->id,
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

        // Credit ledger entry
        $this->assertDatabaseHas('MoorePark_TenantCredits', [
            'guest_id' => $guest->id,
            'amount' => 820.00,
            'type' => TenantCredit::TYPE_OVERPAYMENT,
        ]);

        // Income transaction for the excess
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'guest_id' => $guest->id,
            'type' => Transaction::TYPE_CREDIT_RECEIVED,
            'amount' => 820.00,
            'status' => Transaction::STATUS_PAID,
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

        // Record advance payment (creates income transaction)
        $this->creditService->recordAdvance([
            'guest_id' => $guest->id,
            'amount' => 820.00,
            'description' => 'Advance payment',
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

    public function test_credit_payments_are_not_double_counted_as_income(): void
    {
        $guest = Guest::factory()->create();
        $month = now()->startOfMonth();

        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'monthly_rent' => 1000.00,
        ]);

        // Record advance payment (creates $1000 income)
        $this->creditService->recordAdvance([
            'guest_id' => $guest->id,
            'amount' => 1000.00,
            'month' => $month->format('Y-m-d'),
        ]);

        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 1000.00,
            'expected_amount' => 1000.00,
            'status' => Transaction::STATUS_PENDING,
            'assignment_id' => $assignment->id,
            'month' => $month,
        ]);

        // Apply credit to rent (should NOT create additional income)
        $this->creditService->applyCredit($transaction, 1000.00);

        $figures = $this->splitEngine->calculateForMonth($month);

        // Income should be $1000 (advance payment), not $2000
        $this->assertEquals(1000.00, $figures['real_income']);
    }

    /**
     * Real scenario: $1,640 received Sep 30 as first + last at $820/mo.
     * $820 is September rent, $820 goes to credit for last month.
     * In October, the $820 credit is applied to October rent.
     */
    public function test_first_plus_last_month_payment_across_two_months(): void
    {
        $guest = Guest::factory()->create();
        $room = Room::factory()->create();
        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'monthly_rent' => 820.00,
        ]);

        $september = Carbon::create(2026, 9, 1);
        $october = Carbon::create(2026, 10, 1);

        // September rent transaction (billed $820)
        $septemberRent = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 820.00,
            'expected_amount' => 820.00,
            'status' => Transaction::STATUS_PENDING,
            'assignment_id' => $assignment->id,
            'month' => $september,
        ]);

        // Tenant pays $1,640 on Sep 30 (first + last)
        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.mark-paid', $septemberRent), [
                'amount' => 1640.00,
                'payment_method' => Transaction::METHOD_ETRANSFER,
                'paid_date' => '2026-09-30',
                'save_excess_as_credit' => true,
            ])
            ->assertRedirect();

        // Check September figures
        $sepFigures = $this->splitEngine->calculateForMonth($september);
        $this->assertEquals(1640.00, $sepFigures['real_income']); // $820 rent + $820 credit_received

        // Check credit balance
        $this->assertEquals(820.00, $guest->fresh()->creditBalance());

        // October rent transaction (billed $820)
        $octoberRent = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 820.00,
            'expected_amount' => 820.00,
            'status' => Transaction::STATUS_PENDING,
            'assignment_id' => $assignment->id,
            'month' => $october,
        ]);

        // Apply credit to October rent
        $this->creditService->applyCredit($octoberRent, 820.00);

        // Check October figures - should be $0 real income (credit payment excluded)
        $octFigures = $this->splitEngine->calculateForMonth($october);
        $this->assertEquals(0.00, $octFigures['real_income']);

        // Credit balance should be $0
        $this->assertEquals(0.00, $guest->fresh()->creditBalance());

        // Total income across both months: $1,640 (all in September)
        $this->assertEquals(1640.00, $sepFigures['real_income'] + $octFigures['real_income']);
    }

    /**
     * Real scenario: tenant paid $1,000 extra in September meant for October.
     */
    public function test_overpayment_applied_to_next_month(): void
    {
        $guest = Guest::factory()->create();
        $room = Room::factory()->create();
        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'monthly_rent' => 800.00,
        ]);

        $september = Carbon::create(2026, 9, 1);
        $october = Carbon::create(2026, 10, 1);

        // September rent: $800 due, tenant pays $1,800 ($1,000 extra for October)
        $septemberRent = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 800.00,
            'expected_amount' => 800.00,
            'status' => Transaction::STATUS_PENDING,
            'assignment_id' => $assignment->id,
            'month' => $september,
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.mark-paid', $septemberRent), [
                'amount' => 1800.00,
                'payment_method' => Transaction::METHOD_ETRANSFER,
                'paid_date' => '2026-09-15',
                'save_excess_as_credit' => true,
            ]);

        // September: $1,800 total income
        $sepFigures = $this->splitEngine->calculateForMonth($september);
        $this->assertEquals(1800.00, $sepFigures['real_income']);

        // Credit: $1,000
        $this->assertEquals(1000.00, $guest->fresh()->creditBalance());

        // October: apply $800 credit (partial), $200 remains
        $octoberRent = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 800.00,
            'status' => Transaction::STATUS_PENDING,
            'assignment_id' => $assignment->id,
            'month' => $october,
        ]);

        $this->creditService->applyCredit($octoberRent, 800.00);

        $octFigures = $this->splitEngine->calculateForMonth($october);
        $this->assertEquals(0.00, $octFigures['real_income']);

        // Remaining credit: $200
        $this->assertEquals(200.00, $guest->fresh()->creditBalance());
    }

    public function test_guest_credit_balance_shows_on_guest_list(): void
    {
        $guest = Guest::factory()->create();

        $this->creditService->recordAdvance([
            'guest_id' => $guest->id,
            'amount' => 500.00,
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.guests.index'))
            ->assertOk()
            ->assertSee('$500.00');
    }
}
