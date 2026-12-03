<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\AuditLog;
use App\Models\MoorePark\Transaction;
use App\Models\MoorePark\Utility;
use App\Services\MoorePark\MonthlyInitializationService;
use App\Services\MoorePark\SplitEngineService;
use Carbon\Carbon;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class AddMissingUtilityLineTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        Utility::query()->delete();
    }

    public function test_adding_a_missing_utility_line_works_and_logs_audit(): void
    {
        $month = Carbon::create(2026, 11, 1);

        $hydro = Utility::factory()->create([
            'name' => 'Hydro',
            'amount' => 140,
            'is_active' => true,
        ]);
        $enbridge = Utility::factory()->create([
            'name' => 'Enbridge',
            'amount' => 95,
            'is_active' => true,
        ]);

        app(MonthlyInitializationService::class)->runForMonth($month);

        Transaction::query()
            ->where('type', Transaction::TYPE_UTILITY_EXPENSE)
            ->where('utility_id', $enbridge->id)
            ->delete();

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.transactions.missing-utility-lines.store'), [
            'month' => $month->format('Y-m-d'),
            'utility_id' => $enbridge->id,
        ]);

        $response->assertRedirect(route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')]));
        $response->assertSessionHas('flash_success');

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'utility_id' => $enbridge->id,
            'amount' => 95,
            'expected_amount' => 95,
            'status' => Transaction::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('MoorePark_AuditLogs', [
            'action' => AuditLog::ACTION_UTILITY_LINE_ADDED,
        ]);

        $this->assertSame(2, Transaction::query()->where('type', Transaction::TYPE_UTILITY_EXPENSE)->count());
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'utility_id' => $hydro->id,
        ]);
    }

    public function test_duplicate_utility_line_is_rejected(): void
    {
        $month = Carbon::create(2026, 11, 1);

        $utility = Utility::factory()->create([
            'name' => 'Hydro',
            'amount' => 140,
            'is_active' => true,
        ]);

        app(MonthlyInitializationService::class)->runForMonth($month);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.transactions.missing-utility-lines.store'), [
            'month' => $month->format('Y-m-d'),
            'utility_id' => $utility->id,
        ]);

        $response->assertRedirect(route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')]));
        $response->assertSessionHasErrors('utility_id');
        $this->assertDatabaseCount('MoorePark_Transactions', 1);
    }

    public function test_only_missing_utilities_are_accepted_server_side(): void
    {
        $month = Carbon::create(2026, 11, 1);

        $onLedger = Utility::factory()->create(['name' => 'Hydro', 'amount' => 100, 'is_active' => true]);
        $missing = Utility::factory()->create(['name' => 'Bell', 'amount' => 60, 'is_active' => true]);

        app(MonthlyInitializationService::class)->runForMonth($month);

        Transaction::query()
            ->where('utility_id', $missing->id)
            ->delete();

        $service = app(MonthlyInitializationService::class);
        $missingIds = $service->missingUtilitiesForMonth($month)->pluck('id')->all();

        $this->assertSame([$missing->id], $missingIds);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.transactions.missing-utility-lines.store'), [
            'month' => $month->format('Y-m-d'),
            'utility_id' => $onLedger->id,
        ]);

        $response->assertSessionHasErrors('utility_id');
    }

    public function test_dashboard_only_lists_missing_utilities_in_add_form(): void
    {
        $month = Carbon::create(2026, 11, 1);

        Utility::factory()->create(['name' => 'Hydro', 'amount' => 100, 'is_active' => true]);
        $missing = Utility::factory()->create(['name' => 'Bell', 'amount' => 60, 'is_active' => true]);

        app(MonthlyInitializationService::class)->runForMonth($month);

        Transaction::query()
            ->where('utility_id', $missing->id)
            ->delete();

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.dashboard', [
            'month' => $month->format('Y-m-d'),
        ]));

        $response->assertOk();
        $response->assertSee('Add bill line');

        $body = $response->getContent();
        $hydroId = Utility::where('name', 'Hydro')->value('id');

        preg_match('/<select id="missing_utility_id"[^>]*>.*?<\/select>/s', $body, $matches);
        $this->assertNotEmpty($matches[0], 'Missing utility select was not rendered.');
        $selectMarkup = $matches[0];

        $this->assertStringContainsString('value="'.$missing->id.'"', $selectMarkup);
        $this->assertStringNotContainsString('value="'.$hydroId.'"', $selectMarkup);
    }

    public function test_dashboard_estimated_expenses_counts_workaround_rent_once(): void
    {
        $month = Carbon::create(2026, 11, 1);

        $rentUtility = Utility::factory()->create([
            'name' => 'Rent',
            'amount' => 400,
            'is_active' => true,
        ]);

        Utility::factory()->create([
            'name' => 'Hydro',
            'amount' => 120,
            'is_active' => true,
        ]);

        app(MonthlyInitializationService::class)->runForMonth($month);

        $workaroundAmount = 275.0;

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'category' => Transaction::CATEGORY_UTILITIES,
            'description' => 'Rent',
            'amount' => $workaroundAmount,
            'month' => $month,
            'paid_by' => Transaction::PARTNER_MANAGER,
        ]);

        $this->assertDatabaseMissing('MoorePark_Transactions', [
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'utility_id' => $rentUtility->id,
            'status' => Transaction::STATUS_PAID,
        ]);

        $ledgerExpenseSum = (float) Transaction::query()
            ->whereDate('month', $month->toDateString())
            ->whereIn('type', Transaction::EXPENSE_TYPES)
            ->sum('amount');

        $this->assertSame(
            $workaroundAmount + 400.0 + 120.0,
            $ledgerExpenseSum,
            'Main sums every EXPENSE_TYPES line; the pending Rent bill and the workaround expense both land in estimated expenses.'
        );

        $figures = app(SplitEngineService::class)->calculateForMonth($month);

        $this->assertSame($workaroundAmount + 120.0, $figures['estimated_expenses']);

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.dashboard', [
            'month' => $month->format('Y-m-d'),
        ]));

        $response->assertOk();
        $response->assertSee(number_format($figures['estimated_expenses'], 2), false);
        $response->assertDontSee(number_format($ledgerExpenseSum, 2), false);
    }

    public function test_estimate_unchanged_when_only_pending_utility_line_exists(): void
    {
        $month = Carbon::create(2026, 11, 1);

        $utility = Utility::factory()->create([
            'name' => 'Grid Power',
            'amount' => 250,
            'is_active' => true,
        ]);

        Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'utility_id' => $utility->id,
            'amount' => 250,
            'expected_amount' => 250,
            'status' => Transaction::STATUS_PENDING,
            'month' => $month,
            'due_date' => $month,
        ]);

        $figures = app(SplitEngineService::class)->calculateForMonth($month);

        $this->assertSame(250.0, $figures['estimated_expenses']);
    }

    public function test_dedup_excludes_pending_utility_bill_when_matching_expense_exists(): void
    {
        $month = Carbon::create(2026, 11, 1);

        $utility = Utility::factory()->create([
            'name' => 'Rent',
            'amount' => 400,
            'is_active' => true,
        ]);

        Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'utility_id' => $utility->id,
            'amount' => 400,
            'expected_amount' => 400,
            'status' => Transaction::STATUS_PENDING,
            'month' => $month,
            'due_date' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'category' => Transaction::CATEGORY_UTILITIES,
            'description' => 'Rent',
            'amount' => 275,
            'month' => $month,
            'paid_by' => Transaction::PARTNER_MANAGER,
        ]);

        $figures = app(SplitEngineService::class)->calculateForMonth($month);

        $this->assertSame(275.0, $figures['estimated_expenses']);
        $this->assertSame(275.0, $figures['real_expenses']);
    }

    public function test_missing_utilities_form_hides_bills_covered_by_supply_expense(): void
    {
        $month = Carbon::create(2026, 10, 1);

        $rentUtility = Utility::factory()->create([
            'name' => 'Rent',
            'amount' => 400,
            'is_active' => true,
        ]);

        Utility::factory()->create([
            'name' => 'Enbridge',
            'is_variable_amount' => true,
            'amount' => 0,
            'is_active' => true,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'category' => Transaction::CATEGORY_UTILITIES,
            'description' => 'Rent',
            'amount' => 275,
            'month' => $month,
            'paid_by' => Transaction::PARTNER_MANAGER,
        ]);

        $missing = app(MonthlyInitializationService::class)->missingUtilitiesForMonth($month);

        $this->assertSame(['Enbridge'], $missing->pluck('name')->all());

        $response = $this->actingAsAdmin()->get(route('admin.moore-park.dashboard', [
            'month' => $month->format('Y-m-d'),
        ]));

        $response->assertOk();

        $body = (string) $response->getContent();
        preg_match('/<select id="missing_utility_id"[^>]*>.*?<\/select>/s', $body, $matches);
        $this->assertNotEmpty($matches[0], 'Missing utility select was not rendered.');
        $selectMarkup = $matches[0];

        $this->assertStringNotContainsString('value="'.$rentUtility->id.'"', $selectMarkup);
        $this->assertStringContainsString('Enbridge', $selectMarkup);
    }

    public function test_adding_covered_utility_line_is_rejected_with_friendly_message(): void
    {
        $month = Carbon::create(2026, 10, 1);

        $rentUtility = Utility::factory()->create([
            'name' => 'Rent',
            'amount' => 400,
            'is_active' => true,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'category' => Transaction::CATEGORY_UTILITIES,
            'description' => 'Rent',
            'amount' => 275,
            'month' => $month,
            'paid_by' => Transaction::PARTNER_MANAGER,
        ]);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.transactions.missing-utility-lines.store'), [
            'month' => $month->format('Y-m-d'),
            'utility_id' => $rentUtility->id,
        ]);

        $response->assertRedirect(route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')]));
        $response->assertSessionHasErrors('utility_id');
        $response->assertSessionHasErrors([
            'utility_id' => 'Rent is already covered by an expense this month.',
        ]);

        $this->assertDatabaseMissing('MoorePark_Transactions', [
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'utility_id' => $rentUtility->id,
        ]);
    }

    public function test_real_expenses_and_split_unchanged_by_estimate_dedup_logic(): void
    {
        $month = Carbon::create(2026, 11, 1);

        $utility = Utility::factory()->create([
            'name' => 'Rent',
            'amount' => 400,
            'is_active' => true,
        ]);

        Transaction::factory()->create([
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'utility_id' => $utility->id,
            'amount' => 400,
            'expected_amount' => 400,
            'status' => Transaction::STATUS_PENDING,
            'month' => $month,
            'due_date' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'category' => Transaction::CATEGORY_UTILITIES,
            'description' => 'Rent',
            'amount' => 180,
            'paid_by' => Transaction::PARTNER_MANAGER,
            'month' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 1000,
            'month' => $month,
        ]);

        $figures = app(SplitEngineService::class)->calculateForMonth($month);

        $this->assertSame(180.0, $figures['estimated_expenses']);
        $this->assertSame(180.0, $figures['real_expenses']);
        $this->assertSame(820.0, $figures['net_balance']);
        $this->assertSame(180.0, $figures['reimbursements'][Transaction::PARTNER_MANAGER]);
        $this->assertSame(451.0, $figures['split_share'][Transaction::PARTNER_LANDLORD]);
        $this->assertSame(369.0, $figures['split_share'][Transaction::PARTNER_MANAGER]);
    }
}