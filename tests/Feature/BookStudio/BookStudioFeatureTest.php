<?php

namespace Tests\Feature\BookStudio;

use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsBookPage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\IntegrationTestCase;
use Tests\Support\ActsAsAdmin;

class BookStudioFeatureTest extends IntegrationTestCase
{
    use ActsAsAdmin;

    public function test_unauthenticated_requests_redirect_to_login(): void
    {
        $this->get(route('admin.book-studio.index'))->assertRedirect(route('login'));
        $this->get(route('admin.book-studio.show', 'L01'))->assertRedirect(route('login'));
        $this->get(route('admin.book-studio.pricing'))->assertRedirect(route('login'));
        $this->get(route('admin.book-studio.export-pdf', 'L01'))->assertRedirect(route('login'));
        $this->put(route('admin.book-studio.pages.update', ['book' => 'L01', 'pageNumber' => 8]), [])->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.pages.insert', 'L01'), ['position' => 1])->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.pages.move', ['book' => 'L01', 'pageNumber' => 1]), ['direction' => 'down'])->assertRedirect(route('login'));
        $this->delete(route('admin.book-studio.pages.destroy', ['book' => 'L01', 'pageNumber' => 1]))->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.import-json', 'L01'), [])->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.batch-upload', 'L01'), [])->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.upscale-all', 'L01'))->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.pages.upscale', ['book' => 'L01', 'pageNumber' => 8]))->assertRedirect(route('login'));
    }

    public function test_sidebar_displays_active_book_studio_link_and_no_app_2_placeholder(): void
    {
        $response = $this->actingAsAdmin()->get(route('admin.book-studio.index'));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringNotContainsString('App 2', $html);
        $this->assertMatchesRegularExpression(
            '/<a[^>]+href="' . preg_quote(route('admin.book-studio.index'), '/') . '"[^>]*class="admin-sidebar__link\s+is-active"[^>]*>.*?Book Studio/s',
            $html
        );
    }

    public function test_catalog_shows_all_12_books_filters_by_series_and_displays_progress_counts(): void
    {
        Storage::fake('public');

        // Upload 1 print-ready image to L01 page 1 so progress counts reflect 1/384 and 1/32
        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 1]),
            ['image' => $this->makeGdUploadedImage('01.png', 2625, 2625, 'png')]
        )->assertRedirect();

        $allResponse = $this->actingAsAdmin()->get(route('admin.book-studio.index'));
        $allResponse->assertOk();
        foreach (['L01', 'L02', 'L03', 'L04', 'L05', 'L06', 'L07', 'L08', 'L09', 'L10', 'C01', 'C02'] as $code) {
            $allResponse->assertSee($code);
        }
        $allResponse->assertSee('1 / 384');
        $allResponse->assertSee('1 / 32 pages uploaded');
        $allResponse->assertSee('1 Print Ready');

        $series1Response = $this->actingAsAdmin()->get(route('admin.book-studio.index', [
            'series' => BsBook::SERIES_HEART_PEACE,
        ]));
        $series1Response->assertOk();
        $series1Response->assertSee('L01')->assertSee('L05');
        $series1Response->assertDontSee('L06')->assertDontSee('C01');

        $coloringResponse = $this->actingAsAdmin()->get(route('admin.book-studio.index', [
            'series' => BsBook::SERIES_COLORING_BONUS,
        ]));
        $coloringResponse->assertOk();
        $coloringResponse->assertSee('C01')->assertSee('C02');
        $coloringResponse->assertDontSee('L01');
    }

    public function test_studio_renders_all_32_pages_modals_and_no_unexpected_inline_scripts(): void
    {
        $response = $this->actingAsAdmin()->get(route('admin.book-studio.show', 'L01'));

        $response->assertOk();
        $html = $response->getContent();

        for ($p = 1; $p <= 32; $p++) {
            $this->assertStringContainsString('data-bs-page-card="' . $p . '"', $html);
            $this->assertStringContainsString('data-bs-jump-pill="' . $p . '"', $html);
        }

        $this->assertStringContainsString('data-bs-page-jump-bar', $html);

        $this->assertStringContainsString('id="bs-flipbook-modal"', $html);
        $this->assertStringContainsString('id="bs-lightbox-modal"', $html);
        $this->assertStringContainsString('id="bs-json-import-modal"', $html);
        $this->assertStringContainsString('id="bs-batch-upload-modal"', $html);
        $this->assertStringContainsString('data-bs-view-mode="spread"', $html);
        $this->assertStringContainsString('data-bs-insert-divider="1"', $html);

        // Ensure flipbook & JSON modal data attributes are single-escaped valid JSON (not &amp;quot;)
        $this->assertMatchesRegularExpression('/data-bs-flipbook-pages="([^"]+)"/', $html);
        preg_match('/data-bs-flipbook-pages="([^"]+)"/', $html, $flipMatch);
        $decodedFlip = json_decode(html_entity_decode($flipMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
        $this->assertIsArray($decodedFlip);
        $this->assertCount(32, $decodedFlip);
        $this->assertSame(1, $decodedFlip[0]['page_number']);

        preg_match('/data-bs-load-json="([^"]+)"/', $html, $loadMatch);
        $decodedLoad = json_decode(html_entity_decode($loadMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
        $this->assertIsArray($decodedLoad);
        $this->assertSame('L01', $decodedLoad['book_code']);

        // Strict CSP check: only the exact theme bootstrap inline <script> may exist
        preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $html, $matches, PREG_SET_ORDER);
        $expectedThemeScript = config('csp.theme_bootstrap_script');
        foreach ($matches as $match) {
            $tag = $match[0];
            $body = $match[1];
            if (preg_match('/\bsrc\s*=/i', $tag)) {
                continue;
            }
            $this->assertSame($expectedThemeScript, $body, 'Unexpected inline <script> found in Book Studio HTML.');
        }
    }

    public function test_inline_page_update_works_via_html_redirect_and_json(): void
    {
        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        // HTML form update
        $this->actingAsAdmin()
            ->put(route('admin.book-studio.pages.update', ['book' => 'L01', 'pageNumber' => 8]), [
                'section_type' => 'story_text',
                'page_title' => 'Page 8 — Updated HTML Title',
                'page_text' => 'Updated story text via HTML.',
                'illustration_prompt' => 'Updated prompt via HTML.',
                'show_page_number' => '1',
            ])
            ->assertRedirect(route('admin.book-studio.show', 'L01'));

        $page = BsBookPage::query()
            ->where('book_id', $book->id)
            ->where('page_number', 8)
            ->firstOrFail();
        $this->assertSame('Page 8 — Updated HTML Title', $page->page_title);
        $this->assertSame('Updated story text via HTML.', $page->page_text);
        $this->assertSame('Updated prompt via HTML.', $page->illustration_prompt);
        $this->assertTrue($page->show_page_number);

        // JSON update
        $jsonResponse = $this->actingAsAdmin()
            ->putJson(route('admin.book-studio.pages.update', ['book' => 'L01', 'pageNumber' => 8]), [
                'section_type' => 'story_text',
                'page_title' => 'Page 8 — Updated JSON Title',
                'page_text' => 'Updated story text via JSON.',
                'illustration_prompt' => 'Updated prompt via JSON.',
                'show_page_number' => true,
            ]);

        $jsonResponse->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('page.page_title', 'Page 8 — Updated JSON Title')
            ->assertJsonPath('page.page_text', 'Updated story text via JSON.')
            ->assertJsonPath('page.illustration_prompt', 'Updated prompt via JSON.');

        $page->refresh();
        $this->assertSame('Page 8 — Updated JSON Title', $page->page_title);
        $this->assertSame('Updated story text via JSON.', $page->page_text);
        $this->assertSame('Updated prompt via JSON.', $page->illustration_prompt);
    }

    public function test_json_import_upserts_pages_preserving_existing_images_and_rejects_invalid_payloads(): void
    {
        Storage::fake('public');

        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        // First upload an image to page 7
        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 7]),
            ['image' => $this->makeGdUploadedImage('07.png', 2625, 2625, 'png')]
        )->assertRedirect();

        $page7Before = BsBookPage::query()
            ->where('book_id', $book->id)
            ->where('page_number', 7)
            ->firstOrFail();
        $this->assertNotNull($page7Before->image_url);
        $this->assertSame(2625, $page7Before->image_width);
        $this->assertSame(2625, $page7Before->image_height);

        // Valid JSON import upserting page 7
        $validPayload = json_encode([
            'book_code' => 'L01',
            'pages' => [
                [
                    'page_number' => 7,
                    'section_type' => 'story_illustration',
                    'page_title' => 'Page 7 — Upserted Title',
                    'page_text' => '[ UPSET TEXT ]',
                    'illustration_prompt' => 'Upserted illustration prompt --ar 1:1',
                    'show_page_number' => true,
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->actingAsAdmin()
            ->post(route('admin.book-studio.import-json', 'L01'), ['payload' => $validPayload])
            ->assertRedirect(route('admin.book-studio.show', 'L01'));

        $page7After = $page7Before->fresh();
        $this->assertSame('Page 7 — Upserted Title', $page7After->page_title);
        $this->assertSame('[ UPSET TEXT ]', $page7After->page_text);
        $this->assertSame('Upserted illustration prompt --ar 1:1', $page7After->illustration_prompt);
        // Existing uploaded image metadata preserved
        $this->assertSame($page7Before->image_url, $page7After->image_url);
        $this->assertSame($page7Before->image_width, $page7After->image_width);
        $this->assertSame($page7Before->image_height, $page7After->image_height);
        $this->assertSame($page7Before->file_size_mb, $page7After->file_size_mb);

        // Malformed JSON rejected
        $this->actingAsAdmin()
            ->post(route('admin.book-studio.import-json', 'L01'), ['payload' => '{bad json'])
            ->assertSessionHasErrors('payload');

        // Mismatched book_code rejected
        $mismatchedPayload = json_encode([
            'book_code' => 'L02',
            'pages' => [
                [
                    'page_number' => 1,
                    'section_type' => 'front_matter',
                    'page_title' => 'Mismatch',
                    'page_text' => 'Text',
                    'illustration_prompt' => 'Prompt',
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->actingAsAdmin()
            ->post(route('admin.book-studio.import-json', 'L01'), ['payload' => $mismatchedPayload])
            ->assertSessionHasErrors('payload');
    }

    public function test_image_upload_print_ready_low_res_media_serving_and_delete(): void
    {
        Storage::fake('public');

        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        // 2625x2625 Print Ready PNG
        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 7]), [
                'image' => $this->makeGdUploadedImage('07.png', 2625, 2625, 'png'),
            ])
            ->assertRedirect(route('admin.book-studio.show', 'L01'));

        $page7 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 7)->firstOrFail();
        $this->assertSame(2625, $page7->image_width);
        $this->assertSame(2625, $page7->image_height);
        $this->assertTrue($page7->isPrintReady());

        $this->actingAsAdmin()
            ->get(route('admin.book-studio.show', 'L01'))
            ->assertOk()
            ->assertSee('Print Ready (300 DPI)')
            ->assertSee('data-bs-lightbox-open="7"', false);

        // Media endpoint returns 200
        $mediaPath = parse_url((string) $page7->image_url, PHP_URL_PATH);
        $filename = basename((string) $mediaPath);
        Storage::disk('public')->assertExists('book-studio/L01/' . $filename);
        $this->actingAsAdmin()->get((string) $page7->image_url)->assertOk();

        // 800x800 Low Res PNG replaces previous file
        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 7]), [
                'image' => $this->makeGdUploadedImage('07-small.png', 800, 800, 'png'),
            ])
            ->assertRedirect(route('admin.book-studio.show', 'L01'));

        $page7->refresh();
        $this->assertSame(800, $page7->image_width);
        $this->assertSame(800, $page7->image_height);
        $this->assertFalse($page7->isPrintReady());
        Storage::disk('public')->assertMissing('book-studio/L01/' . $filename);

        $newFilename = basename((string) parse_url((string) $page7->image_url, PHP_URL_PATH));
        Storage::disk('public')->assertExists('book-studio/L01/' . $newFilename);

        $this->actingAsAdmin()
            ->get(route('admin.book-studio.show', 'L01'))
            ->assertOk()
            ->assertSee('Low Res');

        // DELETE removes image from storage and clears DB columns
        $this->actingAsAdmin()
            ->delete(route('admin.book-studio.pages.delete-image', ['book' => 'L01', 'pageNumber' => 7]))
            ->assertRedirect(route('admin.book-studio.show', 'L01'));

        $page7->refresh();
        $this->assertNull($page7->image_url);
        $this->assertNull($page7->image_width);
        $this->assertNull($page7->image_height);
        $this->assertNull($page7->file_size_mb);
        Storage::disk('public')->assertMissing('book-studio/L01/' . $newFilename);
    }

    public function test_batch_upload_maps_filenames_to_pages_1_and_32(): void
    {
        Storage::fake('public');

        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        $this->actingAsAdmin()
            ->post(route('admin.book-studio.batch-upload', 'L01'), [
                'files' => [
                    $this->makeGdUploadedImage('01.png', 300, 300, 'png'),
                    $this->makeGdUploadedImage('page-32.jpg', 300, 300, 'jpg'),
                ],
            ])
            ->assertRedirect(route('admin.book-studio.show', 'L01'));

        $page1 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 1)->firstOrFail();
        $page32 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 32)->firstOrFail();

        $this->assertNotNull($page1->image_url);
        $this->assertSame(300, $page1->image_width);
        $this->assertNotNull($page32->image_url);
        $this->assertSame(300, $page32->image_width);
    }

    public function test_pdf_export_endpoint_returns_valid_32_page_lulu_pdf(): void
    {
        $response = $this->actingAsAdmin()->get(route('admin.book-studio.export-pdf', 'L01'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 630 630]', $pdf);
        $this->assertSame(32, preg_match_all('/\/Type \/Page\b(?!s)/', $pdf));
    }

    public function test_pricing_page_displays_lulu_specs_and_combo_tiers(): void
    {
        $response = $this->actingAsAdmin()->get(route('admin.book-studio.pricing'));

        $response->assertOk()
            ->assertSee('8.75" × 8.75"')
            ->assertSee('2625 × 2625')
            ->assertSee('$14.99')
            ->assertSee('$39.99')
            ->assertSee('$59.99')
            ->assertSee('$109.99');
    }

    public function test_insert_blank_page_shifts_subsequent_pages_renumbers_titles_and_preserves_uploaded_images(): void
    {
        Storage::fake('public');

        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 6]),
            ['image' => $this->makeGdUploadedImage('06.png', 2625, 2625, 'png')]
        )->assertRedirect();

        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 7]),
            ['image' => $this->makeGdUploadedImage('07.png', 2600, 2600, 'png')]
        )->assertRedirect();

        $page6Before = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 6)->firstOrFail();
        $page6Before->page_title = 'Page 6 — Carta aos Pais';
        $page6Before->save();

        $page7Before = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 7)->firstOrFail();
        $page7Before->page_title = 'Custom Storm Scene';
        $page7Before->save();

        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pages.insert', 'L01'), ['position' => 6])
            ->assertRedirect(route('admin.book-studio.show', 'L01'))
            ->assertSessionHas('flash_success');

        $book->refresh();
        $this->assertSame(33, $book->total_pages);

        $newBlankPage6 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 6)->firstOrFail();
        $this->assertNull($newBlankPage6->image_url);
        $this->assertSame('Page 6', $newBlankPage6->page_title);
        $this->assertSame('', $newBlankPage6->page_text);
        $this->assertFalse($newBlankPage6->show_page_number);

        $shiftedPage7 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 7)->firstOrFail();
        $this->assertSame('Page 7 — Carta aos Pais', $shiftedPage7->page_title);
        $this->assertSame($page6Before->image_url, $shiftedPage7->image_url);
        $this->assertSame($page6Before->image_width, $shiftedPage7->image_width);
        $this->assertSame($page6Before->image_height, $shiftedPage7->image_height);
        $this->assertSame($page6Before->file_size_mb, $shiftedPage7->file_size_mb);

        $shiftedPage8 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 8)->firstOrFail();
        $this->assertSame('Custom Storm Scene', $shiftedPage8->page_title);
        $this->assertSame($page7Before->image_url, $shiftedPage8->image_url);

        $this->actingAsAdmin()->get((string) $shiftedPage7->image_url)->assertOk();
        $this->actingAsAdmin()->get((string) $shiftedPage8->image_url)->assertOk();

        $this->actingAsAdmin()
            ->get(route('admin.book-studio.show', 'L01'))
            ->assertOk()
            ->assertSee('data-bs-lulu-page-warning', false)
            ->assertSee('data-bs-page-card="33"', false);
    }

    public function test_move_page_up_and_down_swaps_content_images_and_renumbers_titles_safely(): void
    {
        Storage::fake('public');

        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 6]),
            ['image' => $this->makeGdUploadedImage('06.png', 600, 600, 'png')]
        )->assertRedirect();

        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 7]),
            ['image' => $this->makeGdUploadedImage('07.png', 700, 700, 'png')]
        )->assertRedirect();

        $orig6 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 6)->firstOrFail();
        $orig7 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 7)->firstOrFail();

        // Move Page 6 down -> swaps 6 and 7
        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pages.move', ['book' => 'L01', 'pageNumber' => 6]), ['direction' => 'down'])
            ->assertRedirect(route('admin.book-studio.show', 'L01'))
            ->assertSessionHas('flash_success');

        $now6 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 6)->firstOrFail();
        $now7 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 7)->firstOrFail();

        $this->assertSame($orig7->image_url, $now6->image_url);
        $this->assertSame(700, $now6->image_width);
        $this->assertSame($orig7->page_text, $now6->page_text);
        $this->assertSame($orig7->illustration_prompt, $now6->illustration_prompt);
        $this->assertSame($orig7->show_page_number, $now6->show_page_number);
        $this->assertSame(BsBookPage::renumberPageTitle($orig7->page_title, 6), $now6->page_title);

        $this->assertSame($orig6->image_url, $now7->image_url);
        $this->assertSame(600, $now7->image_width);
        $this->assertSame($orig6->page_text, $now7->page_text);
        $this->assertSame($orig6->illustration_prompt, $now7->illustration_prompt);
        $this->assertSame($orig6->show_page_number, $now7->show_page_number);
        $this->assertSame(BsBookPage::renumberPageTitle($orig6->page_title, 7), $now7->page_title);

        // Move Page 7 back up via JSON
        $this->actingAsAdmin()
            ->postJson(route('admin.book-studio.pages.move', ['book' => 'L01', 'pageNumber' => 7]), ['direction' => 'up'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('from_page', 7)
            ->assertJsonPath('to_page', 6);

        $restored6 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 6)->firstOrFail();
        $this->assertSame($orig6->image_url, $restored6->image_url);

        // Boundary check: moving Page 1 up fails validation
        $this->actingAsAdmin()
            ->post(route('admin.book-studio.pages.move', ['book' => 'L01', 'pageNumber' => 1]), ['direction' => 'up'])
            ->assertSessionHasErrors('direction');
    }

    public function test_destroy_page_deletes_disk_file_shifts_following_pages_back_and_protects_last_page(): void
    {
        Storage::fake('public');

        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 7]),
            ['image' => $this->makeGdUploadedImage('07.png', 200, 200, 'png')]
        )->assertRedirect();

        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 8]),
            ['image' => $this->makeGdUploadedImage('08.png', 220, 220, 'png')]
        )->assertRedirect();

        $page7Before = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 7)->firstOrFail();
        $page8Before = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 8)->firstOrFail();
        $file7 = basename((string) parse_url((string) $page7Before->image_url, PHP_URL_PATH));
        $file8 = basename((string) parse_url((string) $page8Before->image_url, PHP_URL_PATH));

        $this->actingAsAdmin()
            ->delete(route('admin.book-studio.pages.destroy', ['book' => 'L01', 'pageNumber' => 7]))
            ->assertRedirect(route('admin.book-studio.show', 'L01'))
            ->assertSessionHas('flash_success');

        $book->refresh();
        $this->assertSame(31, $book->total_pages);
        $this->assertSame(31, BsBookPage::query()->where('book_id', $book->id)->count());

        Storage::disk('public')->assertMissing('book-studio/L01/' . $file7);
        Storage::disk('public')->assertExists('book-studio/L01/' . $file8);

        $newPage7 = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 7)->firstOrFail();
        $this->assertSame($page8Before->image_url, $newPage7->image_url);
        $this->assertSame(220, $newPage7->image_width);
        $this->assertSame(BsBookPage::renumberPageTitle($page8Before->page_title, 7), $newPage7->page_title);
        $this->actingAsAdmin()->get((string) $newPage7->image_url)->assertOk();

        // Exported PDF reflects 31 pages and embeds the shifted image on page 7
        $pdfResponse = $this->actingAsAdmin()->get(route('admin.book-studio.export-pdf', 'L01'));
        $pdfResponse->assertOk();
        $pdf = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertSame(31, preg_match_all('/\/Type \/Page\b(?!s)/', $pdf));
        $this->assertStringContainsString("q\n630 0 0 630 0 0 cm\n/Im7 Do\nQ", $pdf);

        // Protecting the last remaining page of a 1-page book
        $singlePageBook = BsBook::query()->create([
            'code' => 'T01',
            'series' => BsBook::SERIES_HEART_PEACE,
            'title' => 'Single Page Guard Test',
            'bible_reference' => 'Mark 4:39',
            'interior_type' => 'standard_color',
            'trim_size' => '8.5x8.5',
            'bleed_size' => '8.75x8.75',
            'total_pages' => 1,
            'print_cost_usd' => 4.00,
            'status' => 'draft',
        ]);

        BsBookPage::query()->create([
            'book_id' => $singlePageBook->id,
            'page_number' => 1,
            'section_type' => 'front_matter',
            'page_title' => 'Page 1',
            'page_text' => '',
            'illustration_prompt' => '',
            'show_page_number' => false,
        ]);

        $this->actingAsAdmin()
            ->delete(route('admin.book-studio.pages.destroy', ['book' => $singlePageBook->code, 'pageNumber' => 1]))
            ->assertSessionHasErrors('page_number');
        $this->assertSame(1, BsBookPage::query()->where('book_id', $singlePageBook->id)->count());
        $this->assertSame(1, $singlePageBook->fresh()->total_pages);
    }

    public function test_individual_page_upscale_resizes_to_2625_cleans_old_file_and_is_idempotent(): void
    {
        Storage::fake('public');

        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 8]),
            ['image' => $this->makeGdUploadedImage('08.jpg', 2048, 2048, 'jpg')]
        )->assertRedirect();

        $page8Before = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 8)->firstOrFail();
        $oldFile = basename((string) parse_url((string) $page8Before->image_url, PHP_URL_PATH));
        Storage::disk('public')->assertExists('book-studio/L01/' . $oldFile);

        // Verify studio HTML renders per-page and batch upscale triggers
        $this->actingAsAdmin()
            ->get(route('admin.book-studio.show', 'L01'))
            ->assertOk()
            ->assertSee('Upscale to 2625px')
            ->assertSee('data-bs-upscale-all-form', false);

        // First upscale via JSON
        $response = $this->actingAsAdmin()
            ->postJson(route('admin.book-studio.pages.upscale', ['book' => 'L01', 'pageNumber' => 8]));

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'upscaled')
            ->assertJsonPath('page.page_number', 8)
            ->assertJsonPath('page.image_width', 2625)
            ->assertJsonPath('page.image_height', 2625)
            ->assertJsonPath('page.is_print_ready', true)
            ->assertJsonPath('page.needs_upscale', false);

        $page8After = $page8Before->fresh();
        $this->assertSame(2625, $page8After->image_width);
        $this->assertSame(2625, $page8After->image_height);
        $this->assertNotSame($page8Before->image_url, $page8After->image_url);

        $newFile = basename((string) parse_url((string) $page8After->image_url, PHP_URL_PATH));
        $this->assertStringEndsWith('.jpg', $newFile);
        Storage::disk('public')->assertMissing('book-studio/L01/' . $oldFile);
        Storage::disk('public')->assertExists('book-studio/L01/' . $newFile);

        $diskPath = Storage::disk('public')->path('book-studio/L01/' . $newFile);
        $diskInfo = getimagesize($diskPath);
        $this->assertIsArray($diskInfo);
        $this->assertSame(2625, $diskInfo[0]);
        $this->assertSame(2625, $diskInfo[1]);

        $this->actingAsAdmin()->get((string) $page8After->image_url)->assertOk();

        // Second call is idempotent -> skipped without modifying file
        $secondResponse = $this->actingAsAdmin()
            ->postJson(route('admin.book-studio.pages.upscale', ['book' => 'L01', 'pageNumber' => 8]));

        $secondResponse->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'skipped')
            ->assertJsonPath('page.image_url', $page8After->image_url);
    }

    public function test_batch_upscale_all_only_processes_low_res_pages_and_pdf_exports_cleanly(): void
    {
        Storage::fake('public');

        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        // 2 low-res pages (7 PNG, 8 JPG) + 1 already 2625x2625 page (9 PNG)
        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 7]),
            ['image' => $this->makeGdUploadedImage('07.png', 2048, 2048, 'png')]
        )->assertRedirect();

        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 8]),
            ['image' => $this->makeGdUploadedImage('08.jpg', 2048, 2048, 'jpg')]
        )->assertRedirect();

        $this->actingAsAdmin()->post(
            route('admin.book-studio.pages.upload-image', ['book' => 'L01', 'pageNumber' => 9]),
            ['image' => $this->makeGdUploadedImage('09.png', 2625, 2625, 'png')]
        )->assertRedirect();

        $page7Before = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 7)->firstOrFail();
        $page8Before = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 8)->firstOrFail();
        $page9Before = BsBookPage::query()->where('book_id', $book->id)->where('page_number', 9)->firstOrFail();

        $old7File = basename((string) parse_url((string) $page7Before->image_url, PHP_URL_PATH));
        $old8File = basename((string) parse_url((string) $page8Before->image_url, PHP_URL_PATH));
        $file9 = basename((string) parse_url((string) $page9Before->image_url, PHP_URL_PATH));

        $batchResponse = $this->actingAsAdmin()
            ->postJson(route('admin.book-studio.upscale-all', 'L01'));

        $batchResponse->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('upscaled_count', 2)
            ->assertJsonPath('skipped_count', 1)
            ->assertJsonPath('error_count', 0);

        $page7After = $page7Before->fresh();
        $page8After = $page8Before->fresh();
        $page9After = $page9Before->fresh();

        $this->assertSame(2625, $page7After->image_width);
        $this->assertSame(2625, $page7After->image_height);
        $this->assertSame(2625, $page8After->image_width);
        $this->assertSame(2625, $page8After->image_height);

        // Page 9 was already 2625x2625 so it was untouched
        $this->assertSame($page9Before->image_url, $page9After->image_url);
        Storage::disk('public')->assertExists('book-studio/L01/' . $file9);

        // Old low-res files deleted, new files stored
        Storage::disk('public')->assertMissing('book-studio/L01/' . $old7File);
        Storage::disk('public')->assertMissing('book-studio/L01/' . $old8File);
        Storage::disk('public')->assertExists('book-studio/L01/' . basename((string) parse_url((string) $page7After->image_url, PHP_URL_PATH)));
        Storage::disk('public')->assertExists('book-studio/L01/' . basename((string) parse_url((string) $page8After->image_url, PHP_URL_PATH)));

        // PDF exports cleanly after upscale
        $pdfResponse = $this->actingAsAdmin()->get(route('admin.book-studio.export-pdf', 'L01'));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $pdf = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertSame(32, preg_match_all('/\/Type \/Page\b(?!s)/', $pdf));
        $this->assertStringContainsString("q\n630 0 0 630 0 0 cm\n/Im7 Do\nQ", $pdf);
        $this->assertStringContainsString("q\n630 0 0 630 0 0 cm\n/Im8 Do\nQ", $pdf);
        $this->assertStringContainsString("q\n630 0 0 630 0 0 cm\n/Im9 Do\nQ", $pdf);
    }

    private function makeGdUploadedImage(string $filename, int $width, int $height, string $format): UploadedFile
    {
        $im = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($im, 255, 253, 246);
        imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $bg);

        $tmpPath = tempnam(sys_get_temp_dir(), 'bs_feat_img_');
        if ($format === 'jpg') {
            imagejpeg($im, $tmpPath, 85);
            $mime = 'image/jpeg';
        } else {
            imagepng($im, $tmpPath, 9);
            $mime = 'image/png';
        }
        imagedestroy($im);

        return new UploadedFile($tmpPath, $filename, $mime, null, true);
    }
}
