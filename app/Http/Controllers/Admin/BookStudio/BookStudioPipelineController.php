<?php

namespace App\Http\Controllers\Admin\BookStudio;

use App\Http\Controllers\Controller;
use App\Models\BookStudio\BsArcReviewer;
use App\Models\BookStudio\BsBook;
use App\Models\BookStudio\BsOutreachPartner;
use App\Models\BookStudio\BsPipeline;
use App\Models\BookStudio\BsPipelineChecklistItem;
use App\Services\BookStudio\BookStudioPipelineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookStudioPipelineController extends Controller
{
    public function index(BookStudioPipelineService $pipelineService): RedirectResponse
    {
        $pipeline = $pipelineService->ensureDefaultPipeline();

        return redirect()->route('admin.book-studio.pipeline.show', $pipeline->slug);
    }

    public function show(Request $request, BsPipeline $pipeline, BookStudioPipelineService $pipelineService): View
    {
        $pipelineService->syncChecklistItems($pipeline);
        $pipeline->load(['checklistItems', 'arcReviewers', 'outreachPartners']);

        $allBooks = BsBook::query()
            ->orderByRaw("CASE WHEN code LIKE 'L%' THEN 0 ELSE 1 END, code ASC")
            ->get();

        $allPipelines = BsPipeline::query()->orderBy('id')->get();
        $pipelineBooks = $pipelineService->resolvePipelineBooks($pipeline);
        $linkedBookCodes = $pipelineBooks->pluck('code')->all();
        $availableBooks = $allBooks->reject(
            fn (BsBook $b): bool => in_array($b->code, $linkedBookCodes, true)
        )->values();
        $summary = $pipelineService->computeSummary($pipeline);
        $launchPhases = $pipelineService->computeLaunchPhases($pipeline->launch_target_date);
        $pricingConfig = $pipelineService->mergedPricingConfig($pipeline);
        $defaultPricingConfig = $pipelineService->defaultPricingConfig();
        $adsConfig = $pipelineService->mergedAdsConfig($pipeline);

        $requestedStage = (int) $request->query('stage', $pipeline->active_stage ?: $summary['current_stage']);
        $activeStage = ($requestedStage >= 1 && $requestedStage <= 7) ? $requestedStage : 1;

        $itemsByStage = $pipeline->checklistItems->groupBy('stage_number');
        $defaultStudioBook = $allBooks->firstWhere('code', 'L01') ?? $allBooks->first();

        return view('admin.book-studio.pipeline.show', [
            'pipeline' => $pipeline,
            'allPipelines' => $allPipelines,
            'allBooks' => $allBooks,
            'pipelineBooks' => $pipelineBooks,
            'linkedBookCodes' => $linkedBookCodes,
            'availableBooks' => $availableBooks,
            'summary' => $summary,
            'launchPhases' => $launchPhases,
            'pricingConfig' => $pricingConfig,
            'defaultPricingConfig' => $defaultPricingConfig,
            'adsConfig' => $adsConfig,
            'itemsByStage' => $itemsByStage,
            'activeStage' => $activeStage,
            'defaultStudioBook' => $defaultStudioBook,
            'partnerTypes' => BsOutreachPartner::TYPES,
            'contactStatuses' => BsOutreachPartner::CONTACT_STATUSES,
            'gstThresholdCad' => BookStudioPipelineService::GST_THRESHOLD_CAD,
        ]);
    }

    public function store(Request $request, BookStudioPipelineService $pipelineService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'scope_type' => ['required', 'string', Rule::in(array_keys(BsPipeline::SCOPE_TYPES))],
            'book_id' => ['nullable', 'integer', 'exists:bs_books,id'],
            'book_codes' => ['nullable', 'array'],
            'book_codes.*' => ['string', 'exists:bs_books,code'],
            'launch_target_date' => ['nullable', 'date'],
        ]);

        $scopeType = $validated['scope_type'];
        $bookId = isset($validated['book_id']) ? (int) $validated['book_id'] : null;
        $bookCodes = $validated['book_codes'] ?? [];

        if ($scopeType === 'book') {
            if ($bookId !== null) {
                $book = BsBook::query()->find($bookId);
                $bookCodes = $book ? [$book->code] : [];
            } elseif (count($bookCodes) > 0) {
                $book = BsBook::query()->where('code', $bookCodes[0])->first();
                $bookId = $book?->id;
                $bookCodes = $book ? [$book->code] : [];
            }
        } elseif ($bookCodes === []) {
            $bookCodes = ['L01', 'L02', 'L03'];
        }

        $pipeline = $pipelineService->createPipeline([
            'name' => $validated['name'],
            'scope_type' => $scopeType,
            'book_id' => $bookId,
            'book_codes' => $bookCodes,
            'launch_target_date' => $validated['launch_target_date'] ?? null,
        ]);

        return redirect()
            ->route('admin.book-studio.pipeline.show', $pipeline->slug)
            ->with('flash_success', sprintf('Esteira "%s" criada com as 7 etapas.', $pipeline->name));
    }

    public function updateSettings(
        Request $request,
        BsPipeline $pipeline,
        BookStudioPipelineService $pipelineService
    ): RedirectResponse|JsonResponse {
        $validated = $request->validate([
            'launch_target_date' => ['nullable', 'date'],
            'annual_cad_revenue' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'active_stage' => ['nullable', 'integer', 'min:1', 'max:7'],
            'redirect_stage' => ['nullable', 'integer', 'min:1', 'max:7'],
            'reset_pricing' => ['nullable', 'boolean'],
            'pricing' => ['nullable', 'array'],
            'pricing.stripe_pct' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'pricing.stripe_fixed' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'pricing.kdp_paperback_cad' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'pricing.kdp_ebook_cad' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'pricing.tiers' => ['nullable', 'array'],
            'ads' => ['nullable', 'array'],
            'ads.amazon_daily_cad' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'ads.amazon_focus_book' => ['nullable', 'string', 'max:16'],
            'ads.amazon_auto_campaign_id' => ['nullable', 'string', 'max:120'],
            'ads.amazon_exact_campaign_id' => ['nullable', 'string', 'max:120'],
            'ads.amazon_asin_campaign_id' => ['nullable', 'string', 'max:120'],
            'ads.meta_daily_cad' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'ads.meta_pixel_id' => ['nullable', 'string', 'max:120'],
            'ads.meta_ca_campaign_id' => ['nullable', 'string', 'max:120'],
            'ads.meta_us_campaign_id' => ['nullable', 'string', 'max:120'],
            'ads.meta_creative_url' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->exists('launch_target_date')) {
            $pipeline->launch_target_date = $validated['launch_target_date'] ?? null;
        }

        if ($request->exists('annual_cad_revenue')) {
            $pipeline->annual_cad_revenue = round((float) ($validated['annual_cad_revenue'] ?? 0), 2);
        }

        if (isset($validated['active_stage'])) {
            $pipeline->active_stage = (int) $validated['active_stage'];
        }

        if ($request->boolean('reset_pricing')) {
            $pipeline->pricing_config_json = $pipelineService->defaultPricingConfig();
        } elseif (isset($validated['pricing']) && is_array($validated['pricing'])) {
            $currentPricing = $pipelineService->mergedPricingConfig($pipeline);
            $incoming = $validated['pricing'];

            foreach (['stripe_pct', 'stripe_fixed', 'kdp_paperback_cad', 'kdp_ebook_cad'] as $key) {
                if (array_key_exists($key, $incoming) && $incoming[$key] !== null && $incoming[$key] !== '') {
                    $currentPricing[$key] = round((float) $incoming[$key], 2);
                }
            }

            if (isset($incoming['tiers']) && is_array($incoming['tiers'])) {
                foreach ($currentPricing['tiers'] as $tierKey => $tierMeta) {
                    $inTier = $incoming['tiers'][$tierKey] ?? null;
                    if (! is_array($inTier)) {
                        continue;
                    }
                    if (array_key_exists('print_cost', $inTier) && is_numeric($inTier['print_cost'])) {
                        $currentPricing['tiers'][$tierKey]['print_cost'] = round(max(0, (float) $inTier['print_cost']), 2);
                    }
                    if (isset($inTier['prices']) && is_array($inTier['prices'])) {
                        foreach (['1', '2', '3'] as $qtyKey) {
                            if (array_key_exists($qtyKey, $inTier['prices']) && is_numeric($inTier['prices'][$qtyKey])) {
                                $currentPricing['tiers'][$tierKey]['prices'][$qtyKey] = round(max(0, (float) $inTier['prices'][$qtyKey]), 2);
                            }
                        }
                    }
                }
            }

            $pipeline->pricing_config_json = $currentPricing;
        }

        if (isset($validated['ads']) && is_array($validated['ads'])) {
            $currentAds = $pipelineService->mergedAdsConfig($pipeline);
            foreach ($validated['ads'] as $k => $v) {
                if ($k === 'amazon_daily_cad' || $k === 'meta_daily_cad') {
                    $currentAds[$k] = is_numeric($v) ? round(max(0, (float) $v), 2) : 0.0;
                } else {
                    $currentAds[$k] = trim((string) ($v ?? ''));
                }
            }
            $pipeline->ads_config_json = $currentAds;
        }

        $pipeline->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'launch_phases' => $pipelineService->computeLaunchPhases($pipeline->launch_target_date),
                'annual_cad_revenue' => (float) $pipeline->annual_cad_revenue,
                'pricing_config' => $pipelineService->mergedPricingConfig($pipeline),
                'ads_config' => $pipelineService->mergedAdsConfig($pipeline),
            ]);
        }

        $stage = (int) ($validated['redirect_stage'] ?? $pipeline->active_stage ?? 1);

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => $stage])
            ->with('flash_success', 'Configurações da esteira atualizadas.');
    }

    public function syncBooks(
        Request $request,
        BsPipeline $pipeline,
        BookStudioPipelineService $pipelineService
    ): RedirectResponse {
        $validated = $request->validate([
            'book_codes' => ['nullable', 'array'],
            'book_codes.*' => ['string', 'exists:bs_books,code'],
            'redirect_stage' => ['nullable', 'integer', 'min:1', 'max:7'],
        ]);

        $pipelineService->syncPipelineBooks($pipeline, $validated['book_codes'] ?? []);
        $stage = (int) ($validated['redirect_stage'] ?? $pipeline->active_stage ?? 1);
        $count = count($pipeline->book_codes_json ?? []);

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => $stage])
            ->with('flash_success', sprintf('Livros da esteira atualizados (%d vinculados).', $count));
    }

    public function attachBook(
        Request $request,
        BsPipeline $pipeline,
        BookStudioPipelineService $pipelineService
    ): RedirectResponse {
        $validated = $request->validate([
            'book_code' => ['required', 'string', 'exists:bs_books,code'],
            'redirect_stage' => ['nullable', 'integer', 'min:1', 'max:7'],
        ]);

        $book = BsBook::query()
            ->where('code', strtoupper(trim($validated['book_code'])))
            ->firstOrFail();

        $pipelineService->attachBookToPipeline($pipeline, $book);
        $stage = (int) ($validated['redirect_stage'] ?? $pipeline->active_stage ?? 1);

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => $stage])
            ->with('flash_success', sprintf('Livro %s adicionado à esteira.', $book->code));
    }

    public function detachBook(
        Request $request,
        BsPipeline $pipeline,
        BsBook $book,
        BookStudioPipelineService $pipelineService
    ): RedirectResponse {
        $validated = $request->validate([
            'redirect_stage' => ['nullable', 'integer', 'min:1', 'max:7'],
        ]);

        $pipelineService->detachBookFromPipeline($pipeline, $book);
        $stage = (int) ($validated['redirect_stage'] ?? $pipeline->active_stage ?? 1);

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => $stage])
            ->with('flash_success', sprintf('Livro %s removido da esteira.', $book->code));
    }

    public function updateBookIsbn(
        Request $request,
        BsPipeline $pipeline,
        BsBook $book
    ): RedirectResponse|JsonResponse {
        $validated = $request->validate([
            'isbn_paperback' => ['nullable', 'string', 'max:32'],
            'isbn_hardcover' => ['nullable', 'string', 'max:32'],
            'isbn_ebook' => ['nullable', 'string', 'max:32'],
            'kdp_asin' => ['nullable', 'string', 'max:32'],
            'lulu_sku_paperback' => ['nullable', 'string', 'max:64'],
            'lulu_sku_hardcover' => ['nullable', 'string', 'max:64'],
        ]);

        foreach (['isbn_paperback', 'isbn_hardcover', 'isbn_ebook', 'kdp_asin', 'lulu_sku_paperback', 'lulu_sku_hardcover'] as $field) {
            $value = trim((string) ($validated[$field] ?? ''));
            $book->{$field} = $value !== '' ? $value : null;
        }
        $book->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'book' => $book->only([
                    'code',
                    'isbn_paperback',
                    'isbn_hardcover',
                    'isbn_ebook',
                    'kdp_asin',
                    'lulu_sku_paperback',
                    'lulu_sku_hardcover',
                ]),
            ]);
        }

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 2])
            ->with('flash_success', sprintf('ISBNs e SKUs de %s salvos com sucesso.', $book->code));
    }

    public function updateChecklistItem(
        Request $request,
        BsPipeline $pipeline,
        BsPipelineChecklistItem $item,
        BookStudioPipelineService $pipelineService
    ): RedirectResponse|JsonResponse {
        abort_if((int) $item->pipeline_id !== (int) $pipeline->id, 404);

        $validated = $request->validate([
            'is_completed' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($request->exists('is_completed')) {
            $completed = $request->boolean('is_completed');
            $item->is_completed = $completed;
            $item->completed_at = $completed ? ($item->completed_at ?? now()) : null;
        }

        if ($request->exists('notes')) {
            $trimmed = trim((string) ($validated['notes'] ?? ''));
            $item->notes = $trimmed !== '' ? $trimmed : null;
        }

        $item->save();

        $pipeline->load(['checklistItems', 'arcReviewers', 'outreachPartners']);
        $summary = $pipelineService->computeSummary($pipeline);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'item' => [
                    'id' => $item->id,
                    'stage_number' => $item->stage_number,
                    'is_completed' => (bool) $item->is_completed,
                    'completed_at_formatted' => $item->completed_at?->format('d/m/Y H:i'),
                    'notes' => $item->notes,
                ],
                'summary' => $summary,
            ]);
        }

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => $item->stage_number])
            ->with('flash_success', 'Item do checklist atualizado.');
    }

    public function storeArcReviewer(Request $request, BsPipeline $pipeline): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'email' => ['nullable', 'email', 'max:180'],
            'location' => ['nullable', 'string', 'max:120'],
            'pdf_sent' => ['nullable', 'boolean'],
            'reviewed_on_amazon' => ['nullable', 'boolean'],
            'verified_purchase' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        BsArcReviewer::query()->create([
            'pipeline_id' => $pipeline->id,
            'name' => trim($validated['name']),
            'email' => isset($validated['email']) && trim($validated['email']) !== '' ? trim($validated['email']) : null,
            'location' => isset($validated['location']) && trim($validated['location']) !== '' ? trim($validated['location']) : null,
            'pdf_sent' => $request->boolean('pdf_sent'),
            'reviewed_on_amazon' => $request->boolean('reviewed_on_amazon'),
            'verified_purchase' => $request->boolean('verified_purchase'),
            'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
        ]);

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 5])
            ->with('flash_success', 'Avaliador adicionado ao ARC Team.');
    }

    public function updateArcReviewer(
        Request $request,
        BsPipeline $pipeline,
        BsArcReviewer $reviewer
    ): RedirectResponse {
        abort_if((int) $reviewer->pipeline_id !== (int) $pipeline->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'email' => ['nullable', 'email', 'max:180'],
            'location' => ['nullable', 'string', 'max:120'],
            'pdf_sent' => ['nullable', 'boolean'],
            'reviewed_on_amazon' => ['nullable', 'boolean'],
            'verified_purchase' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $reviewer->update([
            'name' => trim($validated['name']),
            'email' => isset($validated['email']) && trim($validated['email']) !== '' ? trim($validated['email']) : null,
            'location' => isset($validated['location']) && trim($validated['location']) !== '' ? trim($validated['location']) : null,
            'pdf_sent' => $request->boolean('pdf_sent'),
            'reviewed_on_amazon' => $request->boolean('reviewed_on_amazon'),
            'verified_purchase' => $request->boolean('verified_purchase'),
            'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
        ]);

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 5])
            ->with('flash_success', sprintf('Avaliador %s atualizado.', $reviewer->name));
    }

    public function destroyArcReviewer(BsPipeline $pipeline, BsArcReviewer $reviewer): RedirectResponse
    {
        abort_if((int) $reviewer->pipeline_id !== (int) $pipeline->id, 404);

        $reviewer->delete();

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 5])
            ->with('flash_success', 'Avaliador removido do ARC Team.');
    }

    public function storePartner(Request $request, BsPipeline $pipeline): RedirectResponse
    {
        $validated = $request->validate([
            'partner_type' => ['required', 'string', Rule::in(array_keys(BsOutreachPartner::TYPES))],
            'name' => ['required', 'string', 'max:140'],
            'channel_or_city' => ['nullable', 'string', 'max:160'],
            'audience_size' => ['nullable', 'string', 'max:64'],
            'contact_status' => ['required', 'string', Rule::in(array_keys(BsOutreachPartner::CONTACT_STATUSES))],
            'kit_sent' => ['nullable', 'boolean'],
            'posted_or_closed' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        BsOutreachPartner::query()->create([
            'pipeline_id' => $pipeline->id,
            'partner_type' => $validated['partner_type'],
            'name' => trim($validated['name']),
            'channel_or_city' => isset($validated['channel_or_city']) && trim($validated['channel_or_city']) !== '' ? trim($validated['channel_or_city']) : null,
            'audience_size' => isset($validated['audience_size']) && trim($validated['audience_size']) !== '' ? trim($validated['audience_size']) : null,
            'contact_status' => $validated['contact_status'],
            'kit_sent' => $request->boolean('kit_sent'),
            'posted_or_closed' => $request->boolean('posted_or_closed'),
            'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
        ]);

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 6])
            ->with('flash_success', 'Parceiro adicionado à prospecção.');
    }

    public function updatePartner(
        Request $request,
        BsPipeline $pipeline,
        BsOutreachPartner $partner
    ): RedirectResponse {
        abort_if((int) $partner->pipeline_id !== (int) $pipeline->id, 404);

        $validated = $request->validate([
            'partner_type' => ['required', 'string', Rule::in(array_keys(BsOutreachPartner::TYPES))],
            'name' => ['required', 'string', 'max:140'],
            'channel_or_city' => ['nullable', 'string', 'max:160'],
            'audience_size' => ['nullable', 'string', 'max:64'],
            'contact_status' => ['required', 'string', Rule::in(array_keys(BsOutreachPartner::CONTACT_STATUSES))],
            'kit_sent' => ['nullable', 'boolean'],
            'posted_or_closed' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $partner->update([
            'partner_type' => $validated['partner_type'],
            'name' => trim($validated['name']),
            'channel_or_city' => isset($validated['channel_or_city']) && trim($validated['channel_or_city']) !== '' ? trim($validated['channel_or_city']) : null,
            'audience_size' => isset($validated['audience_size']) && trim($validated['audience_size']) !== '' ? trim($validated['audience_size']) : null,
            'contact_status' => $validated['contact_status'],
            'kit_sent' => $request->boolean('kit_sent'),
            'posted_or_closed' => $request->boolean('posted_or_closed'),
            'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
        ]);

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 6])
            ->with('flash_success', sprintf('Parceiro %s atualizado.', $partner->name));
    }

    public function destroyPartner(BsPipeline $pipeline, BsOutreachPartner $partner): RedirectResponse
    {
        abort_if((int) $partner->pipeline_id !== (int) $pipeline->id, 404);

        $partner->delete();

        return redirect()
            ->route('admin.book-studio.pipeline.show', ['pipeline' => $pipeline->slug, 'stage' => 6])
            ->with('flash_success', 'Parceiro removido da prospecção.');
    }
}
