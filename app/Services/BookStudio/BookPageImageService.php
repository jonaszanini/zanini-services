<?php

namespace App\Services\BookStudio;

use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsBookPage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookPageImageService
{
    public const DISK = 'public';

    public const BASE_DIR = 'book-studio';

    /**
     * Extract a page number (1..$maxPages) from common illustration filenames such as
     * "01.png", "page-12.jpg", "pg_04_final.webp", or "L01-05.png".
     */
    public function extractPageNumberFromFilename(string $originalName, int $maxPages = 32): ?int
    {
        $stem = trim(pathinfo($originalName, PATHINFO_FILENAME));
        if ($stem === '') {
            return null;
        }

        if (preg_match('/(?:^|[^a-zA-Z0-9])(?:page|pg|pag|p)[-_\s]*0*(\d{1,3})(?:$|[^0-9])/i', $stem, $matches)) {
            return $this->normalizePageNumber((int) $matches[1], $maxPages);
        }

        if (preg_match('/^0*(\d{1,3})$/', $stem, $matches)) {
            return $this->normalizePageNumber((int) $matches[1], $maxPages);
        }

        $withoutBookCode = preg_replace('/^[A-Za-z]\d{2}[-_\s]+/', '', $stem);
        if (is_string($withoutBookCode) && $withoutBookCode !== $stem) {
            if (preg_match('/^0*(\d{1,3})(?:$|[^0-9])/', $withoutBookCode, $matches)) {
                return $this->normalizePageNumber((int) $matches[1], $maxPages);
            }
        }

        return null;
    }

    /**
     * Validate, store, and attach a page image on the public disk.
     */
    public function storePageImage(BsBook $book, int $pageNumber, UploadedFile $file): BsBookPage
    {
        $maxPages = max(1, (int) ($book->total_pages ?: 32));
        if ($pageNumber < 1 || $pageNumber > $maxPages) {
            throw ValidationException::withMessages([
                'page_number' => sprintf('Page number must be between 1 and %d.', $maxPages),
            ]);
        }

        $realPath = $file->getRealPath();
        $imageInfo = is_string($realPath) && $realPath !== '' ? @getimagesize($realPath) : false;
        if (! is_array($imageInfo) || empty($imageInfo[0]) || empty($imageInfo[1])) {
            throw ValidationException::withMessages([
                'image' => 'Uploaded file is not a valid image.',
            ]);
        }

        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        $fileSizeMb = round(((int) ($file->getSize() ?: 0)) / 1048576, 2);

        $rawExt = strtolower((string) ($file->extension() ?: $file->getClientOriginalExtension() ?: 'png'));
        $ext = preg_replace('/[^a-z0-9]/', '', $rawExt) ?: 'png';
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }

        $filename = sprintf('page-%02d-%s.%s', $pageNumber, bin2hex(random_bytes(4)), $ext);
        $directory = $this->bookDirectory($book->code);

        $existingPage = BsBookPage::query()
            ->where('book_id', $book->id)
            ->where('page_number', $pageNumber)
            ->first();

        $oldRelativePath = $existingPage ? $this->extractRelativeDiskPath($book->code, $existingPage->image_url) : null;

        $storedPath = Storage::disk(self::DISK)->putFileAs($directory, $file, $filename);
        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'image' => 'Failed to store uploaded image on disk.',
            ]);
        }

        $imageUrl = route('admin.book-studio.media', [
            'bookCode' => $book->code,
            'filename' => $filename,
        ], false);

        try {
            $page = DB::transaction(function () use ($book, $pageNumber, $existingPage, $imageUrl, $width, $height, $fileSizeMb): BsBookPage {
                $page = $existingPage ?? new BsBookPage([
                    'book_id' => $book->id,
                    'page_number' => $pageNumber,
                    'section_type' => BsBookPage::defaultSectionTypeForPage($pageNumber),
                    'page_title' => sprintf('Page %d', $pageNumber),
                    'page_text' => '',
                    'illustration_prompt' => '',
                    'show_page_number' => $pageNumber >= 7,
                ]);

                $page->image_url = $imageUrl;
                $page->image_width = $width;
                $page->image_height = $height;
                $page->file_size_mb = $fileSizeMb;
                $page->save();

                if ($book->status === 'draft') {
                    $book->status = 'in_progress';
                    $book->save();
                }

                return $page;
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete("{$directory}/{$filename}");
            throw $e;
        }

        if ($oldRelativePath !== null && $oldRelativePath !== "{$directory}/{$filename}") {
            Storage::disk(self::DISK)->delete($oldRelativePath);
        }

        return $page;
    }

    /**
     * Upscale a page's stored image to Lulu Direct print resolution (default 2625x2625 @ 300 DPI)
     * safely by writing a new unique file before updating the database and deleting the old file.
     *
     * @return array{status: string, page: BsBookPage}
     */
    public function upscalePageImage(BsBookPage $page, int $targetSize = BsBookPage::LULU_IDEAL_PX): array
    {
        if (! $page->hasImage()) {
            return [
                'status' => 'missing',
                'page' => $page,
            ];
        }

        $bookCode = $page->relationLoaded('book') && $page->book
            ? $page->book->code
            : BsBook::query()->whereKey($page->book_id)->value('code');

        if (! is_string($bookCode) || $bookCode === '') {
            return [
                'status' => 'missing',
                'page' => $page,
            ];
        }

        $sourcePath = $this->resolvePageDiskPath($page, $bookCode);
        if ($sourcePath === null || ! is_file($sourcePath)) {
            return [
                'status' => 'missing',
                'page' => $page,
            ];
        }

        $imageInfo = @getimagesize($sourcePath);
        if (! is_array($imageInfo) || empty($imageInfo[0]) || empty($imageInfo[1]) || empty($imageInfo[2])) {
            throw new \RuntimeException('Source image file is unreadable or corrupt.');
        }

        $srcWidth = (int) $imageInfo[0];
        $srcHeight = (int) $imageInfo[1];
        $imageType = (int) $imageInfo[2];

        if ((int) $page->image_width >= $targetSize
            && (int) $page->image_height >= $targetSize
            && $srcWidth >= $targetSize
            && $srcHeight >= $targetSize) {
            return [
                'status' => 'skipped',
                'page' => $page,
            ];
        }

        $useImagick = extension_loaded('imagick') && class_exists(\Imagick::class);
        if (! $useImagick && ! extension_loaded('gd')) {
            throw new \RuntimeException('Neither Imagick nor GD extension is available for image upscaling.');
        }

        $this->ensureImageMemoryLimit();

        $ext = $this->determineUpscaleExtension($imageType, $useImagick);
        $cropSize = min($srcWidth, $srcHeight);
        $cropX = (int) floor(($srcWidth - $cropSize) / 2);
        $cropY = (int) floor(($srcHeight - $cropSize) / 2);

        $tmpPath = tempnam(sys_get_temp_dir(), 'bs_upscale_');
        if ($tmpPath === false) {
            throw new \RuntimeException('Unable to allocate temporary file for image upscale.');
        }

        try {
            if ($useImagick) {
                $this->processUpscaleWithImagick($sourcePath, $tmpPath, $ext, $targetSize, $srcWidth, $srcHeight, $cropSize, $cropX, $cropY);
            } else {
                $this->processUpscaleWithGd($sourcePath, $tmpPath, $imageType, $ext, $targetSize, $cropSize, $cropX, $cropY);
            }

            if (! is_file($tmpPath) || filesize($tmpPath) === 0) {
                throw new \RuntimeException('Upscaled image file was not written.');
            }

            $outInfo = @getimagesize($tmpPath);
            if (! is_array($outInfo) || (int) ($outInfo[0] ?? 0) < $targetSize || (int) ($outInfo[1] ?? 0) < $targetSize) {
                throw new \RuntimeException('Upscaled image failed dimension verification.');
            }

            $outWidth = (int) $outInfo[0];
            $outHeight = (int) $outInfo[1];

            $directory = $this->bookDirectory($bookCode);
            $newFilename = sprintf('page-%02d-%s.%s', (int) $page->page_number, bin2hex(random_bytes(4)), $ext);
            $newRelativePath = $directory . '/' . $newFilename;

            $stream = fopen($tmpPath, 'rb');
            if ($stream === false) {
                throw new \RuntimeException('Unable to read temporary upscaled image.');
            }

            try {
                $stored = Storage::disk(self::DISK)->put($newRelativePath, $stream);
            } finally {
                fclose($stream);
            }

            if ($stored === false
                || ! Storage::disk(self::DISK)->exists($newRelativePath)
                || (int) Storage::disk(self::DISK)->size($newRelativePath) <= 0) {
                Storage::disk(self::DISK)->delete($newRelativePath);
                throw new \RuntimeException('Failed to persist upscaled image to storage.');
            }

            $fileSizeMb = round(((int) Storage::disk(self::DISK)->size($newRelativePath)) / 1048576, 2);
            $newImageUrl = route('admin.book-studio.media', [
                'bookCode' => $bookCode,
                'filename' => $newFilename,
            ], false);

            $oldImageUrl = $page->image_url;
            $oldRelativePath = $this->extractRelativeDiskPath($bookCode, $oldImageUrl);

            try {
                DB::transaction(function () use ($page, $newImageUrl, $outWidth, $outHeight, $fileSizeMb): void {
                    $page->image_url = $newImageUrl;
                    $page->image_width = $outWidth;
                    $page->image_height = $outHeight;
                    $page->file_size_mb = $fileSizeMb;
                    $page->save();
                });
            } catch (\Throwable $e) {
                Storage::disk(self::DISK)->delete($newRelativePath);
                throw $e;
            }

            if ($oldRelativePath !== null
                && $oldRelativePath !== $newRelativePath
                && ! BsBookPage::query()->where('book_id', $page->book_id)->where('image_url', $oldImageUrl)->exists()) {
                Storage::disk(self::DISK)->delete($oldRelativePath);
            }

            return [
                'status' => 'upscaled',
                'page' => $page->fresh() ?? $page,
            ];
        } finally {
            @unlink($tmpPath);
        }
    }

    /**
     * Remove stored image file (if present) and clear image metadata for a page.
     */
    public function deletePageImage(BsBook $book, int $pageNumber): void
    {
        $page = BsBookPage::query()
            ->where('book_id', $book->id)
            ->where('page_number', $pageNumber)
            ->first();

        if (! $page) {
            return;
        }

        $oldRelativePath = $this->extractRelativeDiskPath($book->code, $page->image_url);

        $page->image_url = null;
        $page->image_width = null;
        $page->image_height = null;
        $page->file_size_mb = null;
        $page->save();

        if ($oldRelativePath !== null) {
            Storage::disk(self::DISK)->delete($oldRelativePath);
        }
    }

    /**
     * Resolve an absolute local path on the public disk safely, guarding against traversal.
     */
    public function resolveStoredFilePath(string $bookCode, string $filename): ?string
    {
        if ($filename === '' || basename($filename) !== $filename) {
            return null;
        }

        if (! preg_match('/^[A-Za-z0-9_-]+$/', $bookCode) || ! preg_match('/^[A-Za-z0-9._-]+$/', $filename)) {
            return null;
        }

        $relativePath = $this->bookDirectory($bookCode) . '/' . $filename;
        if (! Storage::disk(self::DISK)->exists($relativePath)) {
            return null;
        }

        return Storage::disk(self::DISK)->path($relativePath);
    }

    /**
     * Resolve the local disk path for an existing page's image_url.
     */
    public function resolvePageDiskPath(BsBookPage $page, ?string $bookCode = null): ?string
    {
        if (empty($page->image_url)) {
            return null;
        }

        $path = parse_url((string) $page->image_url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return null;
        }

        $filename = basename($path);
        if ($filename === '' || $filename === '.' || $filename === '..') {
            return null;
        }

        $resolvedBookCode = $bookCode;
        if ($resolvedBookCode === null) {
            $resolvedBookCode = $page->relationLoaded('book') && $page->book
                ? $page->book->code
                : BsBook::query()->whereKey($page->book_id)->value('code');
        }

        if (! is_string($resolvedBookCode) || $resolvedBookCode === '') {
            return null;
        }

        return $this->resolveStoredFilePath($resolvedBookCode, $filename);
    }

    public function extractRelativeDiskPathForBook(string $bookCode, ?string $imageUrl): ?string
    {
        return $this->extractRelativeDiskPath($bookCode, $imageUrl);
    }

    public function deleteStoredRelativePath(?string $relativePath): void
    {
        if ($relativePath !== null) {
            Storage::disk(self::DISK)->delete($relativePath);
        }
    }

    private function bookDirectory(string $bookCode): string
    {
        return self::BASE_DIR . '/' . $bookCode;
    }

    private function extractRelativeDiskPath(string $bookCode, ?string $imageUrl): ?string
    {
        if (empty($imageUrl)) {
            return null;
        }

        $path = parse_url($imageUrl, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return null;
        }

        $filename = basename($path);
        if ($filename === '' || basename($filename) !== $filename) {
            return null;
        }

        if (! preg_match('/^[A-Za-z0-9_-]+$/', $bookCode) || ! preg_match('/^[A-Za-z0-9._-]+$/', $filename)) {
            return null;
        }

        return $this->bookDirectory($bookCode) . '/' . $filename;
    }

    private function determineUpscaleExtension(int $imageType, bool $useImagick): string
    {
        if ($imageType === IMAGETYPE_JPEG) {
            return 'jpg';
        }

        if ($imageType === IMAGETYPE_WEBP) {
            if ($useImagick || function_exists('imagewebp')) {
                return 'webp';
            }

            return 'png';
        }

        return 'png';
    }

    private function processUpscaleWithImagick(
        string $sourcePath,
        string $destPath,
        string $ext,
        int $targetSize,
        int $srcWidth,
        int $srcHeight,
        int $cropSize,
        int $cropX,
        int $cropY
    ): void {
        $imagick = new \Imagick($sourcePath);
        try {
            if ($srcWidth !== $srcHeight) {
                $imagick->cropImage($cropSize, $cropSize, $cropX, $cropY);
                $imagick->setImagePage(0, 0, 0, 0);
            }

            $imagick->resizeImage($targetSize, $targetSize, \Imagick::FILTER_LANCZOS, 1.0);
            $imagick->unsharpMaskImage(0, 0.6, 0.8, 0.05);
            $imagick->setImageUnits(\Imagick::RESOLUTION_PIXELSPERINCH);
            $imagick->setImageResolution(300, 300);

            if ($ext === 'jpg') {
                $imagick->setImageFormat('jpeg');
                $imagick->setImageCompressionQuality(95);
            } elseif ($ext === 'webp') {
                $imagick->setImageFormat('webp');
                $imagick->setImageCompressionQuality(95);
            } else {
                $imagick->setImageFormat('png');
            }

            if (! $imagick->writeImage($destPath)) {
                throw new \RuntimeException('Imagick failed to write upscaled image.');
            }
        } finally {
            $imagick->clear();
            $imagick->destroy();
        }
    }

    private function processUpscaleWithGd(
        string $sourcePath,
        string $destPath,
        int $imageType,
        string $ext,
        int $targetSize,
        int $cropSize,
        int $cropX,
        int $cropY
    ): void {
        $src = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if (! $src) {
            throw new \RuntimeException('GD could not decode source image.');
        }

        $dst = imagecreatetruecolor($targetSize, $targetSize);
        if (! $dst) {
            imagedestroy($src);
            throw new \RuntimeException('GD failed to allocate target canvas.');
        }

        try {
            if ($ext === 'png' || $ext === 'webp') {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 255, 253, 246, 127);
                imagefilledrectangle($dst, 0, 0, $targetSize - 1, $targetSize - 1, $transparent);
            }

            if (! imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $targetSize, $targetSize, $cropSize, $cropSize)) {
                throw new \RuntimeException('GD failed to resample image.');
            }

            // Free source buffer immediately before convolution to minimize peak GD memory
            imagedestroy($src);
            $src = null;

            if (! $this->pngHasAlphaChannel($sourcePath, $imageType)) {
                @imageconvolution($dst, [
                    [0.0, -0.4, 0.0],
                    [-0.4, 2.6, -0.4],
                    [0.0, -0.4, 0.0],
                ], 1.0, 0.0);
            }

            if (function_exists('imageresolution')) {
                @imageresolution($dst, 300, 300);
            }

            $written = match ($ext) {
                'jpg' => imagejpeg($dst, $destPath, 95),
                'webp' => function_exists('imagewebp') ? imagewebp($dst, $destPath, 95) : imagepng($dst, $destPath, 6),
                default => imagepng($dst, $destPath, 6),
            };

            if (! $written) {
                throw new \RuntimeException('GD failed to encode upscaled image.');
            }
        } finally {
            if ($src) {
                imagedestroy($src);
            }
            imagedestroy($dst);
        }
    }

    private function ensureImageMemoryLimit(): void
    {
        $raw = trim((string) ini_get('memory_limit'));
        if ($raw === '' || $raw === '-1') {
            return;
        }

        $unit = strtolower(substr($raw, -1));
        $bytes = (int) $raw;
        if ($unit === 'g') {
            $bytes *= 1024 * 1024 * 1024;
        } elseif ($unit === 'm') {
            $bytes *= 1024 * 1024;
        } elseif ($unit === 'k') {
            $bytes *= 1024;
        }

        if ($bytes > 0 && $bytes < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }
    }

    private function pngHasAlphaChannel(string $path, int $imageType): bool
    {
        if ($imageType !== IMAGETYPE_PNG) {
            return false;
        }

        $fh = @fopen($path, 'rb');
        if (! $fh) {
            return false;
        }

        $header = fread($fh, 26);
        fclose($fh);

        if (! is_string($header) || strlen($header) < 26) {
            return false;
        }

        // PNG IHDR color type is at byte offset 25: 4 = grayscale+alpha, 6 = RGBA
        $colorType = ord($header[25]);

        return $colorType === 4 || $colorType === 6;
    }

    private function normalizePageNumber(int $number, int $maxPages = 32): ?int
    {
        return ($number >= 1 && $number <= $maxPages) ? $number : null;
    }
}
