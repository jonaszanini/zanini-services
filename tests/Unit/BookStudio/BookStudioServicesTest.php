<?php

namespace Tests\Unit\BookStudio;

use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsBookPage;
use App\Services\BookStudio\BookPageImageService;
use App\Services\BookStudio\LuluPdfExportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\IntegrationTestCase;

class BookStudioServicesTest extends IntegrationTestCase
{
    public function test_extract_page_number_from_filename_handles_supported_and_invalid_names(): void
    {
        $service = app(BookPageImageService::class);

        $this->assertSame(1, $service->extractPageNumberFromFilename('01.png'));
        $this->assertSame(12, $service->extractPageNumberFromFilename('page-12.jpg'));
        $this->assertSame(7, $service->extractPageNumberFromFilename('L01_07.webp'));
        $this->assertSame(32, $service->extractPageNumberFromFilename('pg_32_final.png'));
        $this->assertSame(4, $service->extractPageNumberFromFilename('p4.jpeg'));

        $this->assertNull($service->extractPageNumberFromFilename('cover.png'));
        $this->assertNull($service->extractPageNumberFromFilename('00.png'));
        $this->assertNull($service->extractPageNumberFromFilename('33.png'));
        $this->assertSame(33, $service->extractPageNumberFromFilename('33.png', 33));
        $this->assertNull($service->extractPageNumberFromFilename('page-99.jpg'));
        $this->assertNull($service->extractPageNumberFromFilename(''));
    }

    public function test_renumber_page_title_updates_page_prefix_and_preserves_custom_titles(): void
    {
        $this->assertSame('Page 7', BsBookPage::renumberPageTitle('Page 6', 7));
        $this->assertSame('Page 7 — Carta aos Pais', BsBookPage::renumberPageTitle('Page 6 — Carta aos Pais', 7));
        $this->assertSame('Page 12: Cena do Barco', BsBookPage::renumberPageTitle('Page 11: Cena do Barco', 12));
        $this->assertSame('Page 5 - Dedication', BsBookPage::renumberPageTitle('Page 4 - Dedication', 5));
        $this->assertSame('page 9 — lower', BsBookPage::renumberPageTitle('page 8 — lower', 9));
        $this->assertSame('Dedication', BsBookPage::renumberPageTitle('Dedication', 7));
        $this->assertSame('Pageant of Stars', BsBookPage::renumberPageTitle('Pageant of Stars', 3));
    }

    public function test_formatted_copy_prompt_matches_exact_template_for_front_matter_and_story_pages(): void
    {
        $page1 = new BsBookPage([
            'page_number' => 1,
            'page_title' => 'Page 1 — Folha de Rosto (Title Page)',
            'page_text' => "Line One\nLine Two",
            'illustration_prompt' => 'Warm 2D lamp illustration --ar 1:1',
        ]);

        $expectedPage1 = "Create another image.\n"
            . "Page 1 — Folha de Rosto (Title Page)\n\n"
            . "Text:\n"
            . "\"Line One\nLine Two\"\n\n"
            . "Page Number Rule:\n"
            . "Do NOT display any page number on this front-matter page.\n\n"
            . "Illustration:\n"
            . "Warm 2D lamp illustration --ar 1:1";

        $this->assertSame($expectedPage1, $page1->formattedCopyPrompt());

        $page7 = new BsBookPage([
            'page_number' => 7,
            'page_title' => 'Page 7 — Scene Illustration',
            'page_text' => '[ NO STORY TEXT ]',
            'illustration_prompt' => 'Cozy bedroom storm scene --ar 1:1',
        ]);

        $expectedPage7 = "Create another image.\n"
            . "Page 7 — Scene Illustration\n\n"
            . "Text:\n"
            . "\"[ NO STORY TEXT ]\"\n\n"
            . "Page Number Rule:\n"
            . "Include small, discreet centered page number \"7\" at the bottom margin in Roboto Medium font.\n\n"
            . "Illustration:\n"
            . "Cozy bedroom storm scene --ar 1:1";

        $this->assertSame($expectedPage7, $page7->formattedCopyPrompt());

        // Explicit show_page_number overrides page_number >= 7 heuristic
        $page8NoNum = new BsBookPage([
            'page_number' => 8,
            'page_title' => 'Page 8 — Custom',
            'page_text' => 'Text',
            'illustration_prompt' => 'Prompt',
            'show_page_number' => false,
        ]);
        $this->assertStringContainsString('Do NOT display any page number on this front-matter page.', $page8NoNum->formattedCopyPrompt());

        $page3WithNum = new BsBookPage([
            'page_number' => 3,
            'page_title' => 'Page 3 — Custom',
            'page_text' => 'Text',
            'illustration_prompt' => 'Prompt',
            'show_page_number' => true,
        ]);
        $this->assertStringContainsString('Include small, discreet centered page number "3" at the bottom margin in Roboto Medium font.', $page3WithNum->formattedCopyPrompt());
    }

    public function test_lulu_pdf_export_service_generates_valid_32_page_pdf_with_fallback_and_gd_images(): void
    {
        Storage::fake('public');

        $book = BsBook::query()->where('code', 'L01')->firstOrFail();

        $imageService = app(BookPageImageService::class);
        $pngUpload = $this->makeGdUploadedImage('01.png', 200, 200, 'png');
        $jpgUpload = $this->makeGdUploadedImage('02.jpg', 200, 200, 'jpg');

        $imageService->storePageImage($book, 1, $pngUpload);
        $imageService->storePageImage($book, 2, $jpgUpload);

        $pdfService = app(LuluPdfExportService::class);
        $pdf = $pdfService->generate($book->fresh());

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith("%%EOF\n", $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 630 630]', $pdf);
        $this->assertStringContainsString('/BleedBox [0 0 630 630]', $pdf);
        $this->assertStringContainsString('/TrimBox [9 9 621 621]', $pdf);
        $this->assertStringContainsString('/Count 32', $pdf);

        $pageMatches = preg_match_all('/\/Type \/Page\b(?!s)/', $pdf);
        $this->assertSame(32, $pageMatches);

        // Pages 1 & 2 embedded as full-bleed XObject images
        $this->assertStringContainsString('/Filter /DCTDecode', $pdf);
        $this->assertStringContainsString("q\n630 0 0 630 0 0 cm\n/Im1 Do\nQ", $pdf);
        $this->assertStringContainsString("q\n630 0 0 630 0 0 cm\n/Im2 Do\nQ", $pdf);

        // Remaining pages rendered as warm cream (#FFFDF6) fallback layout
        $this->assertStringContainsString('0.996 0.992 0.965 rg', $pdf);
        $this->assertStringContainsString('xref', $pdf);
    }

    private function makeGdUploadedImage(string $filename, int $width, int $height, string $format): UploadedFile
    {
        $im = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($im, 250, 240, 210);
        imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $bg);

        $tmpPath = tempnam(sys_get_temp_dir(), 'bs_test_img_');
        if ($format === 'jpg') {
            imagejpeg($im, $tmpPath, 90);
            $mime = 'image/jpeg';
        } else {
            imagepng($im, $tmpPath);
            $mime = 'image/png';
        }
        imagedestroy($im);

        return new UploadedFile($tmpPath, $filename, $mime, null, true);
    }
}
