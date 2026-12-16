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
        $this->post(route('admin.book-studio.import-json', 'L01'), [])->assertRedirect(route('login'));
        $this->post(route('admin.book-studio.batch-upload', 'L01'), [])->assertRedirect(route('login'));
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
        }

        $this->assertStringContainsString('id="bs-flipbook-modal"', $html);
        $this->assertStringContainsString('id="bs-json-import-modal"', $html);
        $this->assertStringContainsString('id="bs-batch-upload-modal"', $html);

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
            ->assertSee('Print Ready (300 DPI)');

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
