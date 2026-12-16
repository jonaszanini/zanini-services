<?php

namespace App\Services\BookStudio;

use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsBookPage;

class LuluPdfExportService
{
    public const PAGE_SIZE_PT = 630; // 8.75 in * 72 pt/in

    public const TRIM_INSET_PT = 9; // 0.125 in * 72 pt/in -> TrimBox [9 9 621 621] (8.5 in)

    public function __construct(
        private readonly BookPageImageService $imageService
    ) {
    }

    public function filename(BsBook $book): string
    {
        return sprintf('%s-lulu-8.75x8.75.pdf', strtolower($book->code));
    }

    /**
     * Build a pure-PHP PDF 1.4 interior file with exact 8.75"x8.75" (630x630 pt)
     * bleed boxes and 8.5"x8.5" trim boxes ready for Lulu Direct upload.
     */
    public function generate(BsBook $book): string
    {
        $totalPages = max(1, (int) ($book->total_pages ?: 32));
        $pagesByNumber = $book->pages()
            ->orderBy('page_number')
            ->get()
            ->keyBy('page_number');

        $objects = [
            1 => '', // Catalog placeholder
            2 => '', // Pages tree placeholder
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $nextId = 5;
        $pageObjectIds = [];

        for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++) {
            /** @var BsBookPage $page */
            $page = $pagesByNumber->get($pageNumber) ?? new BsBookPage([
                'book_id' => $book->id,
                'page_number' => $pageNumber,
                'section_type' => BsBookPage::defaultSectionTypeForPage($pageNumber),
                'page_title' => sprintf('Page %d', $pageNumber),
                'page_text' => '',
                'illustration_prompt' => '',
                'show_page_number' => $pageNumber >= 7,
            ]);

            $imagePayload = $this->resolvePdfImagePayload($page, $book->code);
            $pageObjId = $nextId++;

            if ($imagePayload !== null) {
                $imageObjId = $nextId++;
                $contentObjId = $nextId++;
                $imageName = 'Im' . $pageNumber;

                $objects[$imageObjId] = sprintf(
                    "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace %s /BitsPerComponent 8 /Filter %s /Length %d >>\nstream\n%s\nendstream",
                    $imagePayload['width'],
                    $imagePayload['height'],
                    $imagePayload['color_space'],
                    $imagePayload['filter'],
                    strlen($imagePayload['data']),
                    $imagePayload['data']
                );

                $contentStream = sprintf(
                    "q\n%d 0 0 %d 0 0 cm\n/%s Do\nQ",
                    self::PAGE_SIZE_PT,
                    self::PAGE_SIZE_PT,
                    $imageName
                );

                $objects[$contentObjId] = $this->streamObject($contentStream);
                $objects[$pageObjId] = sprintf(
                    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %1$d %1$d] /BleedBox [0 0 %1$d %1$d] /TrimBox [%2$d %2$d %3$d %3$d] /Resources << /XObject << /%4$s %5$d 0 R >> >> /Contents %6$d 0 R >>',
                    self::PAGE_SIZE_PT,
                    self::TRIM_INSET_PT,
                    self::PAGE_SIZE_PT - self::TRIM_INSET_PT,
                    $imageName,
                    $imageObjId,
                    $contentObjId
                );
            } else {
                $contentObjId = $nextId++;
                $contentStream = $this->buildFallbackPageStream($book, $page, $pageNumber);

                $objects[$contentObjId] = $this->streamObject($contentStream);
                $objects[$pageObjId] = sprintf(
                    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %1$d %1$d] /BleedBox [0 0 %1$d %1$d] /TrimBox [%2$d %2$d %3$d %3$d] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %4$d 0 R >>',
                    self::PAGE_SIZE_PT,
                    self::TRIM_INSET_PT,
                    self::PAGE_SIZE_PT - self::TRIM_INSET_PT,
                    $contentObjId
                );
            }

            $pageObjectIds[] = $pageObjId;
        }

        $kidsRef = implode(' ', array_map(static fn (int $id): string => $id . ' 0 R', $pageObjectIds));
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = sprintf('<< /Type /Pages /Kids [ %s ] /Count %d >>', $kidsRef, count($pageObjectIds));

        return $this->assemblePdf($objects);
    }

    private function streamObject(string $stream): string
    {
        return sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($stream), $stream);
    }

    /**
     * Build the cream (#FFFDF6) fallback layout stream when a page image is missing.
     */
    private function buildFallbackPageStream(BsBook $book, BsBookPage $page, int $pageNumber): string
    {
        $lines = [];

        // Warm cream storybook background (#FFFDF6 = 255, 253, 246)
        $lines[] = '0.996 0.992 0.965 rg';
        $lines[] = sprintf('0 0 %d %d re f', self::PAGE_SIZE_PT, self::PAGE_SIZE_PT);

        // Subtle inner guide border inside safe area
        $lines[] = '0.867 0.835 0.761 RG';
        $lines[] = '0.75 w';
        $lines[] = '36 36 558 558 re S';

        // Book code & section header
        $headerText = sprintf('%s  |  Page %d  |  %s', $book->code, $pageNumber, $page->sectionLabel());
        $lines[] = $this->centeredTextCommand($headerText, 'F1', 9.5, 558.0, [0.46, 0.42, 0.36]);

        // Bold page title (wrapped if necessary)
        $titleY = 502.0;
        $titleLines = $this->wrapText((string) ($page->page_title ?: "Page {$pageNumber}"), 44);
        foreach ($titleLines as $titleLine) {
            $lines[] = $this->centeredTextCommand($titleLine, 'F2', 18.0, $titleY, [0.14, 0.13, 0.12]);
            $titleY -= 24.0;
        }

        // Story / page body text
        $bodyText = trim((string) $page->page_text);
        if ($bodyText === '') {
            $bodyText = '[Image not uploaded yet - 2625 x 2625 px target for Lulu Direct]';
            $bodyColor = [0.55, 0.51, 0.45];
        } else {
            $bodyColor = [0.20, 0.18, 0.16];
        }

        $bodyY = min(436.0, $titleY - 18.0);
        $wrappedBody = $this->wrapText($bodyText, 64);
        $maxBodyLines = 18;
        foreach (array_slice($wrappedBody, 0, $maxBodyLines) as $bodyLine) {
            if ($bodyY < 72.0) {
                break;
            }
            if ($bodyLine !== '') {
                $lines[] = $this->centeredTextCommand($bodyLine, 'F1', 12.5, $bodyY, $bodyColor);
            }
            $bodyY -= 19.0;
        }

        // Discreet bottom page number only when enabled (pages 7..32)
        if ($page->show_page_number) {
            $lines[] = $this->centeredTextCommand((string) $pageNumber, 'F1', 10.0, 36.0, [0.40, 0.37, 0.33]);
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function centeredTextCommand(string $utf8Text, string $fontKey, float $fontSize, float $y, array $rgb): string
    {
        $winAnsi = $this->utf8ToWinAnsi($utf8Text);
        $approxWidth = $this->estimateWinAnsiWidth($winAnsi, $fontSize);
        $x = max(48.0, (self::PAGE_SIZE_PT - $approxWidth) / 2.0);
        $escaped = $this->escapePdfString($winAnsi);

        return sprintf(
            "BT\n%.3f %.3f %.3f rg\n/%s %.2f Tf\n1 0 0 1 %.2f %.2f Tm\n(%s) Tj\nET",
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $fontKey,
            $fontSize,
            $x,
            $y,
            $escaped
        );
    }

    /**
     * @return list<string>
     */
    private function wrapText(string $text, int $maxChars): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $paragraphs = explode("\n", $normalized);
        $lines = [];

        foreach ($paragraphs as $paragraph) {
            $trimmed = trim($paragraph);
            if ($trimmed === '') {
                $lines[] = '';
                continue;
            }

            $wrapped = wordwrap($trimmed, $maxChars, "\n", true);
            foreach (explode("\n", $wrapped) as $line) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    private function utf8ToWinAnsi(string $text): string
    {
        $replacements = [
            '→' => '->',
            '←' => '<-',
            '✓' => '*',
            '⚠' => '!',
            '“' => '"',
            '”' => '"',
            '‘' => "'",
            '’' => "'",
            '—' => '-',
            '–' => '-',
            '…' => '...',
        ];
        $sanitized = strtr($text, $replacements);

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $sanitized);
            if (is_string($converted)) {
                return $converted;
            }
        }

        if (function_exists('mb_convert_encoding')) {
            return (string) @mb_convert_encoding($sanitized, 'Windows-1252', 'UTF-8');
        }

        return preg_replace('/[^\x20-\x7E]/', '?', $sanitized) ?? '';
    }

    private function estimateWinAnsiWidth(string $winAnsiText, float $fontSize): float
    {
        $length = strlen($winAnsiText);
        if ($length === 0) {
            return 0.0;
        }

        $units = 0.0;
        for ($i = 0; $i < $length; $i++) {
            $ch = $winAnsiText[$i];
            if ($ch === ' ' || $ch === 'i' || $ch === 'l' || $ch === 'I' || $ch === '.' || $ch === ',' || $ch === '!' || $ch === "'") {
                $units += 0.28;
            } elseif ($ch === 'm' || $ch === 'w' || $ch === 'M' || $ch === 'W') {
                $units += 0.78;
            } else {
                $units += 0.52;
            }
        }

        return $units * $fontSize;
    }

    private function escapePdfString(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    /**
     * @return array{width: int, height: int, color_space: string, filter: string, data: string}|null
     */
    private function resolvePdfImagePayload(BsBookPage $page, string $bookCode): ?array
    {
        $diskPath = $this->imageService->resolvePageDiskPath($page, $bookCode);
        if ($diskPath === null || ! is_file($diskPath)) {
            return null;
        }

        $info = @getimagesize($diskPath);
        if (! is_array($info) || empty($info[0]) || empty($info[1])) {
            return null;
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $type = (int) ($info[2] ?? 0);

        if ($type === IMAGETYPE_JPEG) {
            $rawBytes = @file_get_contents($diskPath);
            if (! is_string($rawBytes) || $rawBytes === '') {
                return null;
            }

            $channels = (int) ($info['channels'] ?? 3);
            $colorSpace = match ($channels) {
                1 => '/DeviceGray',
                4 => '/DeviceCMYK',
                default => '/DeviceRGB',
            };

            return [
                'width' => $width,
                'height' => $height,
                'color_space' => $colorSpace,
                'filter' => '/DCTDecode',
                'data' => $rawBytes,
            ];
        }

        if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_WEBP) {
            if (extension_loaded('gd')) {
                $gdPayload = $this->convertWithGdToJpeg($diskPath, $type);
                if ($gdPayload !== null) {
                    return $gdPayload;
                }
            }

            if ($type === IMAGETYPE_PNG) {
                return $this->extractPurePhpPng($diskPath);
            }
        }

        return null;
    }

    /**
     * Convert a PNG or WebP image per-page into a flattened JPEG stream via GD,
     * immediately releasing GD image resources to keep memory usage bounded.
     *
     * @return array{width: int, height: int, color_space: string, filter: string, data: string}|null
     */
    private function convertWithGdToJpeg(string $diskPath, int $imageType): ?array
    {
        $src = null;
        if ($imageType === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
            $src = @imagecreatefrompng($diskPath);
        } elseif ($imageType === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
            $src = @imagecreatefromwebp($diskPath);
        }

        if (! $src) {
            return null;
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $canvas = imagecreatetruecolor($width, $height);
        if (! $canvas) {
            imagedestroy($src);
            return null;
        }

        $cream = imagecolorallocate($canvas, 255, 253, 246);
        imagefilledrectangle($canvas, 0, 0, $width - 1, $height - 1, $cream);
        imagealphablending($canvas, true);
        imagecopy($canvas, $src, 0, 0, 0, 0, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 96);
        $jpegBytes = ob_get_clean();

        imagedestroy($src);
        imagedestroy($canvas);

        if (! is_string($jpegBytes) || $jpegBytes === '') {
            return null;
        }

        return [
            'width' => $width,
            'height' => $height,
            'color_space' => '/DeviceRGB',
            'filter' => '/DCTDecode',
            'data' => $jpegBytes,
        ];
    }

    /**
     * Pure-PHP fallback for non-interlaced 8-bit RGB/RGBA PNGs when GD is unavailable.
     *
     * @return array{width: int, height: int, color_space: string, filter: string, data: string}|null
     */
    private function extractPurePhpPng(string $diskPath): ?array
    {
        $raw = @file_get_contents($diskPath);
        if (! is_string($raw) || strlen($raw) < 33 || substr($raw, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return null;
        }

        $offset = 8;
        $length = strlen($raw);
        $width = 0;
        $height = 0;
        $bitDepth = 0;
        $colorType = -1;
        $interlace = 0;
        $idat = '';

        while ($offset + 12 <= $length) {
            $chunkLen = unpack('N', substr($raw, $offset, 4))[1];
            $chunkType = substr($raw, $offset + 4, 4);
            $dataOffset = $offset + 8;

            if ($dataOffset + $chunkLen + 4 > $length) {
                return null;
            }

            $chunkData = substr($raw, $dataOffset, $chunkLen);
            $offset = $dataOffset + $chunkLen + 4;

            if ($chunkType === 'IHDR' && strlen($chunkData) >= 13) {
                $ihdr = unpack('Nwidth/Nheight/Cdepth/Ccolor/Ccomp/Cfilter/Cinterlace', $chunkData);
                $width = (int) $ihdr['width'];
                $height = (int) $ihdr['height'];
                $bitDepth = (int) $ihdr['depth'];
                $colorType = (int) $ihdr['color'];
                $interlace = (int) $ihdr['interlace'];
            } elseif ($chunkType === 'IDAT') {
                $idat .= $chunkData;
            } elseif ($chunkType === 'IEND') {
                break;
            }
        }

        if ($width <= 0 || $height <= 0 || $bitDepth !== 8 || $interlace !== 0 || ! in_array($colorType, [2, 6], true) || $idat === '') {
            return null;
        }

        $inflated = @gzuncompress($idat);
        if (! is_string($inflated)) {
            return null;
        }

        $bpp = $colorType === 6 ? 4 : 3;
        $stride = $width * $bpp;
        $expectedSize = $height * ($stride + 1);
        if (strlen($inflated) < $expectedSize) {
            return null;
        }

        $rgbOut = '';
        $prevRow = str_repeat("\0", $stride);
        $pos = 0;

        for ($y = 0; $y < $height; $y++) {
            $filterType = ord($inflated[$pos]);
            $row = substr($inflated, $pos + 1, $stride);
            $pos += $stride + 1;

            $unfiltered = $this->unfilterPngRow($filterType, $row, $prevRow, $bpp, $stride);
            if ($unfiltered === null) {
                return null;
            }
            $prevRow = $unfiltered;

            if ($colorType === 2) {
                $rgbOut .= $unfiltered;
            } else {
                // Alpha-composite RGBA onto #FFFDF6 (255, 253, 246)
                for ($x = 0; $x < $stride; $x += 4) {
                    $r = ord($unfiltered[$x]);
                    $g = ord($unfiltered[$x + 1]);
                    $b = ord($unfiltered[$x + 2]);
                    $a = ord($unfiltered[$x + 3]);

                    if ($a === 255) {
                        $rgbOut .= chr($r) . chr($g) . chr($b);
                    } elseif ($a === 0) {
                        $rgbOut .= "\xFF\xFD\xF6";
                    } else {
                        $inv = 255 - $a;
                        $outR = intdiv($r * $a + 255 * $inv + 127, 255);
                        $outG = intdiv($g * $a + 253 * $inv + 127, 255);
                        $outB = intdiv($b * $a + 246 * $inv + 127, 255);
                        $rgbOut .= chr($outR) . chr($outG) . chr($outB);
                    }
                }
            }
        }

        $compressed = @gzcompress($rgbOut, 6);
        if (! is_string($compressed)) {
            return null;
        }

        return [
            'width' => $width,
            'height' => $height,
            'color_space' => '/DeviceRGB',
            'filter' => '/FlateDecode',
            'data' => $compressed,
        ];
    }

    private function unfilterPngRow(int $filterType, string $row, string $prevRow, int $bpp, int $stride): ?string
    {
        if ($filterType === 0) {
            return $row;
        }

        $out = '';
        for ($i = 0; $i < $stride; $i++) {
            $rawByte = ord($row[$i]);
            $left = $i >= $bpp ? ord($out[$i - $bpp]) : 0;
            $up = ord($prevRow[$i]);
            $upLeft = $i >= $bpp ? ord($prevRow[$i - $bpp]) : 0;

            $val = match ($filterType) {
                1 => ($rawByte + $left) & 0xFF,
                2 => ($rawByte + $up) & 0xFF,
                3 => ($rawByte + intdiv($left + $up, 2)) & 0xFF,
                4 => ($rawByte + $this->paethPredictor($left, $up, $upLeft)) & 0xFF,
                default => null,
            };

            if ($val === null) {
                return null;
            }

            $out .= chr($val);
        }

        return $out;
    }

    private function paethPredictor(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;
        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);

        if ($pa <= $pb && $pa <= $pc) {
            return $a;
        }

        return $pb <= $pc ? $b : $c;
    }

    /**
     * @param  array<int, string>  $objects
     */
    private function assemblePdf(array $objects): string
    {
        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n";
        $pdf .= sprintf("0 %d\n", $maxId + 1);
        $pdf .= "0000000000 65535 f \n";

        for ($id = 1; $id <= $maxId; $id++) {
            $offset = $offsets[$id] ?? 0;
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n";
        $pdf .= sprintf("<< /Size %d /Root 1 0 R >>\n", $maxId + 1);
        $pdf .= "startxref\n";
        $pdf .= $xrefOffset . "\n";
        $pdf .= "%%EOF\n";

        return $pdf;
    }
}
