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

    private function normalizePageNumber(int $number, int $maxPages = 32): ?int
    {
        return ($number >= 1 && $number <= $maxPages) ? $number : null;
    }
}
