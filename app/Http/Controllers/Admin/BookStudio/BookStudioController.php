<?php

namespace App\Http\Controllers\Admin\BookStudio;

use App\Http\Controllers\Controller;
use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsBookPage;
use App\Services\BookStudio\BookJsonImportService;
use App\Services\BookStudio\BookPageImageService;
use App\Services\BookStudio\LuluPdfExportService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookStudioController extends Controller
{
    public function index(Request $request): View
    {
        $selectedSeries = trim((string) $request->query('series', ''));
        $selectedStatus = trim((string) $request->query('status', ''));

        $allBooks = $this->orderedBooksQuery()->with('pages')->get();

        $allBooks->each(function (BsBook $book): void {
            $book->setAttribute(
                'uploaded_pages_count',
                $book->pages->filter(fn (BsBookPage $page): bool => $page->hasImage())->count()
            );
            $book->setAttribute(
                'print_ready_pages_count',
                $book->pages->filter(fn (BsBookPage $page): bool => $page->isPrintReady())->count()
            );
            $book->setAttribute(
                'authored_pages_count',
                $book->pages->filter(function (BsBookPage $page): bool {
                    return trim((string) $page->page_title) !== ''
                        || trim((string) $page->page_text) !== ''
                        || trim((string) $page->illustration_prompt) !== '';
                })->count()
            );
        });

        $books = $allBooks->filter(function (BsBook $book) use ($selectedSeries, $selectedStatus): bool {
            if ($selectedSeries !== '' && $book->series !== $selectedSeries) {
                return false;
            }
            if ($selectedStatus !== '' && $book->status !== $selectedStatus) {
                return false;
            }

            return true;
        })->values();

        $stats = [
            'total_books' => $allBooks->count(),
            'total_pages_target' => $allBooks->sum(fn (BsBook $book): int => (int) ($book->total_pages ?: 32)),
            'uploaded_pages' => $allBooks->sum(fn (BsBook $book): int => (int) $book->getAttribute('uploaded_pages_count')),
            'print_ready_pages' => $allBooks->sum(fn (BsBook $book): int => (int) $book->getAttribute('print_ready_pages_count')),
            'ready_or_published_books' => $allBooks->whereIn('status', ['ready_for_lulu', 'published'])->count(),
            'in_progress_books' => $allBooks->where('status', 'in_progress')->count(),
        ];

        $defaultStudioBook = $this->resolveDefaultStudioBook($allBooks);

        return view('admin.book-studio.index', [
            'books' => $books,
            'allBooks' => $allBooks,
            'seriesList' => BsBook::SERIES_LIST,
            'statuses' => BsBook::STATUSES,
            'stats' => $stats,
            'defaultStudioBook' => $defaultStudioBook,
            'selectedSeries' => $selectedSeries,
            'selectedStatus' => $selectedStatus,
        ]);
    }

    public function pricing(): View
    {
        $allBooks = $this->orderedBooksQuery()->get();
        $defaultStudioBook = $this->resolveDefaultStudioBook($allBooks);

        $luluSpecs = [
            'trim_size' => '8.5" × 8.5"',
            'trim_size_code' => '8.5x8.5',
            'bleed_size' => '8.75" × 8.75"',
            'bleed_size_code' => '8.75x8.75',
            'ideal_px' => BsBookPage::LULU_IDEAL_PX,
            'min_px' => BsBookPage::LULU_MIN_PRINT_READY_PX,
            'dpi' => 300,
            'page_count' => 32,
            'standard_color_cost' => 4.00,
            'standard_bw_cost' => 2.15,
            'paper_color' => '80# Coated White',
            'paper_bw' => '60# Uncoated White',
        ];

        $comboPresets = [
            [
                'key' => 'single',
                'name' => 'Single Storybook',
                'description' => '1× Standard Color (32p)',
                'price_usd' => 14.99,
                'color_qty' => 1,
                'bw_qty' => 0,
                'print_cost_usd' => 4.00,
            ],
            [
                'key' => 'trio',
                'name' => 'Trio Pack',
                'description' => '3× Standard Color (32p)',
                'price_usd' => 39.99,
                'color_qty' => 3,
                'bw_qty' => 0,
                'print_cost_usd' => 12.00,
            ],
            [
                'key' => 'collection',
                'name' => 'Series Collection',
                'description' => '5× Standard Color (Full Series)',
                'price_usd' => 59.99,
                'color_qty' => 5,
                'bw_qty' => 0,
                'print_cost_usd' => 20.00,
            ],
            [
                'key' => 'chest',
                'name' => 'Complete Chest / Baú Completo',
                'description' => '10× Standard Color + 2× Standard B&W Coloring',
                'price_usd' => 109.99,
                'color_qty' => 10,
                'bw_qty' => 2,
                'print_cost_usd' => 44.30,
            ],
        ];

        return view('admin.book-studio.pricing', [
            'luluSpecs' => $luluSpecs,
            'comboPresets' => $comboPresets,
            'defaultStudioBook' => $defaultStudioBook,
        ]);
    }

    public function media(string $bookCode, string $filename, BookPageImageService $imageService): BinaryFileResponse
    {
        $path = $imageService->resolveStoredFilePath($bookCode, $filename);
        if ($path === null) {
            abort(404);
        }

        return response()->file($path, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function show(BsBook $book): View
    {
        $book->load('pages');
        $totalPages = max(1, (int) ($book->total_pages ?: 32));
        $persistedByNumber = $book->pages->keyBy('page_number');

        $pagesByNumber = [];
        for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++) {
            $pagesByNumber[$pageNumber] = $persistedByNumber->get($pageNumber) ?? new BsBookPage([
                'book_id' => $book->id,
                'page_number' => $pageNumber,
                'section_type' => BsBookPage::defaultSectionTypeForPage($pageNumber),
                'page_title' => sprintf('Page %d', $pageNumber),
                'page_text' => '',
                'illustration_prompt' => '',
                'show_page_number' => $pageNumber >= 7,
            ]);
        }

        $pagesCollection = collect($pagesByNumber);
        $uploadedCount = $pagesCollection->filter(fn (BsBookPage $page): bool => $page->hasImage())->count();
        $printReadyCount = $pagesCollection->filter(fn (BsBookPage $page): bool => $page->isPrintReady())->count();
        $lowResCount = $pagesCollection->filter(fn (BsBookPage $page): bool => $page->hasImage() && ! $page->isPrintReady())->count();
        $needsUpscaleCount = $pagesCollection->filter(fn (BsBookPage $page): bool => $page->needsUpscale())->count();

        $stats = [
            'total_pages' => $totalPages,
            'persisted_count' => $book->pages->count(),
            'uploaded_count' => $uploadedCount,
            'print_ready_count' => $printReadyCount,
            'low_res_count' => $lowResCount,
            'needs_upscale_count' => $needsUpscaleCount,
            'missing_image_count' => $totalPages - $uploadedCount,
        ];

        $exportPayloadData = [
            'book_code' => $book->code,
            'title' => $book->title,
            'subtitle' => $book->subtitle,
            'bible_reference' => $book->bible_reference,
            'pages' => $pagesCollection->map(fn (BsBookPage $page): array => [
                'page_number' => (int) $page->page_number,
                'section_type' => (string) $page->section_type,
                'page_title' => (string) $page->page_title,
                'page_text' => (string) $page->page_text,
                'illustration_prompt' => (string) $page->illustration_prompt,
                'show_page_number' => (bool) $page->show_page_number,
            ])->values()->all(),
        ];

        $exportJsonPayload = (string) json_encode(
            $exportPayloadData,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $allBooks = $this->orderedBooksQuery()->get();
        $defaultStudioBook = $this->resolveDefaultStudioBook($allBooks);

        return view('admin.book-studio.show', [
            'book' => $book,
            'currentBook' => $book,
            'defaultStudioBook' => $defaultStudioBook,
            'allBooks' => $allBooks,
            'pagesByNumber' => $pagesByNumber,
            'stats' => $stats,
            'exportJsonPayload' => $exportJsonPayload,
            'statuses' => BsBook::STATUSES,
            'sectionLabels' => BsBookPage::SECTION_LABELS,
        ]);
    }

    public function updateStatus(Request $request, BsBook $book): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(BsBook::STATUSES))],
        ]);

        $book->status = $validated['status'];
        $book->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $book->status,
                'status_label' => $book->statusLabel(),
            ]);
        }

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', sprintf('Book %s status updated to %s.', $book->code, $book->statusLabel()));
    }

    public function initializePages(Request $request, BsBook $book): RedirectResponse|JsonResponse
    {
        $result = DB::transaction(function () use ($book): array {
            $lockedBook = BsBook::query()->lockForUpdate()->findOrFail($book->id);

            return $this->ensurePagesInitialized($lockedBook);
        });

        $created = $result['created_count'];

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'created_count' => $created,
            ]);
        }

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', sprintf('Initialized %d missing page slot(s) for %s.', $created, $book->code));
    }

    public function insertPage(Request $request, BsBook $book): RedirectResponse|JsonResponse
    {
        $maxPosition = max(1, (int) ($book->total_pages ?: 32)) + 1;
        $validated = $request->validate([
            'position' => ['required', 'integer', 'min:1', 'max:' . $maxPosition],
        ]);

        $position = (int) $validated['position'];

        $updatedTotal = DB::transaction(function () use ($book, $position): int {
            $lockedBook = BsBook::query()->lockForUpdate()->findOrFail($book->id);
            $init = $this->ensurePagesInitialized($lockedBook);
            $totalPages = $init['total_pages'];

            if ($position > $totalPages + 1) {
                throw ValidationException::withMessages([
                    'position' => sprintf('Position must be between 1 and %d.', $totalPages + 1),
                ]);
            }

            $pagesToShift = BsBookPage::query()
                ->where('book_id', $lockedBook->id)
                ->where('page_number', '>=', $position)
                ->orderByDesc('page_number')
                ->get();

            foreach ($pagesToShift as $page) {
                $newNumber = (int) $page->page_number + 1;
                $page->page_number = $newNumber;
                $page->page_title = BsBookPage::renumberPageTitle((string) $page->page_title, $newNumber);
                $page->save();
            }

            BsBookPage::query()->create([
                'book_id' => $lockedBook->id,
                'page_number' => $position,
                'section_type' => BsBookPage::defaultSectionTypeForPage($position),
                'page_title' => sprintf('Page %d', $position),
                'page_text' => '',
                'illustration_prompt' => '',
                'show_page_number' => $position >= 7,
                'image_url' => null,
            ]);

            $lockedBook->total_pages = $totalPages + 1;
            if ($lockedBook->status === 'draft') {
                $lockedBook->status = 'in_progress';
            }
            $lockedBook->save();

            return (int) $lockedBook->total_pages;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'page_number' => $position,
                'total_pages' => $updatedTotal,
            ]);
        }

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', sprintf('Blank page inserted at position %d. Book now has %d pages.', $position, $updatedTotal));
    }

    public function movePage(Request $request, BsBook $book, int $pageNumber): RedirectResponse|JsonResponse
    {
        $this->assertValidPageNumber($book, $pageNumber);

        $validated = $request->validate([
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ]);

        $direction = $validated['direction'];

        $result = DB::transaction(function () use ($book, $pageNumber, $direction): array {
            $lockedBook = BsBook::query()->lockForUpdate()->findOrFail($book->id);
            $init = $this->ensurePagesInitialized($lockedBook);
            $totalPages = $init['total_pages'];

            $targetNumber = $direction === 'up' ? $pageNumber - 1 : $pageNumber + 1;
            if ($targetNumber < 1 || $targetNumber > $totalPages) {
                throw ValidationException::withMessages([
                    'direction' => 'Cannot move page beyond book boundaries.',
                ]);
            }

            $currentPage = BsBookPage::query()
                ->where('book_id', $lockedBook->id)
                ->where('page_number', $pageNumber)
                ->firstOrFail();

            $targetPage = BsBookPage::query()
                ->where('book_id', $lockedBook->id)
                ->where('page_number', $targetNumber)
                ->firstOrFail();

            $tempNumber = max(10000, $totalPages + 1000);

            $currentPage->page_number = $tempNumber;
            $currentPage->save();

            $targetPage->page_number = $pageNumber;
            $targetPage->page_title = BsBookPage::renumberPageTitle((string) $targetPage->page_title, $pageNumber);
            $targetPage->save();

            $currentPage->page_number = $targetNumber;
            $currentPage->page_title = BsBookPage::renumberPageTitle((string) $currentPage->page_title, $targetNumber);
            $currentPage->save();

            if ($lockedBook->status === 'draft') {
                $lockedBook->status = 'in_progress';
                $lockedBook->save();
            }

            return [
                'from_page' => $pageNumber,
                'to_page' => $targetNumber,
                'total_pages' => $totalPages,
            ];
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'from_page' => $result['from_page'],
                'to_page' => $result['to_page'],
                'total_pages' => $result['total_pages'],
            ]);
        }

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', sprintf('Moved Page %d to Page %d.', $result['from_page'], $result['to_page']));
    }

    public function destroyPage(
        Request $request,
        BsBook $book,
        int $pageNumber,
        BookPageImageService $imageService
    ): RedirectResponse|JsonResponse {
        $this->assertValidPageNumber($book, $pageNumber);

        $deletedImageUrl = null;
        $relativePathToDelete = null;

        $updatedTotal = DB::transaction(function () use ($book, $pageNumber, $imageService, &$deletedImageUrl, &$relativePathToDelete): int {
            $lockedBook = BsBook::query()->lockForUpdate()->findOrFail($book->id);
            $init = $this->ensurePagesInitialized($lockedBook);
            $totalPages = $init['total_pages'];

            if ($totalPages <= 1) {
                throw ValidationException::withMessages([
                    'page_number' => 'Cannot delete the last remaining page of the book.',
                ]);
            }

            $pageToDelete = BsBookPage::query()
                ->where('book_id', $lockedBook->id)
                ->where('page_number', $pageNumber)
                ->firstOrFail();

            $deletedImageUrl = $pageToDelete->image_url;
            $relativePathToDelete = $imageService->extractRelativeDiskPathForBook($lockedBook->code, $deletedImageUrl);

            $pageToDelete->delete();

            $pagesToShift = BsBookPage::query()
                ->where('book_id', $lockedBook->id)
                ->where('page_number', '>', $pageNumber)
                ->orderBy('page_number')
                ->get();

            foreach ($pagesToShift as $page) {
                $newNumber = (int) $page->page_number - 1;
                $page->page_number = $newNumber;
                $page->page_title = BsBookPage::renumberPageTitle((string) $page->page_title, $newNumber);
                $page->save();
            }

            $lockedBook->total_pages = max(1, $totalPages - 1);
            $lockedBook->save();

            return (int) $lockedBook->total_pages;
        });

        if ($relativePathToDelete !== null
            && ! BsBookPage::query()->where('book_id', $book->id)->where('image_url', $deletedImageUrl)->exists()) {
            $imageService->deleteStoredRelativePath($relativePathToDelete);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'deleted_page' => $pageNumber,
                'total_pages' => $updatedTotal,
            ]);
        }

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', sprintf('Deleted Page %d and renumbered remaining pages (%d total).', $pageNumber, $updatedTotal));
    }

    public function importJson(Request $request, BsBook $book, BookJsonImportService $importService): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'payload' => ['required', 'string'],
        ]);

        $result = $importService->import($book, $validated['payload']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'imported_count' => $result['imported_count'],
            ]);
        }

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', sprintf('Imported %d page(s) into %s (existing images preserved).', $result['imported_count'], $book->code));
    }

    public function batchUpload(Request $request, BsBook $book, BookPageImageService $imageService): RedirectResponse|JsonResponse
    {
        $maxPages = max(1, (int) ($book->total_pages ?: 32));

        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:' . max(32, $maxPages)],
            'files.*' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:25600'],
        ]);

        $uploaded = [];
        $skipped = [];

        foreach ($request->file('files', []) as $file) {
            $originalName = $file->getClientOriginalName();
            $pageNumber = $imageService->extractPageNumberFromFilename($originalName, $maxPages);

            if ($pageNumber === null) {
                $skipped[] = $originalName;
                continue;
            }

            $page = $imageService->storePageImage($book, $pageNumber, $file);
            $uploaded[] = [
                'filename' => $originalName,
                'page_number' => $page->page_number,
                'image_url' => $page->image_url,
                'image_width' => $page->image_width,
                'image_height' => $page->image_height,
                'file_size_mb' => (float) $page->file_size_mb,
                'is_print_ready' => $page->isPrintReady(),
            ];
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'uploaded_count' => count($uploaded),
                'uploaded' => $uploaded,
                'skipped' => $skipped,
            ]);
        }

        $redirect = redirect()->route('admin.book-studio.show', $book->code);
        if (count($uploaded) > 0) {
            $redirect->with('flash_success', sprintf('Uploaded %d page image(s) for %s.', count($uploaded), $book->code));
        }
        if (count($skipped) > 0) {
            $redirect->with('flash_warning', 'Skipped unmatched filename(s): ' . implode(', ', $skipped));
        }

        return $redirect;
    }

    public function exportPdf(BsBook $book, LuluPdfExportService $pdfService): Response
    {
        $pdfBinary = $pdfService->generate($book);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $pdfService->filename($book)),
            'Content-Length' => (string) strlen($pdfBinary),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function updatePage(Request $request, BsBook $book, int $pageNumber): RedirectResponse|JsonResponse
    {
        $this->assertValidPageNumber($book, $pageNumber);

        $validated = $request->validate([
            'section_type' => ['required', 'string', Rule::in(array_keys(BsBookPage::SECTION_LABELS))],
            'page_title' => ['required', 'string', 'max:255'],
            'page_text' => ['nullable', 'string'],
            'illustration_prompt' => ['nullable', 'string'],
            'show_page_number' => ['nullable', 'boolean'],
        ]);

        $page = DB::transaction(function () use ($request, $book, $pageNumber, $validated): BsBookPage {
            $page = BsBookPage::query()->updateOrCreate(
                [
                    'book_id' => $book->id,
                    'page_number' => $pageNumber,
                ],
                [
                    'section_type' => $validated['section_type'],
                    'page_title' => trim($validated['page_title']),
                    'page_text' => (string) ($validated['page_text'] ?? ''),
                    'illustration_prompt' => (string) ($validated['illustration_prompt'] ?? ''),
                    'show_page_number' => $request->boolean('show_page_number'),
                ]
            );

            if ($book->status === 'draft') {
                $book->status = 'in_progress';
                $book->save();
            }

            return $page;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'page' => [
                    'page_number' => $page->page_number,
                    'section_type' => $page->section_type,
                    'section_label' => $page->sectionLabel(),
                    'page_title' => $page->page_title,
                    'page_text' => $page->page_text,
                    'illustration_prompt' => $page->illustration_prompt,
                    'show_page_number' => (bool) $page->show_page_number,
                    'formatted_prompt' => $page->formattedCopyPrompt(),
                ],
            ]);
        }

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', sprintf('Page %d updated.', $pageNumber));
    }

    public function uploadPageImage(
        Request $request,
        BsBook $book,
        int $pageNumber,
        BookPageImageService $imageService
    ): RedirectResponse|JsonResponse {
        $this->assertValidPageNumber($book, $pageNumber);

        $fileKey = $request->hasFile('file') && ! $request->hasFile('image') ? 'file' : 'image';
        $request->validate([
            $fileKey => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:25600'],
        ]);

        $page = $imageService->storePageImage($book, $pageNumber, $request->file($fileKey));
        $book->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'page' => [
                    'page_number' => $page->page_number,
                    'image_url' => $page->image_url,
                    'image_width' => $page->image_width,
                    'image_height' => $page->image_height,
                    'file_size_mb' => $page->file_size_mb !== null ? (float) $page->file_size_mb : null,
                    'is_print_ready' => $page->isPrintReady(),
                    'needs_upscale' => $page->needsUpscale(),
                    'has_image' => $page->hasImage(),
                ],
                'book_status' => $book->status,
                'book_status_label' => $book->statusLabel(),
            ]);
        }

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', sprintf('Page %d image uploaded (%dx%dpx).', $pageNumber, $page->image_width, $page->image_height));
    }

    public function upscalePage(
        Request $request,
        BsBook $book,
        int $pageNumber,
        BookPageImageService $imageService
    ): RedirectResponse|JsonResponse {
        $this->assertValidPageNumber($book, $pageNumber);

        $page = BsBookPage::query()
            ->where('book_id', $book->id)
            ->where('page_number', $pageNumber)
            ->first();

        if (! $page || ! $page->hasImage()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'status' => 'missing',
                    'message' => sprintf('No image uploaded for Page %d.', $pageNumber),
                ], 422);
            }

            return redirect()
                ->route('admin.book-studio.show', $book->code)
                ->with('flash_warning', sprintf('No image uploaded for Page %d.', $pageNumber));
        }

        $result = $imageService->upscalePageImage($page, BsBookPage::LULU_IDEAL_PX);
        /** @var BsBookPage $updated */
        $updated = $result['page'];

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $result['status'],
                'page' => [
                    'page_number' => $updated->page_number,
                    'image_url' => $updated->image_url,
                    'image_width' => $updated->image_width,
                    'image_height' => $updated->image_height,
                    'file_size_mb' => $updated->file_size_mb !== null ? (float) $updated->file_size_mb : null,
                    'is_print_ready' => $updated->isPrintReady(),
                    'needs_upscale' => $updated->needsUpscale(),
                    'has_image' => $updated->hasImage(),
                ],
            ]);
        }

        $message = $result['status'] === 'skipped'
            ? sprintf('Page %d is already at high resolution (%dx%dpx).', $pageNumber, $updated->image_width, $updated->image_height)
            : sprintf('Page %d upscaled to %dx%dpx (300 DPI ready).', $pageNumber, $updated->image_width, $updated->image_height);

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', $message);
    }

    public function upscaleAllLowRes(
        Request $request,
        BsBook $book,
        BookPageImageService $imageService
    ): RedirectResponse|JsonResponse {
        @set_time_limit(300);

        $pages = BsBookPage::query()
            ->where('book_id', $book->id)
            ->whereNotNull('image_url')
            ->orderBy('page_number')
            ->get();

        $upscaledCount = 0;
        $skippedCount = 0;
        $errors = [];
        $processedPages = [];

        foreach ($pages as $page) {
            try {
                $res = $imageService->upscalePageImage($page, BsBookPage::LULU_IDEAL_PX);
                $updated = $res['page'];

                if ($res['status'] === 'upscaled') {
                    $upscaledCount++;
                    $processedPages[] = [
                        'page_number' => $updated->page_number,
                        'image_url' => $updated->image_url,
                        'image_width' => $updated->image_width,
                        'image_height' => $updated->image_height,
                        'file_size_mb' => $updated->file_size_mb !== null ? (float) $updated->file_size_mb : null,
                        'is_print_ready' => $updated->isPrintReady(),
                        'needs_upscale' => $updated->needsUpscale(),
                    ];
                } elseif ($res['status'] === 'skipped') {
                    $skippedCount++;
                }
            } catch (\Throwable $e) {
                $errors[] = sprintf('Page %d: %s', (int) $page->page_number, $e->getMessage());
            }
        }

        $summary = sprintf(
            '%d página(s) otimizada(s) para 2625×2625px, %d já estavam em alta resolução, %d erro(s).',
            $upscaledCount,
            $skippedCount,
            count($errors)
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => count($errors) === 0,
                'upscaled_count' => $upscaledCount,
                'skipped_count' => $skippedCount,
                'error_count' => count($errors),
                'errors' => $errors,
                'message' => $summary,
                'pages' => $processedPages,
            ]);
        }

        $redirect = redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', $summary);

        if (count($errors) > 0) {
            $redirect->with('flash_warning', implode(' | ', $errors));
        }

        return $redirect;
    }

    public function deletePageImage(
        Request $request,
        BsBook $book,
        int $pageNumber,
        BookPageImageService $imageService
    ): RedirectResponse|JsonResponse {
        $this->assertValidPageNumber($book, $pageNumber);

        $imageService->deletePageImage($book, $pageNumber);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'page_number' => $pageNumber,
            ]);
        }

        return redirect()
            ->route('admin.book-studio.show', $book->code)
            ->with('flash_success', sprintf('Page %d image removed.', $pageNumber));
    }

    /**
     * Ensure all 1..total_pages slots exist in bs_book_pages before mutating order.
     *
     * @return array{total_pages: int, created_count: int}
     */
    private function ensurePagesInitialized(BsBook $book): array
    {
        $maxExisting = (int) BsBookPage::query()
            ->where('book_id', $book->id)
            ->max('page_number');

        $totalPages = max(1, (int) ($book->total_pages ?: 32), $maxExisting);

        $existingNumbers = BsBookPage::query()
            ->where('book_id', $book->id)
            ->pluck('page_number')
            ->all();

        $existingMap = array_flip($existingNumbers);
        $created = 0;

        for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++) {
            if (isset($existingMap[$pageNumber])) {
                continue;
            }

            BsBookPage::query()->create([
                'book_id' => $book->id,
                'page_number' => $pageNumber,
                'section_type' => BsBookPage::defaultSectionTypeForPage($pageNumber),
                'page_title' => sprintf('Page %d', $pageNumber),
                'page_text' => '',
                'illustration_prompt' => '',
                'show_page_number' => $pageNumber >= 7,
            ]);
            $created++;
        }

        if ((int) $book->total_pages !== $totalPages) {
            $book->total_pages = $totalPages;
            $book->save();
        }

        return [
            'total_pages' => $totalPages,
            'created_count' => $created,
        ];
    }

    private function assertValidPageNumber(BsBook $book, int $pageNumber): void
    {
        $maxPages = max(1, (int) ($book->total_pages ?: 32));
        if ($pageNumber < 1 || $pageNumber > $maxPages) {
            abort(404);
        }
    }

    private function orderedBooksQuery()
    {
        return BsBook::query()->orderByRaw("CASE WHEN code LIKE 'L%' THEN 0 ELSE 1 END, code ASC");
    }

    /**
     * @param  EloquentCollection<int, BsBook>  $books
     */
    private function resolveDefaultStudioBook(EloquentCollection $books): ?BsBook
    {
        return $books->firstWhere('code', 'L01') ?? $books->first();
    }
}
