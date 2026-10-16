<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\EtransferEmail;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\SplitEngineService;
use Illuminate\Support\Str;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class LedgerPaymentStateTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_pending_acceptance_is_excluded_from_paid_totals_until_confirmed(): void
    {
        $email = EtransferEmail::create([
            'label' => 'Tenant',
            'email' => 'tenant@example.com',
            'is_active' => true,
        ]);

        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 1000,
            'expected_amount' => 1000,
            'etransfer_email_id' => $email->id,
            'month' => now()->startOfMonth(),
            'description' => 'October rent',
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
                'amount' => 1000,
                'payment_method' => Transaction::METHOD_ETRANSFER,
                'paid_date' => '2026-10-13',
                'record_as' => 'pending_acceptance',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PENDING_ACCEPTANCE, $transaction->status);
        $this->assertSame($email->id, (int) $transaction->etransfer_email_id);
        $this->assertFalse($transaction->isPaid());

        $figures = app(SplitEngineService::class)->calculateForMonth(now()->startOfMonth());
        $this->assertEquals(1000.0, $figures['estimated_income']);
        $this->assertEquals(0.0, $figures['real_income']);
        $this->assertEquals(0.0, $figures['net_balance']);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard'))
            ->assertOk()
            ->assertSee('Pending acceptance')
            ->assertSee('Confirm received')
            ->assertSee('Sent Oct 13, 2026');

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.confirm-received', $transaction))
            ->assertRedirect()
            ->assertSessionHas('flash_success');

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PAID, $transaction->status);
        $this->assertSame($email->id, (int) $transaction->etransfer_email_id);

        $confirmed = app(SplitEngineService::class)->calculateForMonth(now()->startOfMonth());
        $this->assertEquals(1000.0, $confirmed['real_income']);
        $this->assertEquals(1000.0, $confirmed['net_balance']);
    }

    public function test_guest_cannot_confirm_a_pending_etransfer(): void
    {
        $transaction = Transaction::factory()->create([
            'status' => Transaction::STATUS_PENDING_ACCEPTANCE,
            'payment_method' => Transaction::METHOD_ETRANSFER,
        ]);

        $this->post(route('admin.moore-park.transactions.confirm-received', $transaction))
            ->assertRedirect(route('login'));
    }

    public function test_pending_acceptance_requires_an_etransfer(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 800,
            'expected_amount' => 800,
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
                'amount' => 800,
                'payment_method' => Transaction::METHOD_CASH,
                'record_as' => 'pending_acceptance',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('amount');

        $this->assertSame(Transaction::STATUS_PENDING, $transaction->fresh()->status);
    }

    public function test_partial_rent_shows_paid_of_expected_on_the_line_and_dashboard(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 880,
            'expected_amount' => 880,
            'month' => now()->startOfMonth(),
            'description' => 'Partial rent line',
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => 500,
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'paid_date' => '2026-10-10',
        ])->assertRedirect();

        $phrase = 'Paid $500.00 of $880.00, $380.00 remaining';

        $dashboard = $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard'))
            ->assertOk()
            ->assertSee($phrase);

        $this->assertGreaterThanOrEqual(2, substr_count($dashboard->getContent(), $phrase));

        $figures = app(SplitEngineService::class)->calculateForMonth(now()->startOfMonth());
        $this->assertEquals(500.0, $figures['real_income']);
        $this->assertEquals(500.0, $figures['partial_rent_paid']);
        $this->assertEquals(880.0, $figures['partial_rent_expected']);
        $this->assertEquals(380.0, $figures['partial_rent_remaining']);
    }

    public function test_older_partial_balance_notes_still_show_the_remaining_phrase(): void
    {
        Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 380,
            'expected_amount' => 380,
            'description' => 'Rent balance remaining',
            'notes' => 'Balance after partial payment of $500.00 on 2026-08-10 (original due $880.00).',
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard'))
            ->assertOk()
            ->assertSee('Paid $500.00 of $880.00, $380.00 remaining');
    }

    public function test_draw_notes_are_visible_in_the_ledger_and_long_notes_can_expand(): void
    {
        $notes = 'Whitney e-transfer for the July profit share, sent after the month had already closed and the books were done.';
        $this->assertGreaterThan(80, strlen($notes));

        Transaction::factory()->create([
            'type' => Transaction::TYPE_DISTRIBUTION,
            'partner' => Transaction::PARTNER_LANDLORD,
            'status' => Transaction::STATUS_PAID,
            'amount' => 450,
            'paid_at' => '2026-10-13',
            'month' => '2026-07-01',
            'description' => 'Partner profit distribution',
            'notes' => $notes,
        ]);

        $dashboard = $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', ['month' => '2026-07-01']))
            ->assertOk()
            ->assertSee(Str::limit($notes, 80))
            ->assertSee($notes);

        $this->assertSame(1, substr_count($dashboard->getContent(), 'Received Oct 13, 2026'));
    }
}
