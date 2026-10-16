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

        $result = $this->splitEngine->recordManagerDistribution($month, 1000.00, null, Carbon::parse('2026-08-20'));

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

    public function test_dashboard_figures_reflect_estimated_vs_real_and_reimbursement_on_top_of_split(): void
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

        // Manager is reimbursed $200, then both partners split the full net balance.
        // Reimbursements are paid on top of the split share, not subtracted from the
        // pool first — otherwise out-of-pocket expenses get double-counted.
        $this->assertEquals(200.0, $figures['reimbursements'][Transaction::PARTNER_MANAGER]);

        // 55/45 split of the entire net balance (1800), not a reduced pool.
        $this->assertEquals(990.0, $figures['split_share'][Transaction::PARTNER_LANDLORD]); // 1800 * 0.55
        $this->assertEquals(810.0, $figures['split_share'][Transaction::PARTNER_MANAGER]); // 1800 * 0.45

        $this->assertEquals(990.0, $figures['total_share'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(1010.0, $figures['total_share'][Transaction::PARTNER_MANAGER]); // 810 + 200 reimbursement

        // Total shares equal real income since all expenses were paid out of pocket.
        $this->assertEquals(
            $figures['real_income'],
            $figures['total_share'][Transaction::PARTNER_LANDLORD] + $figures['total_share'][Transaction::PARTNER_MANAGER]
        );
    }

    public function test_split_calculation_with_no_out_of_pocket_expenses(): void
    {
        $month = Carbon::create(2026, 9, 1);

        // Real income: 5000
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 5000,
            'month' => $month,
        ]);

        // Expense paid from house funds (paid_by = null).
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 1000,
            'paid_by' => null,
            'month' => $month,
        ]);

        $figures = $this->splitEngine->calculateForMonth($month);

        $this->assertEquals(5000.0, $figures['real_income']);
        $this->assertEquals(1000.0, $figures['real_expenses']);
        $this->assertEquals(4000.0, $figures['net_balance']); // 5000 - 1000

        // No reimbursements since expense wasn't paid out of pocket.
        $this->assertEquals(0.0, $figures['reimbursements'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(0.0, $figures['reimbursements'][Transaction::PARTNER_MANAGER]);

        // 55/45 split of net balance.
        $this->assertEquals(2200.0, $figures['split_share'][Transaction::PARTNER_LANDLORD]); // 4000 * 0.55
        $this->assertEquals(1800.0, $figures['split_share'][Transaction::PARTNER_MANAGER]); // 4000 * 0.45

        $this->assertEquals(2200.0, $figures['total_share'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(1800.0, $figures['total_share'][Transaction::PARTNER_MANAGER]);

        // Total shares equal net balance (not full income, since expense was paid from house funds).
        $this->assertEquals(
            $figures['net_balance'],
            $figures['total_share'][Transaction::PARTNER_LANDLORD] + $figures['total_share'][Transaction::PARTNER_MANAGER]
        );
    }

    public function test_split_calculation_with_expenses_paid_by_both_partners(): void
    {
        $month = Carbon::create(2026, 9, 1);

        // Real income: 10000
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 10000,
            'month' => $month,
        ]);

        // Landlord pays $600 out of pocket for utilities.
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 600,
            'paid_by' => Transaction::PARTNER_LANDLORD,
            'month' => $month,
        ]);

        // Manager pays $400 out of pocket for supplies.
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 400,
            'paid_by' => Transaction::PARTNER_MANAGER,
            'month' => $month,
        ]);

        $figures = $this->splitEngine->calculateForMonth($month);

        $this->assertEquals(10000.0, $figures['real_income']);
        $this->assertEquals(1000.0, $figures['real_expenses']); // 600 + 400
        $this->assertEquals(9000.0, $figures['net_balance']); // 10000 - 1000

        // Reimbursements match what each partner paid out of pocket.
        $this->assertEquals(600.0, $figures['reimbursements'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(400.0, $figures['reimbursements'][Transaction::PARTNER_MANAGER]);

        // 55/45 split of the full net balance.
        $this->assertEquals(4950.0, $figures['split_share'][Transaction::PARTNER_LANDLORD]); // 9000 * 0.55
        $this->assertEquals(4050.0, $figures['split_share'][Transaction::PARTNER_MANAGER]); // 9000 * 0.45

        // Total = reimbursement + split share.
        $this->assertEquals(5550.0, $figures['total_share'][Transaction::PARTNER_LANDLORD]); // 600 + 4950
        $this->assertEquals(4450.0, $figures['total_share'][Transaction::PARTNER_MANAGER]); // 400 + 4050

        // Total shares equal real income since all expenses were paid out of pocket.
        $this->assertEquals(
            $figures['real_income'],
            $figures['total_share'][Transaction::PARTNER_LANDLORD] + $figures['total_share'][Transaction::PARTNER_MANAGER]
        );
    }

    public function test_split_calculation_sep_2026_real_example_all_expenses_paid_by_landlord(): void
    {
        // Real example from September 2026 that exposed the bug:
        // Income 7,820.00, expenses 5,715.40 (all paid by landlord Whitney).
        // Old buggy code: net 2,104.60, then subtracted reimbursements again
        // giving a negative pool and wrong splits.
        // Correct: pool to split is the net (2,104.60), landlord gets reimbursement + 55% of net.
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
        $this->assertEquals(2104.60, $figures['net_balance']); // 7820 - 5715.40

        // Landlord is reimbursed the full expense amount.
        $this->assertEquals(5715.40, $figures['reimbursements'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(0.0, $figures['reimbursements'][Transaction::PARTNER_MANAGER]);

        // 55/45 split of the net balance (2,104.60).
        $this->assertEquals(1157.53, $figures['split_share'][Transaction::PARTNER_LANDLORD]); // 2104.60 * 0.55
        $this->assertEquals(947.07, $figures['split_share'][Transaction::PARTNER_MANAGER]); // 2104.60 * 0.45

        // Total = reimbursement + split share.
        $this->assertEquals(6872.93, $figures['total_share'][Transaction::PARTNER_LANDLORD]); // 5715.40 + 1157.53
        $this->assertEquals(947.07, $figures['total_share'][Transaction::PARTNER_MANAGER]);

        // Total shares equal real income since all expenses were paid out of pocket.
        $this->assertEquals(
            $figures['real_income'],
            $figures['total_share'][Transaction::PARTNER_LANDLORD] + $figures['total_share'][Transaction::PARTNER_MANAGER]
        );
    }

    public function test_split_calculation_with_mixed_house_and_out_of_pocket_expenses(): void
    {
        $month = Carbon::create(2026, 9, 1);

        // Real income: 8000
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 8000,
            'month' => $month,
        ]);

        // Expense paid from house funds: 1000
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'amount' => 1000,
            'paid_by' => null,
            'month' => $month,
        ]);

        // Landlord pays 500 out of pocket.
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 500,
            'paid_by' => Transaction::PARTNER_LANDLORD,
            'month' => $month,
        ]);

        $figures = $this->splitEngine->calculateForMonth($month);

        $this->assertEquals(8000.0, $figures['real_income']);
        $this->assertEquals(1500.0, $figures['real_expenses']); // 1000 + 500
        $this->assertEquals(6500.0, $figures['net_balance']); // 8000 - 1500

        // Only landlord has reimbursement for their out-of-pocket expense.
        $this->assertEquals(500.0, $figures['reimbursements'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(0.0, $figures['reimbursements'][Transaction::PARTNER_MANAGER]);

        // 55/45 split of the full net balance.
        $this->assertEquals(3575.0, $figures['split_share'][Transaction::PARTNER_LANDLORD]); // 6500 * 0.55
        $this->assertEquals(2925.0, $figures['split_share'][Transaction::PARTNER_MANAGER]); // 6500 * 0.45

        // Total = reimbursement + split share.
        $this->assertEquals(4075.0, $figures['total_share'][Transaction::PARTNER_LANDLORD]); // 500 + 3575
        $this->assertEquals(2925.0, $figures['total_share'][Transaction::PARTNER_MANAGER]);

        // Total shares = net balance + out-of-pocket expenses (since house already paid 1000).
        // = 6500 + 500 = 7000 = real income - house-paid expenses
        $this->assertEquals(
            $figures['real_income'] - 1000, // minus house-paid expenses
            $figures['total_share'][Transaction::PARTNER_LANDLORD] + $figures['total_share'][Transaction::PARTNER_MANAGER]
        );
    }

    public function test_remaining_to_distribute_is_correct_after_partial_distribution(): void
    {
        $month = Carbon::create(2026, 9, 1);

        // Income: 10000, no expenses.
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 10000,
            'month' => $month,
        ]);

        // Net balance = 10000, landlord share = 5500, manager share = 4500.
        // Log a partial distribution to the manager.
        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_DISTRIBUTION,
            'partner' => Transaction::PARTNER_MANAGER,
            'amount' => 2000,
            'month' => $month,
        ]);

        $figures = $this->splitEngine->calculateForMonth($month);

        $this->assertEquals(10000.0, $figures['net_balance']);
        $this->assertEquals(5500.0, $figures['total_share'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(4500.0, $figures['total_share'][Transaction::PARTNER_MANAGER]);

        $this->assertEquals(0.0, $figures['distributed'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(2000.0, $figures['distributed'][Transaction::PARTNER_MANAGER]);

        $this->assertEquals(5500.0, $figures['remaining_to_distribute'][Transaction::PARTNER_LANDLORD]);
        $this->assertEquals(2500.0, $figures['remaining_to_distribute'][Transaction::PARTNER_MANAGER]); // 4500 - 2000
    }
}
