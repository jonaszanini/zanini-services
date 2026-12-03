<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Transaction;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class LedgerTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_admin_can_view_the_ledger_on_the_dashboard(): void
    {
        Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'description' => 'Rent - test',
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard'))
            ->assertOk()
            ->assertSee('Rent')
            ->assertSee('Net Balance')
            ->assertSee('+ Expense')
            ->assertSee('+ Refund')
            ->assertSee('+ Partner Draw')
            ->assertSee('Log an expense')
            ->assertSee('Log a guest refund')
            ->assertSee('Log a Partner Distribution')
            ->assertSee('Confirm')
            ->assertSee('Cancel');
    }

    public function test_dashboard_ledger_lists_every_transaction_for_the_month_without_pagination(): void
    {
        $month = now()->startOfMonth();

        for ($i = 1; $i <= 25; $i++) {
            Transaction::factory()->create([
                'type' => Transaction::TYPE_SUPPLY_EXPENSE,
                'description' => sprintf('MP ledger row %02d', $i),
                'month' => $month,
                'due_date' => $month->copy()->addDays($i),
                'status' => Transaction::STATUS_PAID,
                'paid_at' => $month,
            ]);
        }

        Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'description' => 'MP ledger rent only',
            'month' => $month,
        ]);

        Transaction::factory()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'description' => 'Other month row',
            'month' => $month->copy()->subMonth(),
        ]);

        $response = $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')]));

        $response->assertOk()
            ->assertDontSee('class="admin-pagination"', false);

        for ($i = 1; $i <= 25; $i++) {
            $response->assertSee(sprintf('MP ledger row %02d', $i));
        }

        $response->assertSee('MP ledger rent only')
            ->assertDontSee('Other month row');

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', [
                'month' => $month->format('Y-m-d'),
                'type' => Transaction::TYPE_RENT_INCOME,
            ]))
            ->assertOk()
            ->assertSee('MP ledger rent only')
            ->assertDontSee('MP ledger row 25')
            ->assertDontSee('class="admin-pagination"', false);
    }

    public function test_legacy_ledger_url_redirects_to_the_dashboard(): void
    {
        $this->actingAsAdmin()
            ->get(route('admin.moore-park.transactions.index', [
                'month' => '2026-09-01',
                'type' => Transaction::TYPE_RENT_INCOME,
            ]))
            ->assertRedirect(route('admin.moore-park.dashboard', [
                'month' => '2026-09-01',
                'type' => Transaction::TYPE_RENT_INCOME,
            ]));
    }

    public function test_admin_can_mark_rent_paid_with_a_specific_date(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 880,
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => 880,
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'paid_date' => '2026-08-05',
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PAID, $transaction->status);
        $this->assertSame('2026-08-05', $transaction->paid_at->format('Y-m-d'));
    }

    public function test_partial_rent_payment_leaves_remaining_balance_pending(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 880,
            'expected_amount' => 880,
            'month' => now()->startOfMonth(),
            'description' => 'Rent - August 2026',
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => 500,
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'paid_date' => '2026-08-10',
        ])->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'id' => $transaction->id,
            'amount' => 500,
            'expected_amount' => 880,
            'status' => Transaction::STATUS_PAID,
        ]);

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 380,
            'expected_amount' => 380,
            'status' => Transaction::STATUS_PENDING,
            'description' => 'Rent balance remaining',
        ]);

        $transaction->refresh();
        $this->assertSame(-380.0, $transaction->amountDifference());
    }

    public function test_ledger_shows_due_paid_and_difference_columns(): void
    {
        Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PAID,
            'amount' => 500,
            'expected_amount' => 880,
            'paid_at' => now(),
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'month' => now()->startOfMonth(),
            'description' => 'Rent underpay test',
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard'))
            ->assertOk()
            ->assertSee('Due')
            ->assertSee('Paid')
            ->assertSee('Diff')
            ->assertSee('$880.00')
            ->assertSee('$500.00')
            ->assertSee('-$380.00');
    }

    public function test_exact_rent_payment_has_no_difference(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 880,
            'expected_amount' => 880,
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => 880,
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'paid_date' => '2026-08-05',
        ])->assertRedirect();

        $transaction->refresh();

        $this->assertEquals(880, (float) $transaction->expected_amount);
        $this->assertEquals(880, (float) $transaction->amount);
        $this->assertNull($transaction->amountDifference());
    }

    public function test_admin_can_revert_paid_rent_to_pending(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PAID,
            'amount' => 880,
            'paid_at' => now(),
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.revert-paid', $transaction))
            ->assertRedirect(route('admin.moore-park.dashboard', [
                'month' => $transaction->month->format('Y-m-d'),
            ]));

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PENDING, $transaction->status);
        $this->assertNull($transaction->paid_at);
        $this->assertNull($transaction->payment_method);
        $this->assertEquals(880, (float) $transaction->amount);
    }

    public function test_reverting_partial_rent_merges_remaining_balance(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 880,
            'month' => now()->startOfMonth(),
            'assignment_id' => null,
            'description' => 'Rent - August 2026',
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => 500,
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'paid_date' => '2026-08-10',
        ])->assertRedirect();

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.revert-paid', $transaction))
            ->assertRedirect();

        $transaction->refresh();

        $this->assertSame(Transaction::STATUS_PENDING, $transaction->status);
        $this->assertEquals(880, (float) $transaction->amount);
        $this->assertDatabaseMissing('MoorePark_Transactions', [
            'description' => 'Rent balance remaining',
            'status' => Transaction::STATUS_PENDING,
            'amount' => 380,
        ]);
    }

    public function test_cannot_revert_non_rent_payment(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'status' => Transaction::STATUS_PAID,
            'amount' => 100,
            'paid_at' => now(),
            'payment_method' => Transaction::METHOD_CASH,
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.revert-paid', $transaction))
            ->assertRedirect()
            ->assertSessionHas('flash_error');

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'id' => $transaction->id,
            'status' => Transaction::STATUS_PAID,
        ]);
    }

    public function test_admin_can_mark_a_transaction_paid_via_cash(): void
    {
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_PENDING]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => $transaction->amount,
            'payment_method' => Transaction::METHOD_CASH,
        ])->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'id' => $transaction->id,
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_CASH,
        ]);
    }

    public function test_admin_can_mark_paid_via_etransfer_without_an_email(): void
    {
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_PENDING]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => $transaction->amount,
            'payment_method' => Transaction::METHOD_ETRANSFER,
        ])->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'id' => $transaction->id,
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'etransfer_email_id' => null,
        ]);
    }

    public function test_marking_paid_requires_an_amount(): void
    {
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_PENDING]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'payment_method' => Transaction::METHOD_ETRANSFER,
        ])->assertSessionHasErrors('amount');
    }

    public function test_admin_can_log_a_supply_expense_with_paid_by(): void
    {
        $response = $this->actingAsAdmin()->post(route('admin.moore-park.transactions.expenses.store'), [
            'amount' => 150,
            'month' => now()->format('Y-m-d'),
            'description' => 'Cleaning supplies',
            'paid_by' => Transaction::PARTNER_MANAGER,
            'status' => Transaction::STATUS_PAID,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 150,
            'paid_by' => Transaction::PARTNER_MANAGER,
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_ETRANSFER,
        ]);
    }

    public function test_admin_can_log_an_expense_paid_in_cash(): void
    {
        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.expenses.store'), [
            'amount' => 50,
            'month' => now()->format('Y-m-d'),
            'description' => 'Toilet fill valve',
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_CASH,
        ])->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'description' => 'Toilet fill valve',
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_CASH,
        ]);
    }

    public function test_admin_can_log_a_guest_refund(): void
    {
        $guest = Guest::factory()->create();

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.transactions.refunds.store'), [
            'guest_id' => $guest->id,
            'amount' => 75,
            'month' => now()->format('Y-m-d'),
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_GUEST_REFUND,
            'guest_id' => $guest->id,
            'amount' => 75,
            'status' => Transaction::STATUS_PAID,
        ]);
    }

    public function test_admin_can_enter_amount_when_marking_a_zero_amount_utility_paid(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 0,
            'status' => Transaction::STATUS_PENDING,
            'description' => 'Hydro - enter amount',
        ]);

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.mark-paid', $transaction), [
            'amount' => 94.92,
            'payment_method' => Transaction::METHOD_CASH,
        ])->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'id' => $transaction->id,
            'amount' => 94.92,
            'status' => Transaction::STATUS_PAID,
        ]);
    }

    public function test_admin_can_generate_missing_ledger_lines_for_a_month(): void
    {
        Assignment::factory()->create([
            'monthly_rent' => 1000,
            'start_date' => '2026-01-01',
            'status' => Assignment::STATUS_ACTIVE,
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.initialize-month'), [
                'month' => '2026-09-01',
            ])
            ->assertRedirect(route('admin.moore-park.dashboard', ['month' => '2026-09-01']));

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 1000,
            'status' => Transaction::STATUS_PENDING,
        ]);
    }

    public function test_initialize_month_can_return_to_the_dashboard(): void
    {
        Assignment::factory()->create([
            'monthly_rent' => 900,
            'start_date' => '2026-01-01',
            'status' => Assignment::STATUS_ACTIVE,
        ]);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.initialize-month'), [
                'month' => '2026-09-01',
                'redirect' => 'dashboard',
            ])
            ->assertRedirect(route('admin.moore-park.dashboard', ['month' => '2026-09-01']));
    }

    public function test_initialize_button_is_hidden_after_the_month_is_initialized(): void
    {
        Assignment::factory()->create([
            'monthly_rent' => 1000,
            'start_date' => '2026-01-01',
            'status' => Assignment::STATUS_ACTIVE,
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', ['month' => '2026-09-01']))
            ->assertOk()
            ->assertSee('Initialize September');

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.initialize-month'), [
            'month' => '2026-09-01',
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', ['month' => '2026-09-01']))
            ->assertOk()
            ->assertDontSee('Initialize September');
    }

    public function test_expense_and_refund_create_pages_redirect_to_dashboard_modals(): void
    {
        $this->actingAsAdmin()
            ->get(route('admin.moore-park.transactions.expenses.create', ['month' => '2026-09-01']))
            ->assertRedirect(route('admin.moore-park.dashboard', [
                'month' => '2026-09-01',
                'modal' => 'expense',
            ]));

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.transactions.refunds.create', ['month' => '2026-09-01']))
            ->assertRedirect(route('admin.moore-park.dashboard', [
                'month' => '2026-09-01',
                'modal' => 'refund',
            ]));
    }

    public function test_partner_draw_returns_to_the_dashboard(): void
    {
        $this->actingAsAdmin()
            ->post(route('admin.moore-park.dashboard.distributions.store'), [
                'month' => '2026-09-01',
                'amount' => 100,
                'received_on' => '2026-10-13',
                'redirect' => 'transactions',
            ])
            ->assertRedirect(route('admin.moore-park.dashboard', ['month' => '2026-09-01']));
    }

    public function test_admin_can_log_an_expense_with_a_new_payment_method_and_category(): void
    {
        $month = now()->startOfMonth()->format('Y-m-d');

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.expenses.store'), [
            'amount' => 89.50,
            'month' => $month,
            'description' => 'Water heater rental',
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_BILL_PAYMENT,
            'category' => Transaction::CATEGORY_RENTALS,
        ])->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'description' => 'Water heater rental',
            'payment_method' => Transaction::METHOD_BILL_PAYMENT,
            'category' => Transaction::CATEGORY_RENTALS,
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', ['month' => $month]))
            ->assertOk()
            ->assertSee('Bill payment')
            ->assertSee('Credit card')
            ->assertSee('Debit')
            ->assertSee('Rentals (e.g. water heater)')
            ->assertSee('Water heater rental');
    }

    public function test_expense_category_is_optional_and_filters_the_list(): void
    {
        $month = now()->startOfMonth()->format('Y-m-d');

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.expenses.store'), [
            'amount' => 25,
            'month' => $month,
            'description' => 'Bathroom cleaner',
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_DEBIT,
            'category' => Transaction::CATEGORY_CLEANING,
        ])->assertRedirect();

        $this->actingAsAdmin()->post(route('admin.moore-park.transactions.expenses.store'), [
            'amount' => 12,
            'month' => $month,
            'description' => 'Uncategorized bulbs',
            'status' => Transaction::STATUS_PAID,
            'payment_method' => Transaction::METHOD_CREDIT_CARD,
        ])->assertRedirect();

        $uncategorized = Transaction::query()->where('description', 'Uncategorized bulbs')->first();
        $this->assertNull($uncategorized->category);
        $this->assertSame(Transaction::METHOD_CREDIT_CARD, $uncategorized->payment_method);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', [
                'month' => $month,
                'category' => Transaction::CATEGORY_CLEANING,
            ]))
            ->assertOk()
            ->assertSee('Bathroom cleaner')
            ->assertDontSee('Uncategorized bulbs');
    }

    public function test_older_expense_can_keep_a_blank_payment_method(): void
    {
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'description' => 'Older expense',
            'amount' => 20,
            'status' => Transaction::STATUS_PAID,
            'payment_method' => null,
            'category' => null,
            'paid_at' => now(),
            'month' => now()->startOfMonth(),
        ]);

        $this->actingAsAdmin()->put(route('admin.moore-park.transactions.expenses.update', $transaction), [
            'amount' => 20,
            'month' => now()->format('Y-m-d'),
            'description' => 'Older expense',
            'status' => Transaction::STATUS_PAID,
            'payment_method' => '',
            'category' => '',
            'paid_date' => now()->format('Y-m-d'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $transaction->refresh();

        $this->assertNull($transaction->payment_method);
        $this->assertNull($transaction->category);
    }

    public function test_expense_rejects_an_unknown_payment_method_or_category(): void
    {
        $payload = [
            'amount' => 10,
            'month' => now()->format('Y-m-d'),
            'description' => 'Bad expense',
            'status' => Transaction::STATUS_PAID,
        ];

        $this->actingAsAdmin()
            ->from(route('admin.moore-park.dashboard'))
            ->post(route('admin.moore-park.transactions.expenses.store'), array_merge($payload, [
                'payment_method' => 'wire',
            ]))
            ->assertSessionHasErrors('payment_method');

        $this->actingAsAdmin()
            ->from(route('admin.moore-park.dashboard'))
            ->post(route('admin.moore-park.transactions.expenses.store'), array_merge($payload, [
                'category' => 'payroll',
            ]))
            ->assertSessionHasErrors('category');
    }
}
