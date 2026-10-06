<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Transaction;
use App\Models\MoorePark\Utility;
use App\Services\MoorePark\MonthlyInitializationService;
use Carbon\Carbon;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class SyncUtilitiesTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_sync_utilities_adds_missing_utilities_to_initialized_month(): void
    {
        $month = Carbon::create(2026, 10, 1);

        $existingUtility = Utility::factory()->create([
            'name' => 'Hydro',
            'amount' => 150,
            'is_active' => true,
        ]);

        app(MonthlyInitializationService::class)->runForMonth($month);

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'utility_id' => $existingUtility->id,
            'month' => $month->toDateString(),
        ]);

        $newUtility = Utility::factory()->create([
            'name' => 'Bell',
            'amount' => 80,
            'is_active' => true,
        ]);

        $service = app(MonthlyInitializationService::class);
        $this->assertTrue($service->hasMissingUtilitiesForMonth($month));

        $created = $service->syncMissingUtilitiesForMonth($month);

        $this->assertSame(1, $created);
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'utility_id' => $newUtility->id,
            'month' => $month->toDateString(),
        ]);

        $this->assertFalse($service->hasMissingUtilitiesForMonth($month));
    }

    public function test_sync_utilities_is_idempotent(): void
    {
        $month = Carbon::create(2026, 10, 1);

        Utility::factory()->create([
            'name' => 'Hydro',
            'amount' => 150,
            'is_active' => true,
        ]);

        $service = app(MonthlyInitializationService::class);

        $service->runForMonth($month);
        $this->assertDatabaseCount('MoorePark_Transactions', 1);

        $created = $service->syncMissingUtilitiesForMonth($month);

        $this->assertSame(0, $created);
        $this->assertDatabaseCount('MoorePark_Transactions', 1);
    }

    public function test_sync_utilities_does_not_add_inactive_utilities(): void
    {
        $month = Carbon::create(2026, 10, 1);

        Utility::factory()->create([
            'name' => 'Old Service',
            'amount' => 50,
            'is_active' => false,
        ]);

        $service = app(MonthlyInitializationService::class);
        $created = $service->syncMissingUtilitiesForMonth($month);

        $this->assertSame(0, $created);
        $this->assertDatabaseCount('MoorePark_Transactions', 0);
    }

    public function test_sync_utilities_route_works(): void
    {
        Utility::factory()->create([
            'name' => 'Bell',
            'amount' => 80,
            'is_active' => true,
        ]);

        $month = Carbon::create(2026, 10, 1);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.transactions.sync-utilities'), [
            'month' => $month->format('Y-m-d'),
        ]);

        $response->assertRedirect(route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')]));
        $response->assertSessionHas('flash_success');
        $this->assertDatabaseHas('MoorePark_Transactions', [
            'type' => Transaction::TYPE_UTILITY_EXPENSE,
            'month' => $month->toDateString(),
        ]);
    }
}
