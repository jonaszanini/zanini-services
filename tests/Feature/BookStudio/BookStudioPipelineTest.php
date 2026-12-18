<?php

namespace Tests\Feature\BookStudio;

use App\Models\BookStudio\BsArcReviewer;
use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsOutreachPartner;
use App\Models\BookStudio\BsPipeline;
use App\Models\BookStudio\BsPipelineChecklistItem;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class BookStudioPipelineTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_unauthenticated_requests_redirect_to_login(): void
    {
        $pipeline = BsPipeline::query()->firstOrFail();
        $item = $pipeline->checklistItems()->firstOrFail();

        $this->get(route('admin.book-studio.pipeline.index'))->assertRedirect(route('login'));
        $this->get(route('admin.book-studio.pipeline.show', $pipeline->slug))->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.pipeline.store'), [])->assertRedirect(route('login'));
        $this->put(route('admin.book-studio.pipeline.update-settings', $pipeline->slug), [])->assertRedirect(route('login'));
        $this->put(route('admin.book-studio.pipeline.books.sync', $pipeline->slug), [])->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.pipeline.books.attach', $pipeline->slug), [])->assertRedirect(route('login'));
        $this->delete(route('admin.book-studio.pipeline.books.detach', ['pipeline' => $pipeline->slug, 'book' => 'L01']))->assertRedirect(route('login'));
        $this->put(route('admin.book-studio.pipeline.books.update-isbn', ['pipeline' => $pipeline->slug, 'book' => 'L01']), [])->assertRedirect(route('login'));
        $this->put(route('admin.book-studio.pipeline.checklist.update', ['pipeline' => $pipeline->slug, 'item' => $item->id]), [])->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.pipeline.arc.store', $pipeline->slug), [])->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.pipeline.partners.store', $pipeline->slug), [])->assertRedirect(route('login'));
    }

    public function test_pipeline_renders_all_7_stages_alerts_pricing_and_passes_csp_check(): void
    {
        $this->actingAsAdmin()
            ->get(route('admin.book-studio.pipeline.index'))
            ->assertRedirect(route('admin.book-studio.pipeline.show', 'lote-1-heart-peace'));

        $response = $this->actingAsAdmin()
            ->get(route('admin.book-studio.pipeline.show', 'lote-1-heart-peace'));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('Esteira de Produ', $html);
        for ($stage = 1; $stage <= 7; $stage++) {
            $this->assertStringContainsString('data-bs-stage-tab="' . $stage . '"', $html);
            $this->assertStringContainsString('data-bs-stage-panel="' . $stage . '"', $html);
        }

        // Key guide rules & CAD$ pricing defaults present
        $this->assertStringContainsString('Library and Archives Canada (LAC)', $html);
        $this->assertStringContainsString('Global Distribution', $html);
        $this->assertStringContainsString('19.90', $html);
        $this->assertStringContainsString('47.90', $html);
        $this->assertStringContainsString('89.90', $html);
        $this->assertStringContainsString('Regras Antifraude da Amazon', $html);
        $this->assertStringContainsString('Does your child fear the dark at bedtime?', $html);
        $this->assertStringContainsString('REGRA DE OURO', $html);
        $this->assertStringContainsString('Google Search Ads', $html);

        // Strict CSP check: only the theme bootstrap inline <script> may exist
        preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $html, $matches, PREG_SET_ORDER);
        $expectedThemeScript = config('csp.theme_bootstrap_script');
        foreach ($matches as $match) {
            if (preg_match('/\bsrc\s*=/i', $match[0])) {
                continue;
            }
            $this->assertSame($expectedThemeScript, $match[1], 'Unexpected inline <script> found in Pipeline HTML.');
        }
    }

    public function test_can_create_individual_and_bundle_pipelines_with_full_checklists(): void
    {
        $l04 = BsBook::query()->where('code', 'L04')->firstOrFail();

        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pipeline.store'), [
                'name' => 'Livro L04 Individual',
                'scope_type' => 'book',
                'book_id' => $l04->id,
                'launch_target_date' => '2027-03-15',
            ])
            ->assertRedirect();

        $createdSingle = BsPipeline::query()->where('name', 'Livro L04 Individual')->firstOrFail();
        $this->assertSame('book', $createdSingle->scope_type);
        $this->assertSame(['L04'], $createdSingle->book_codes_json);
        $this->assertSame(41, $createdSingle->checklistItems()->count());

        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pipeline.store'), [
                'name' => 'Lote 2 — Bondade',
                'scope_type' => 'bundle',
                'book_codes' => ['L06', 'L07', 'L08'],
            ])
            ->assertRedirect();

        $createdBundle = BsPipeline::query()->where('name', 'Lote 2 — Bondade')->firstOrFail();
        $this->assertSame('bundle', $createdBundle->scope_type);
        $this->assertSame(['L06', 'L07', 'L08'], $createdBundle->book_codes_json);
        $this->assertSame(41, $createdBundle->checklistItems()->count());
    }

    public function test_checklist_item_persists_completion_timestamp_notes_and_progress(): void
    {
        $pipeline = BsPipeline::query()->firstOrFail();
        /** @var BsPipelineChecklistItem $item */
        $item = $pipeline->checklistItems()->where('stage_number', 1)->firstOrFail();

        $jsonResponse = $this->actingAsAdmin()->putJson(
            route('admin.book-studio.pipeline.checklist.update', ['pipeline' => $pipeline->slug, 'item' => $item->id]),
            [
                'is_completed' => true,
                'notes' => 'Revisado em inglês e formatado 8.5x8.5.',
            ]
        );

        $jsonResponse->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('item.is_completed', true)
            ->assertJsonPath('item.notes', 'Revisado em inglês e formatado 8.5x8.5.')
            ->assertJsonPath('summary.completed_items', 1);

        $item->refresh();
        $this->assertTrue($item->is_completed);
        $this->assertNotNull($item->completed_at);
        $this->assertSame('Revisado em inglês e formatado 8.5x8.5.', $item->notes);

        // Unchecking clears completed_at while keeping notes
        $this->actingAsAdmin()
            ->put(route('admin.book-studio.pipeline.checklist.update', ['pipeline' => $pipeline->slug, 'item' => $item->id]), [
                'is_completed' => '0',
                'notes' => 'Nota atualizada via form.',
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 1]));

        $item->refresh();
        $this->assertFalse($item->is_completed);
        $this->assertNull($item->completed_at);
        $this->assertSame('Nota atualizada via form.', $item->notes);
    }

    public function test_book_isbns_and_pipeline_settings_persist_correctly(): void
    {
        $pipeline = BsPipeline::query()->firstOrFail();

        $this->actingAsAdmin()
            ->put(route('admin.book-studio.pipeline.books.update-isbn', ['pipeline' => $pipeline->slug, 'book' => 'L01']), [
                'isbn_paperback' => '978-1-999999-01-1',
                'isbn_hardcover' => '978-1-999999-01-2',
                'isbn_ebook' => '978-1-999999-01-3',
                'kdp_asin' => 'B0TEST1234',
                'lulu_sku_paperback' => 'LULU-PB-L01',
                'lulu_sku_hardcover' => 'LULU-HC-L01',
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 2]));

        $l01 = BsBook::query()->where('code', 'L01')->firstOrFail();
        $this->assertSame('978-1-999999-01-1', $l01->isbn_paperback);
        $this->assertSame('978-1-999999-01-2', $l01->isbn_hardcover);
        $this->assertSame('978-1-999999-01-3', $l01->isbn_ebook);
        $this->assertSame('B0TEST1234', $l01->kdp_asin);

        $this->actingAsAdmin()
            ->put(route('admin.book-studio.pipeline.update-settings', $pipeline->slug), [
                'redirect_stage' => 4,
                'annual_cad_revenue' => '31250.00',
                'launch_target_date' => '2027-04-10',
                'pricing' => [
                    'stripe_pct' => '2.90',
                    'stripe_fixed' => '0.30',
                    'tiers' => [
                        'standard_color' => [
                            'print_cost' => '5.90',
                            'prices' => ['1' => '21.90', '2' => '38.90', '3' => '49.90'],
                        ],
                    ],
                ],
                'ads' => [
                    'amazon_daily_cad' => '22.50',
                    'meta_daily_cad' => '30.00',
                    'meta_pixel_id' => '987654321',
                ],
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 4]));

        $pipeline->refresh();
        $this->assertSame('31250.00', $pipeline->annual_cad_revenue);
        $this->assertSame('2027-04-10', $pipeline->launch_target_date?->format('Y-m-d'));
        $this->assertSame(49.9, (float) $pipeline->pricing_config_json['tiers']['standard_color']['prices']['3']);
        $this->assertSame('987654321', $pipeline->ads_config_json['meta_pixel_id']);

        // Stage 2 GST/HST warning triggers above CAD$ 30,000
        $this->actingAsAdmin()
            ->get(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 2]))
            ->assertOk()
            ->assertSee('Atenção Obrigatória');
    }

    public function test_arc_reviewers_and_outreach_partners_crud_persist_and_update_summary(): void
    {
        $pipeline = BsPipeline::query()->firstOrFail();

        // Add ARC reviewer
        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pipeline.arc.store', $pipeline->slug), [
                'name' => 'Rachel Thompson',
                'email' => 'rachel@example.ca',
                'location' => 'Ottawa, ON',
                'pdf_sent' => '1',
                'reviewed_on_amazon' => '0',
                'verified_purchase' => '0',
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 5]));

        $reviewer = BsArcReviewer::query()->where('pipeline_id', $pipeline->id)->where('name', 'Rachel Thompson')->firstOrFail();
        $this->assertTrue($reviewer->pdf_sent);
        $this->assertFalse($reviewer->verified_purchase);

        // Update ARC reviewer
        $this->actingAsAdmin()
            ->put(route('admin.book-studio.pipeline.arc.update', ['pipeline' => $pipeline->slug, 'reviewer' => $reviewer->id]), [
                'name' => 'Rachel Thompson',
                'email' => 'rachel@example.ca',
                'location' => 'Ottawa, ON',
                'pdf_sent' => '1',
                'reviewed_on_amazon' => '1',
                'verified_purchase' => '1',
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 5]));

        $reviewer->refresh();
        $this->assertTrue($reviewer->reviewed_on_amazon);
        $this->assertTrue($reviewer->verified_purchase);

        // Add Outreach Partner (Microinfluencer)
        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pipeline.partners.store', $pipeline->slug), [
                'partner_type' => 'influencer',
                'name' => '@faithfilledhome',
                'channel_or_city' => 'Instagram / London, ON',
                'audience_size' => '18k',
                'contact_status' => 'agreed',
                'kit_sent' => '1',
                'posted_or_closed' => '0',
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 6]));

        $partner = BsOutreachPartner::query()->where('pipeline_id', $pipeline->id)->where('name', '@faithfilledhome')->firstOrFail();
        $this->assertTrue($partner->kit_sent);

        // Update Partner
        $this->actingAsAdmin()
            ->put(route('admin.book-studio.pipeline.partners.update', ['pipeline' => $pipeline->slug, 'partner' => $partner->id]), [
                'partner_type' => 'church',
                'name' => 'Grace Kids Ministry',
                'channel_or_city' => 'Toronto, ON',
                'audience_size' => '90 kids',
                'contact_status' => 'agreed',
                'kit_sent' => '1',
                'posted_or_closed' => '1',
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 6]));

        $partner->refresh();
        $this->assertSame('church', $partner->partner_type);
        $this->assertTrue($partner->posted_or_closed);

        // Delete both
        $this->actingAsAdmin()
            ->delete(route('admin.book-studio.pipeline.arc.destroy', ['pipeline' => $pipeline->slug, 'reviewer' => $reviewer->id]))
            ->assertRedirect();
        $this->actingAsAdmin()
            ->delete(route('admin.book-studio.pipeline.partners.destroy', ['pipeline' => $pipeline->slug, 'partner' => $partner->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('bs_arc_reviewers', ['id' => $reviewer->id]);
        $this->assertDatabaseMissing('bs_outreach_partners', ['id' => $partner->id]);
    }

    public function test_can_attach_detach_and_sync_books_in_pipeline_without_deleting_catalog_books(): void
    {
        $pipeline = BsPipeline::query()->firstOrFail();

        // 1. Attach L04
        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pipeline.books.attach', $pipeline->slug), [
                'book_code' => 'L04',
                'redirect_stage' => 1,
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 1]));

        $pipeline->refresh();
        $this->assertSame(['L01', 'L02', 'L03', 'L04'], $pipeline->book_codes_json);

        // Attaching L04 again is idempotent
        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pipeline.books.attach', $pipeline->slug), [
                'book_code' => 'L04',
                'redirect_stage' => 1,
            ])
            ->assertRedirect();

        $pipeline->refresh();
        $this->assertSame(['L01', 'L02', 'L03', 'L04'], $pipeline->book_codes_json);

        // Renders L04 in Stage 1 and Stage 2
        $this->actingAsAdmin()
            ->get(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 1]))
            ->assertOk()
            ->assertSee('Abrir Estúdio (L04)');

        $this->actingAsAdmin()
            ->get(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 2]))
            ->assertOk()
            ->assertSee('Salvar ISBNs de L04');

        // 2. Detach L02
        $this->actingAsAdmin()
            ->delete(route('admin.book-studio.pipeline.books.detach', ['pipeline' => $pipeline->slug, 'book' => 'L02']), [
                'redirect_stage' => 1,
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 1]));

        $pipeline->refresh();
        $this->assertSame(['L01', 'L03', 'L04'], $pipeline->book_codes_json);
        $this->assertDatabaseHas('bs_books', ['code' => 'L02']);

        // 3. Sync books via modal checklist
        $l05 = BsBook::query()->where('code', 'L05')->firstOrFail();
        $this->actingAsAdmin()
            ->put(route('admin.book-studio.pipeline.books.sync', $pipeline->slug), [
                'book_codes' => ['L05', 'C01'],
                'redirect_stage' => 2,
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 2]));

        $pipeline->refresh();
        $this->assertSame(['L05', 'C01'], $pipeline->book_codes_json);
        $this->assertSame($l05->id, $pipeline->book_id);

        // 4. Sync empty list clears both book_codes_json and book_id and shows empty states without fallback
        $this->actingAsAdmin()
            ->put(route('admin.book-studio.pipeline.books.sync', $pipeline->slug), [
                'redirect_stage' => 1,
            ])
            ->assertRedirect(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 1]));

        $pipeline->refresh();
        $this->assertSame([], $pipeline->book_codes_json);
        $this->assertNull($pipeline->book_id);

        $this->actingAsAdmin()
            ->get(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 1]))
            ->assertOk()
            ->assertSee('Nenhum livro associado a esta esteira ainda.');

        $this->actingAsAdmin()
            ->get(route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 2]))
            ->assertOk()
            ->assertSee('Nenhum livro vinculado a esta esteira.');

        $this->assertDatabaseHas('bs_books', ['code' => 'L01']);
    }
}
