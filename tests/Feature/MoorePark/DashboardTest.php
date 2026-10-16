<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Transaction;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class DashboardTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_guest_cannot_view_moore_park_dashboard(): void
    {
        $this->get(route('admin.moore-park.dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_moore_park_dashboard(): void
    {
        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard'))
            ->assertOk()
            ->assertSee('Moore Park')
            ->assertSee('Net Balance')
            ->assertSee('Whitney')
            ->assertSee('Jonas')
            ->assertSee('+ Expense')
            ->assertSee('+ Refund')
            ->assertSee('+ Partner Draw')
            ->assertSee('Log a Partner Distribution')
            ->assertSee('All types');
    }

    public function test_admin_can_log_a_partner_distribution(): void
    {
        $response = $this->actingAsAdmin()->post(route('admin.moore-park.dashboard.distributions.store'), [
            'month' => now()->startOfMonth()->format('Y-m-d'),
            'amount' => 1000,
            'received_on' => '2026-08-20',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('flash_success');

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

        $manager = Transaction::query()
            ->where('type', Transaction::TYPE_DISTRIBUTION)
            ->where('partner', Transaction::PARTNER_MANAGER)
            ->first();

        $this->assertSame('2026-08-20', $manager->paid_at->toDateString());
    }

    public function test_partner_draw_date_received_is_required_and_starts_empty(): void
    {
        $html = $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/id="draw_received_on"[^>]*required/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="draw_received_on"[^>]*value="\d{4}-\d{2}-\d{2}"/', $html);

        $this->actingAsAdmin()
            ->post(route('admin.moore-park.dashboard.distributions.store'), [
                'month' => now()->startOfMonth()->format('Y-m-d'),
                'amount' => 1000,
            ])
            ->assertSessionHasErrors('received_on');

        $this->assertDatabaseMissing('MoorePark_Transactions', [
            'type' => Transaction::TYPE_DISTRIBUTION,
        ]);
    }

    public function test_partner_draw_can_be_backdated_and_shows_the_received_date(): void
    {
        $this->actingAsAdmin()->post(route('admin.moore-park.dashboard.distributions.store'), [
            'month' => '2026-07-01',
            'amount' => 450,
            'received_on' => '2026-10-13',
            'notes' => 'Whitney e-transfer',
        ])->assertRedirect();

        $draws = Transaction::query()
            ->where('type', Transaction::TYPE_DISTRIBUTION)
            ->whereDate('month', '2026-07-01')
            ->get();

        $this->assertCount(2, $draws);
        foreach ($draws as $draw) {
            $this->assertSame('2026-10-13', $draw->paid_at->toDateString());
        }

        $dashboard = $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', ['month' => '2026-07-01']))
            ->assertOk()
            ->assertSee('Date received')
            ->assertSee('Whitney e-transfer');

        $this->assertSame(2, substr_count($dashboard->getContent(), 'Received Oct 13, 2026'));
    }

    public function test_distribution_requires_a_positive_amount(): void
    {
        $this->actingAsAdmin()
            ->post(route('admin.moore-park.dashboard.distributions.store'), [
                'month' => now()->startOfMonth()->format('Y-m-d'),
                'amount' => 0,
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_dashboard_creates_missing_daily_rent_for_an_ended_stay(): void
    {
        $assignment = Assignment::factory()->create([
            'rent_pricing_mode' => Assignment::PRICING_DAILY,
            'daily_rent' => 30,
            'start_date' => '2026-08-21',
            'end_date' => '2026-09-03',
            'is_long_term' => false,
            'status' => Assignment::STATUS_ENDED,
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.moore-park.dashboard', ['month' => '2026-08-01']))
            ->assertOk()
            ->assertSee($assignment->guest->name)
            ->assertSee('330.00');

        $this->assertDatabaseHas('MoorePark_Transactions', [
            'assignment_id' => $assignment->id,
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => 330,
        ]);
    }
}
