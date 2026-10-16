<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\EtransferEmail;
use App\Models\MoorePark\Transaction;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class EtransferLinkTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_existing_etransfer_link_is_preserved_when_marking_paid(): void
    {
        $email = EtransferEmail::create([
            'label' => 'Test Email',
            'email' => 'test@example.com',
            'is_active' => true,
        ]);

        $transaction = Transaction::factory()->create([
            'status' => Transaction::STATUS_PENDING,
            'amount' => 500.00,
            'etransfer_email_id' => $email->id,
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
                'amount' => 500.00,
                'payment_method' => Transaction::METHOD_ETRANSFER,
                'paid_date' => now()->format('Y-m-d'),
            ])
            ->assertRedirect();

        $transaction->refresh();

        $this->assertEquals($email->id, $transaction->etransfer_email_id);
    }

    public function test_blank_etransfer_email_id_does_not_clear_an_existing_link(): void
    {
        $email = EtransferEmail::create([
            'label' => 'Kept Email',
            'email' => 'kept@example.com',
            'is_active' => true,
        ]);

        $transaction = Transaction::factory()->create([
            'status' => Transaction::STATUS_PENDING,
            'amount' => 500.00,
            'etransfer_email_id' => $email->id,
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
                'amount' => 500.00,
                'payment_method' => Transaction::METHOD_ETRANSFER,
                'paid_date' => now()->format('Y-m-d'),
                'etransfer_email_id' => '',
            ])
            ->assertRedirect();

        $this->assertEquals($email->id, $transaction->fresh()->etransfer_email_id);
    }

    public function test_revert_clears_the_etransfer_link(): void
    {
        $email = EtransferEmail::create([
            'label' => 'Revert Email',
            'email' => 'revert@example.com',
            'is_active' => true,
        ]);

        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PAID,
            'amount' => 500.00,
            'paid_at' => now(),
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'etransfer_email_id' => $email->id,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.revert-paid', $transaction))
            ->assertRedirect();

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PENDING, $transaction->status);
        $this->assertNull($transaction->etransfer_email_id);
    }

    public function test_etransfer_link_can_be_set_when_marking_paid(): void
    {
        $email = EtransferEmail::create([
            'label' => 'New Email',
            'email' => 'new@example.com',
            'is_active' => true,
        ]);

        $transaction = Transaction::factory()->create([
            'status' => Transaction::STATUS_PENDING,
            'amount' => 500.00,
            'etransfer_email_id' => null,
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
                'amount' => 500.00,
                'payment_method' => Transaction::METHOD_ETRANSFER,
                'paid_date' => now()->format('Y-m-d'),
                'etransfer_email_id' => $email->id,
            ])
            ->assertRedirect();

        $transaction->refresh();

        $this->assertEquals($email->id, $transaction->etransfer_email_id);
    }

    public function test_duplicate_etransfer_link_is_prevented(): void
    {
        $email = EtransferEmail::create([
            'label' => 'Shared Email',
            'email' => 'shared@example.com',
            'is_active' => true,
        ]);

        Transaction::factory()->create([
            'status' => Transaction::STATUS_PAID,
            'amount' => 500.00,
            'etransfer_email_id' => $email->id,
        ]);

        $transaction2 = Transaction::factory()->create([
            'status' => Transaction::STATUS_PENDING,
            'amount' => 300.00,
            'etransfer_email_id' => null,
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.mark-paid', $transaction2), [
                'amount' => 300.00,
                'payment_method' => Transaction::METHOD_ETRANSFER,
                'paid_date' => now()->format('Y-m-d'),
                'etransfer_email_id' => $email->id,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors();
    }
}
