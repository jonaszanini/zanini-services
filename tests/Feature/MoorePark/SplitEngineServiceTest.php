<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\SplitEngineService;
use Carbon\Carbon;
use Tests\IntegrationTestCase;

class SplitEngineServiceTest extends IntegrationTestCase
{
    protected SplitEngineService $splitEngine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->splitEngine = app(SplitEngineService::class);
    }

    public function test_manager_distribution_reverse_calculates_landlord_share_from_the_spec_example(): void
    {
        // Spec example: manager receives $1000 as their 45% cut ->
        // total pool = 1000 / 0.45 = 2222.22, landlord = 1222.22.
        $month = Carbon::create(2026, 8, 1);

        $result = $this->splitEngine->recordManagerDistribution($month, 1000.00);

        $this->assertEquals(2222.22, $result['total_pool']);
        $this->assertEquals(1222.22, $result['landlord_amount']);
        $this->assertEquals(1000.00, $result['manager_amount']);

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_DISTRIBUTION,
            'partner' => Transaction::PARTNER_MANAGER,
            'amount' => 1000.00,
        ]);
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_DISTRIBUTION,
            'partner' => Transaction::PARTNER_LANDLORD,
            'amount' => 1222.22,
        ]);
    }

    public function test_dashboard_figures_reflect_estimated_vs_real_and_reimbursement_before_split(): void
    {
        $month = Carbon::create(2026, 8, 1);
        $assignment = Assignment::factory()->create(['monthly_rent' => 1000]);

        // Estimated: pending rent for this month.
        Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'assignment_id' => $assignment->id,
            'amount' => 1000,
            'status' => Transaction::STATUS_PENDING,
            'month' => $month,
        ]);

        // Real: a second, paid rent transaction.
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 2000,
            'month' => $month,
        ]);

        // A paid supply expense the manager personally fronted.
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 200,
            'paid_by' => Transaction::PARTNER_MANAGER,
            'month' => $month,
        ]);

        $figures = $this->splitEngine->calculateForMonth($month);

        $this->assertEquals(3000.0, $figures['estimated_income']); // 1000 pending + 2000 paid
        $this->assertEquals(2000.0, $figures['real_income']); // only the paid one
        $this->assertEquals(200.0, $figures['real_expenses']);
        $this->assertEquals(1800.0, $figures['net_balance']); // 2000 - 200

        // Manager is reimbursed the $200 first, then 45/55 split on the rest.
        $this->assertEquals(200.0, $figures['reimbursements'][Transaction::PARTNER_MANAGER]);
        $this->assertEquals(1600.0, $figures['pool_after_reimbursement']); // 1800 - 200

        $this->assertEquals(880.0, $figures['split_share'][Transaction::PARTNER_LANDLORD]); // 1600 * 0.55
        $this->assertEquals(720.0, $figures['split_share'][Transaction::PARTNER_MANAGER]); // 1600 * 0.45

        $this->assertEquals(880.0, $figures['total_share'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(920.0, $figures['total_share'][Transaction::PARTNER_MANAGER]); // 720 + 200 reimbursement
    }
}
