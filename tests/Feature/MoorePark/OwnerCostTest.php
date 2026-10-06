<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\SplitEngineService;
use Carbon\Carbon;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class OwnerCostTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    protected SplitEngineService $splitEngine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->splitEngine = app(SplitEngineService::class);
    }

    public function test_admin_can_create_an_owner_cost_expense(): void
    {
        $this->actingAsAdmin()
            ->post(route('admin.moore-park.transactions.expenses.store'), [
                'amount' => 900.00,
                'month' => now()->format('Y-m-d'),
                'description' => 'AC repair',
                'status' => Transaction::STATUS_PAID,
                'paid_by' => Transaction::PARTNER_MANAGER,
                'is_owner_cost' => true,
                'owner_contribution' => 200.00,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 900.00,
            'description' => 'AC repair',
            'is_owner_cost' => true,
            'owner_contribution' => 200.00,
            'paid_by' => Transaction::PARTNER_MANAGER,
        ]);
    }

    public function test_owner_costs_are_excluded_from_partnership_expenses(): void
    {
        $month = Carbon::create(2026, 10, 1);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 5000,
            'month' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 500,
            'paid_by' => null,
            'is_owner_cost' => false,
            'month' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 900,
            'paid_by' => Transaction::PARTNER_MANAGER,
            'is_owner_cost' => true,
            'owner_contribution' => 200,
            'month' => $month,
        ]);

        $figures = $this->splitEngine->calculateForMonth($month);

        $this->assertEquals(5000.00, $figures['real_income']);
        $this->assertEquals(500.00, $figures['real_expenses']);
        $this->assertEquals(4500.00, $figures['net_balance']);

        $this->assertEquals(900.00, $figures['owner_costs']['total']);
        $this->assertEquals(200.00, $figures['owner_costs']['owner_contribution']);
        $this->assertEquals(700.00, $figures['owner_costs']['owed_by_owner']);
        $this->assertEquals(700.00, $figures['owner_costs']['reimbursements'][Transaction::PARTNER_MANAGER]);
    }

    public function test_owner_cost_reimbursements_are_tracked_separately(): void
    {
        $month = Carbon::create(2026, 10, 1);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 3000,
            'month' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 1000,
            'paid_by' => Transaction::PARTNER_LANDLORD,
            'is_owner_cost' => true,
            'owner_contribution' => null,
            'month' => $month,
        ]);

        $figures = $this->splitEngine->calculateForMonth($month);

        $this->assertEquals(0.00, $figures['reimbursements'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(1000.00, $figures['owner_costs']['reimbursements'][Transaction::PARTNER_LANDLORD]);
    }

    public function test_existing_sep_2026_split_still_correct(): void
    {
        $month = Carbon::create(2026, 9, 1);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 7820.00,
            'month' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 5715.40,
            'paid_by' => Transaction::PARTNER_LANDLORD,
            'month' => $month,
        ]);

        $figures = $this->splitEngine->calculateForMonth($month);

        $this->assertEquals(7820.0, $figures['real_income']);
        $this->assertEquals(5715.4, $figures['real_expenses']);
        $this->assertEquals(2104.60, $figures['net_balance']);
        $this->assertEquals(6872.93, $figures['total_share'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(947.07, $figures['total_share'][Transaction::PARTNER_MANAGER]);
    }
}
