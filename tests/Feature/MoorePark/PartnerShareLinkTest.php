<?php

namespace Tests\Feature\MoorePark;

use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\AuditLog;
use App\Models\MoorePark\EtransferEmail;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Room;
use App\Models\MoorePark\ShareLink;
use App\Models\MoorePark\Transaction;
use App\Services\MoorePark\ShareLinkService;
use App\Services\MoorePark\SplitEngineService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class PartnerShareLinkTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    protected function createActiveToken(string $token): ShareLink
    {
        return ShareLink::create([
            'token_hash' => ShareLinkService::hashToken($token),
            'label' => ShareLink::DEFAULT_LABEL,
        ]);
    }

    public function test_generate_link_stores_only_the_hash(): void
    {
        $response = $this->actingAsAdmin()->post(route('admin.moore-park.settings.share-link.generate'));

        $response->assertRedirect(route('admin.moore-park.settings.index'));
        $response->assertSessionHas('share_link_url');
        $url = $response->getSession()->get('share_link_url');
        $this->assertIsString($url);

        $plainToken = Str::after($url, '/share/');
        $this->assertSame(64, strlen($plainToken));

        $this->assertDatabaseMissing('MoorePark_ShareLinks', [
            'token_hash' => $plainToken,
        ]);

        $this->assertDatabaseHas('MoorePark_ShareLinks', [
            'token_hash' => ShareLinkService::hashToken($plainToken),
            'revoked_at' => null,
        ]);
    }

    public function test_valid_token_shows_expected_figures(): void
    {
        $month = Carbon::create(2026, 8, 1);
        $token = Str::random(64);
        $this->createActiveToken($token);

        $assignment = Assignment::factory()->create(['monthly_rent' => 900]);

        Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'assignment_id' => $assignment->id,
            'amount' => 900,
            'status' => Transaction::STATUS_PENDING,
            'month' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'assignment_id' => $assignment->id,
            'amount' => 1100,
            'month' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 200,
            'paid_by' => Transaction::PARTNER_MANAGER,
            'month' => $month,
        ]);

        $figures = app(SplitEngineService::class)->calculateForMonth($month);

        $response = $this->get(route('share.moore-park.show', ['token' => $token, 'month' => '2026-08-01']));

        $response->assertOk();
        $response->assertSee('August 2026', false);
        $response->assertSee(number_format($figures['real_income'], 2), false);
        $response->assertSee(number_format($figures['net_balance'], 2), false);
        $response->assertSee(number_format($figures['total_share'][Transaction::PARTNER_LANDLORD], 2), false);
    }

    public function test_revoked_and_unknown_tokens_return_404(): void
    {
        $token = Str::random(64);
        $link = $this->createActiveToken($token);
        $link->update(['revoked_at' => now()]);

        $this->get(route('share.moore-park.show', ['token' => $token]))->assertNotFound();
        $this->get(route('share.moore-park.show', ['token' => Str::random(64)]))->assertNotFound();
    }

    public function test_regenerate_invalidates_old_token(): void
    {
        $oldToken = Str::random(64);
        $this->createActiveToken($oldToken);

        $response = $this->actingAsAdmin()->post(route('admin.moore-park.settings.share-link.regenerate'));
        $response->assertSessionHas('share_link_url');
        $newUrl = $response->getSession()->get('share_link_url');
        $newToken = Str::after($newUrl, '/share/');

        $this->get(route('share.moore-park.show', ['token' => $oldToken]))->assertNotFound();
        $this->get(route('share.moore-park.show', ['token' => $newToken]))->assertOk();
    }

    public function test_share_page_sets_privacy_headers(): void
    {
        $token = Str::random(64);
        $this->createActiveToken($token);

        $response = $this->get(route('share.moore-park.show', ['token' => $token]));

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $response->assertHeader('Cache-Control', 'no-store, private');
        $response->assertSee('name="robots" content="noindex, nofollow"', false);
        $response->assertSee('lang="en-CA"', false);
        $response->assertSee('Net Balance', false);
        $response->assertSee('Print / Save PDF', false);
        $response->assertDontSee('Saldo líquido', false);
    }

    public function test_share_page_omits_sensitive_tenant_fields(): void
    {
        $month = Carbon::create(2026, 9, 1);
        $token = Str::random(64);
        $this->createActiveToken($token);

        $guest = Guest::factory()->create([
            'name' => 'Taylor Example',
            'email' => 'tenant-secret@example.test',
            'phone' => '5551234567',
            'notes' => 'Secret tenant notes',
        ]);

        $room = Room::factory()->create(['name' => 'Room Z']);

        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'room_id' => $room->id,
        ]);

        $etransfer = EtransferEmail::create([
            'label' => 'Pay mailbox',
            'email' => 'etransfer-secret@example.test',
            'is_active' => true,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'assignment_id' => $assignment->id,
            'amount' => 500,
            'month' => $month,
            'payment_method' => Transaction::METHOD_ETRANSFER,
            'etransfer_email_id' => $etransfer->id,
            'description' => 'CA-SECRET-REF-001 Someone Private',
            'notes' => 'Do not show this note',
        ]);

        $response = $this->get(route('share.moore-park.show', ['token' => $token, 'month' => '2026-09-01']));

        $response->assertOk();
        $response->assertSee('Room Z');
        $response->assertSee('Taylor');
        $response->assertDontSee('Example');
        $response->assertDontSee('tenant-secret@example.test');
        $response->assertDontSee('5551234567');
        $response->assertDontSee('etransfer-secret@example.test');
        $response->assertDontSee('CA-SECRET-REF-001');
        $response->assertDontSee('Someone Private');
        $response->assertDontSee('Pay mailbox');
        $response->assertDontSee('Do not show this note');
        $response->assertDontSee('Secret tenant notes');
    }

    public function test_month_picker_rejects_bad_input(): void
    {
        $token = Str::random(64);
        $this->createActiveToken($token);

        $this->get(route('share.moore-park.show', ['token' => $token, 'month' => 'not-a-date']))
            ->assertStatus(400);

        $this->get(route('share.moore-park.show', ['token' => $token, 'month' => '2026-13-40']))
            ->assertStatus(400);
    }

    public function test_share_page_is_throttled(): void
    {
        $token = Str::random(64);
        $this->createActiveToken($token);

        for ($i = 0; $i < 30; $i++) {
            $this->get(route('share.moore-park.show', ['token' => $token]))->assertOk();
        }

        $this->get(route('share.moore-park.show', ['token' => $token]))
            ->assertStatus(429);
    }

    public function test_access_is_written_to_activity_log(): void
    {
        $token = Str::random(64);
        $this->createActiveToken($token);

        $this->get(route('share.moore-park.show', ['token' => $token, 'month' => '2026-08-01']));

        $this->assertDatabaseHas('MoorePark_AuditLogs', [
            'action' => AuditLog::ACTION_SHARE_LINK_OPENED,
        ]);

        $link = ShareLink::query()->first();
        $this->assertSame(1, $link->open_count);
        $this->assertNotNull($link->last_opened_at);
    }

    public function test_admin_share_actions_require_auth(): void
    {
        $this->post(route('admin.moore-park.settings.share-link.generate'))
            ->assertRedirect(route('login'));

        $this->post(route('admin.moore-park.settings.share-link.regenerate'))
            ->assertRedirect(route('login'));

        $this->post(route('admin.moore-park.settings.share-link.revoke'))
            ->assertRedirect(route('login'));
    }

    public function test_settings_page_shows_generate_label(): void
    {
        $this->actingAsAdmin()
            ->get(route('admin.moore-park.settings.index'))
            ->assertOk()
            ->assertSee('Gerar link para Whitney');
    }

    public function test_rent_table_shows_first_name_under_room_not_surname(): void
    {
        $month = Carbon::create(2026, 10, 1);
        $token = Str::random(64);
        $this->createActiveToken($token);

        $guest = Guest::factory()->create([
            'name' => 'Morgan Foxworth',
            'email' => 'morgan-foxworth@example.test',
        ]);

        $room = Room::factory()->create(['name' => '1C']);

        $assignment = Assignment::factory()->create([
            'guest_id' => $guest->id,
            'room_id' => $room->id,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'assignment_id' => $assignment->id,
            'amount' => 800,
            'month' => $month,
        ]);

        $response = $this->get(route('share.moore-park.show', ['token' => $token, 'month' => '2026-10-01']));

        $response->assertOk();
        $response->assertSee('1C', false);
        $response->assertSee('Morgan', false);
        $response->assertDontSee('Foxworth', false);
        $response->assertDontSee('morgan-foxworth@example.test', false);
    }

    public function test_rent_table_received_amount_uses_paid_unpaid_colour_classes(): void
    {
        $month = Carbon::create(2026, 11, 1);
        $token = Str::random(64);
        $this->createActiveToken($token);

        $paidRoom = Room::factory()->create(['name' => 'Paid Room']);
        $paidAssignment = Assignment::factory()->create(['room_id' => $paidRoom->id]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'assignment_id' => $paidAssignment->id,
            'amount' => 600,
            'month' => $month,
        ]);

        $unpaidRoom = Room::factory()->create(['name' => 'Unpaid Room']);
        $unpaidAssignment = Assignment::factory()->create(['room_id' => $unpaidRoom->id]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'assignment_id' => $unpaidAssignment->id,
            'amount' => 200,
            'month' => $month,
        ]);

        Transaction::factory()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'assignment_id' => $unpaidAssignment->id,
            'amount' => 600,
            'status' => Transaction::STATUS_PENDING,
            'month' => $month,
        ]);

        $response = $this->get(route('share.moore-park.show', ['token' => $token, 'month' => '2026-11-01']));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertIsString($html);

        $this->assertMatchesRegularExpression(
            '/Paid Room.*?admin-stat__value--positive.*?\$600\.00/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/Unpaid Room.*?admin-stat__value--negative.*?\$200\.00/s',
            $html
        );
    }

    public function test_share_month_nav_buttons_have_accessible_labels(): void
    {
        $token = Str::random(64);
        $this->createActiveToken($token);

        $response = $this->get(route('share.moore-park.show', [
            'token' => $token,
            'month' => '2026-08-01',
        ]));

        $response->assertOk();
        $response->assertSee('aria-label="Previous month, July 2026"', false);
        $response->assertSee('aria-label="Next month, September 2026"', false);
    }

    public function test_share_page_uses_readable_cards_and_plain_partner_copy(): void
    {
        $month = Carbon::create(2026, 8, 1);
        $token = Str::random(64);
        $this->createActiveToken($token);

        $assignment = Assignment::factory()->create(['monthly_rent' => 900]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_RENT_INCOME,
            'assignment_id' => $assignment->id,
            'amount' => 900,
            'month' => $month,
        ]);

        Transaction::factory()->paid()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 125.50,
            'paid_by' => Transaction::PARTNER_LANDLORD,
            'month' => $month,
            'description' => 'Share layout test supply',
        ]);

        Transaction::factory()->create([
            'type' => Transaction::TYPE_SUPPLY_EXPENSE,
            'amount' => 40,
            'status' => Transaction::STATUS_PENDING,
            'month' => $month,
            'description' => 'Share layout test pending',
        ]);

        $figures = app(SplitEngineService::class)->calculateForMonth($month);

        $response = $this->get(route('share.moore-park.show', ['token' => $token, 'month' => '2026-08-01']));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertIsString($html);

        $response->assertDontSee('<table class="admin-table">', false);
        $response->assertDontSee('admin-table-scroll', false);
        $response->assertDontSee('Reimbursement (out-of-pocket)', false);
        $response->assertDontSee('Percentage split of net balance', false);
        $response->assertDontSee('Remaining to distribute', false);

        $response->assertSee('share-detail-card', false);
        $response->assertSee('Money in minus money out for August 2026', false);
        $response->assertSee('You get $'.number_format($figures['total_share'][Transaction::PARTNER_LANDLORD], 2), false);
        $response->assertSee('Jonas gets $'.number_format($figures['total_share'][Transaction::PARTNER_MANAGER], 2), false);
        $response->assertSee('Your '.$figures['split_percentages'][Transaction::PARTNER_LANDLORD].'% of the profit:', false);
        $response->assertSee('Still to be paid:', false);
        $response->assertSee('Not paid', false);
        $response->assertSee('$125.50', false);
        $response->assertSee('Paid back for bills you paid: $125.50', false);
    }

    public function test_share_month_nav_shows_adjacent_month_abbreviations(): void
    {
        $token = Str::random(64);
        $this->createActiveToken($token);

        $response = $this->get(route('share.moore-park.show', [
            'token' => $token,
            'month' => '2026-12-01',
        ]));

        $response->assertOk();
        $response->assertSee('December 2026', false);
        $response->assertSee('share-month-nav__abbrev">Nov', false);
        $response->assertSee('share-month-nav__abbrev">Jan', false);
        $response->assertSee('aria-label="Previous month, November 2026"', false);
        $response->assertSee('aria-label="Next month, January 2027"', false);
    }
}