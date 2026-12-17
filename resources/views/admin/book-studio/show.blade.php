@extends('admin.layouts.app')

@section('heading', $book->code . ' · ' . $book->title)
@section('subtitle', $book->series . ' · ' . $book->bible_reference)

@section('content')
    @include('admin.book-studio.partials.subnav', ['currentBook' => $book])

    @php
        use App\Models\BookStudio\BsBook;
        use App\Models\BookStudio\BsBookPage;

        $totalPages = (int) ($book->total_pages ?: 32);
        $pagesCollection = collect($pagesByNumber);
        $uploadedCount = (int) ($stats['uploaded_count'] ?? $stats['uploaded_pages'] ?? $pagesCollection->filter(fn ($p) => $p->hasImage())->count());
        $printReadyCount = (int) ($stats['print_ready_count'] ?? $stats['print_ready_pages'] ?? $pagesCollection->filter(fn ($p) => $p->isPrintReady())->count());
        $needsUpscaleCount = (int) ($stats['needs_upscale_count'] ?? $pagesCollection->filter(fn ($p) => $p->needsUpscale())->count());
        $authoredCount = (int) ($stats['authored_pages'] ?? $pagesCollection->filter(fn ($p) => $p->exists)->count());
        $persistedCount = (int) ($stats['persisted_count'] ?? $pagesCollection->filter(fn ($p) => $p->exists)->count());
        $progressPct = $totalPages > 0 ? min(100, (int) round(($uploadedCount / $totalPages) * 100)) : 0;

        $statusOptions = $statuses ?? BsBook::STATUSES;
        $sectionOptions = BsBookPage::SECTION_LABELS;

        $flipbookPages = [];
        for ($i = 1; $i <= $totalPages; $i++) {
            $p = $pagesByNumber[$i];
            $flipbookPages[] = [
                'page_number' => (int) $p->page_number,
                'section_type' => (string) $p->section_type,
                'section_label' => $p->sectionLabel(),
                'page_title' => (string) $p->page_title,
                'page_text' => (string) $p->page_text,
                'illustration_prompt' => (string) $p->illustration_prompt,
                'show_page_number' => (bool) $p->show_page_number,
                'image_url' => $p->image_url,
                'image_width' => $p->image_width ? (int) $p->image_width : null,
                'image_height' => $p->image_height ? (int) $p->image_height : null,
                'file_size_mb' => $p->file_size_mb !== null ? (float) $p->file_size_mb : null,
                'is_print_ready' => (bool) $p->isPrintReady(),
                'upload_url' => route('admin.book-studio.pages.upload-image', ['book' => $book->code, 'pageNumber' => $i]),
            ];
        }
    @endphp

    <div class="bs-studio"
         data-bs-studio
         data-bs-book-code="{{ $book->code }}"
         data-bs-book-title="{{ $book->title }}"
         data-bs-csrf="{{ csrf_token() }}"
         data-bs-flipbook-pages="{{ json_encode($flipbookPages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
         data-bs-upload-url-template="{{ route('admin.book-studio.pages.upload-image', ['book' => $book->code, 'pageNumber' => '__PAGE__']) }}">

        <section class="admin-card bs-studio-header">
            <div class="bs-studio-header__top">
                <div class="bs-studio-header__badges">
                    <span class="bs-code-badge">{{ $book->code }}</span>
                    <span class="bs-series-tag">{{ $book->series }}</span>
                    <span class="admin-badge bs-status-badge bs-status-badge--{{ $book->status }}">
                        {{ $book->statusLabel() }}
                    </span>
                    <span class="bs-spec-chip">
                        {{ $book->interiorLabel() }} &middot; ${{ number_format((float) $book->print_cost_usd, 2) }}
                    </span>
                    <span class="bs-spec-chip">
                        {{ $book->trim_size }}" trim / {{ $book->bleed_size }}" bleed &middot; {{ $totalPages }}p
                    </span>
                </div>

                <div class="bs-studio-header__controls">
                    <div class="bs-book-jump-wrap">
                        <label for="bs-book-jump" class="sr-only">Switch book</label>
                        <select id="bs-book-jump" class="admin-select bs-book-jumper" data-bs-book-jump>
                            @foreach ($allBooks as $otherBook)
                                <option value="{{ route('admin.book-studio.show', $otherBook->code) }}" @selected($otherBook->code === $book->code)>
                                    {{ $otherBook->code }} — {{ $otherBook->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <form method="POST" action="{{ route('admin.book-studio.update-status', $book->code) }}" class="bs-status-form">
                        @csrf
                        @method('PUT')
                        <label for="bs-book-status" class="sr-only">Book status</label>
                        <select id="bs-book-status" name="status" class="admin-select bs-status-select">
                            @foreach ($statusOptions as $key => $label)
                                <option value="{{ $key }}" @selected($book->status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="admin-btn admin-btn--sm">Update Status</button>
                    </form>
                </div>
            </div>

            <div class="bs-studio-header__info">
                <h2 class="bs-studio-header__title">{{ $book->title }}</h2>
                @if ($book->subtitle)
                    <p class="bs-studio-header__subtitle">{{ $book->subtitle }}</p>
                @endif
                <p class="bs-studio-header__ref">
                    <strong>Reference:</strong> {{ $book->bible_reference }}
                </p>
            </div>

            @if ($totalPages !== 32)
                <div class="bs-lulu-warning" role="status" data-bs-lulu-page-warning>
                    &#9888; <strong>Lulu Direct Spec Notice:</strong> This book currently has <strong>{{ $totalPages }}</strong> pages. Standard Lulu interior print spec expects <strong>32 pages</strong> before final print export.
                </div>
            @endif

            <div class="bs-progress bs-progress--studio">
                <div class="bs-progress__header">
                    <span>
                        <strong data-bs-uploaded-count>{{ $uploadedCount }}</strong> / {{ $totalPages }} imagens prontas
                        <span class="bs-dot" aria-hidden="true">&bull;</span>
                        <span data-bs-authored-count>{{ $authoredCount }}</span> / {{ $totalPages }} authored
                    </span>
                    <span class="bs-progress__ready">
                        <strong data-bs-print-ready-count>{{ $printReadyCount }}</strong> Print Ready 300 DPI
                    </span>
                </div>
                <div class="bs-progress__track" role="progressbar" aria-valuenow="{{ $progressPct }}" aria-valuemin="0" aria-valuemax="100" data-bs-progress-bar>
                    <div class="bs-progress__fill {{ $printReadyCount === $totalPages ? 'is-complete' : '' }}" style="width: {{ $progressPct }}%" data-bs-progress-fill></div>
                </div>
            </div>

            <div class="bs-studio-actions">
                <button type="button" class="admin-btn admin-btn--primary" data-bs-flipbook-open>
                    <span aria-hidden="true">&#128214;</span>
                    Open Book Emulator (Flipbook)
                </button>
                <button type="button" class="admin-btn" data-modal-open="bs-json-import-modal">
                    <span aria-hidden="true">&#128229;</span>
                    Import / Update Pages (JSON)
                </button>
                <button type="button" class="admin-btn" data-modal-open="bs-batch-upload-modal">
                    <span aria-hidden="true">&#128228;</span>
                    Batch Upload High-Res Images
                </button>
                <a href="{{ route('admin.book-studio.export-pdf', $book->code) }}" class="admin-btn admin-btn--primary">
                    <span aria-hidden="true">&#128196;</span>
                    Export Print-Ready PDF (Lulu 8.75"&times;8.75")
                </a>

                @if ($persistedCount < $totalPages)
                    <form method="POST" action="{{ route('admin.book-studio.initialize-pages', $book->code) }}" class="bs-init-slots-form">
                        @csrf
                        <button type="submit" class="admin-btn admin-btn--ghost">
                            Initialize {{ $totalPages }} Empty Slots
                        </button>
                    </form>
                @endif
            </div>
        </section>

        {{-- Sticky Page-Jump Quick Navigation Bar --}}
        <nav class="bs-page-jump-bar" aria-label="Navega&ccedil;&atilde;o r&aacute;pida por p&aacute;gina" data-bs-page-jump-bar>
            <button type="button" class="bs-page-jump-top" data-bs-scroll-top title="Voltar ao topo">
                &uarr; Topo
            </button>
            <div class="bs-page-jump-bar__pills">
                @for ($p = 1; $p <= $totalPages; $p++)
                    @php
                        $jumpPage = $pagesByNumber[$p];
                        $jumpClass = $jumpPage->isPrintReady()
                            ? 'is-ready'
                            : ($jumpPage->hasImage() ? 'is-low' : 'is-empty');
                    @endphp
                    <a href="#bs-page-{{ $p }}"
                       class="bs-page-jump-pill {{ $jumpClass }}"
                       data-bs-jump-pill="{{ $p }}"
                       title="Ir para P&aacute;gina {{ $p }}">
                        {{ $p }}
                    </a>
                @endfor
            </div>
        </nav>

        {{-- Page Cards Filter Bar & View Mode Toggle --}}
        <div class="bs-pages-toolbar">
            <div class="bs-filter-pills" role="group" aria-label="Filter pages" data-bs-page-filters>
                <button type="button" class="bs-pill is-active" data-bs-filter="all">All {{ $totalPages }}</button>
                <button type="button" class="bs-pill" data-bs-filter="front_matter">Front Matter (1&ndash;6)</button>
                <button type="button" class="bs-pill" data-bs-filter="story">Story (7&ndash;28)</button>
                <button type="button" class="bs-pill" data-bs-filter="back_matter">Back Matter (29&ndash;32)</button>
                <button type="button" class="bs-pill" data-bs-filter="missing">Missing Image</button>
                <button type="button" class="bs-pill" data-bs-filter="low_res">Low Res</button>
            </div>
            <div class="bs-pages-toolbar__meta">
                <form method="POST"
                      action="{{ route('admin.book-studio.upscale-all', $book->code) }}"
                      class="bs-upscale-all-form"
                      data-bs-upscale-all-form
                      data-confirm="Otimizar todas as p&aacute;ginas abaixo de 2625&times;2625px para o padr&atilde;o Lulu Direct (300 DPI)?"
                      @if ($needsUpscaleCount === 0) hidden @endif>
                    @csrf
                    <button type="submit" class="admin-btn admin-btn--sm bs-upscale-all-btn" data-bs-upscale-all-btn>
                        &#10024; Upscale All (<span data-bs-upscale-all-count>{{ $needsUpscaleCount }}</span> Low-Res)
                    </button>
                </form>
                <div class="bs-view-toggle" role="group" aria-label="Page layout view" data-bs-view-toggle>
                    <button type="button" class="bs-pill is-active" data-bs-view-mode="list" aria-pressed="true">List View</button>
                    <button type="button" class="bs-pill" data-bs-view-mode="spread" aria-pressed="false">Spread View</button>
                </div>
                <div class="bs-pages-toolbar__count" data-bs-filter-count>
                    Showing {{ $totalPages }} of {{ $totalPages }} pages
                </div>
            </div>
        </div>

        {{-- Page Cards --}}
        <div class="bs-pages-list" data-bs-pages-list>
            <div class="bs-insert-divider bs-insert-divider--boundary" data-bs-insert-divider="1">
                <form method="POST" action="{{ route('admin.book-studio.pages.insert', $book->code) }}" class="bs-insert-divider__form">
                    @csrf
                    <input type="hidden" name="position" value="1">
                    <button type="submit" class="bs-insert-divider__btn">
                        + Inserir p&aacute;gina aqui (P&aacute;g. 1)
                    </button>
                </form>
            </div>

            @for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++)
                @php
                    $page = $pagesByNumber[$pageNumber];
                    $hasImage = $page->hasImage();
                    $isPrintReady = $page->isPrintReady();
                    $needsUpscale = $page->needsUpscale();
                    $nextInsertPos = $pageNumber + 1;
                    $isSpreadBoundary = ($nextInsertPos % 2 === 0) || ($nextInsertPos > $totalPages);
                @endphp
                <article class="admin-card bs-page-card"
                         id="bs-page-{{ $pageNumber }}"
                         data-bs-page-card="{{ $pageNumber }}"
                         data-bs-parity="{{ $pageNumber % 2 === 0 ? 'even' : 'odd' }}"
                         data-bs-section="{{ $page->section_type }}"
                         data-bs-has-image="{{ $hasImage ? '1' : '0' }}"
                         data-bs-print-ready="{{ $isPrintReady ? '1' : '0' }}"
                         data-bs-needs-upscale="{{ $needsUpscale ? '1' : '0' }}">

                    {{-- Left Column: 1:1 Image Preview & Upload/Delete --}}
                    <div class="bs-page-card__media">
                        <div class="bs-page-preview" data-bs-page-preview>
                            @if ($hasImage)
                                <img src="{{ $page->image_url }}"
                                     alt="{{ $book->code }} Page {{ $pageNumber }} illustration"
                                     class="bs-page-preview__img"
                                     data-bs-lightbox-open="{{ $pageNumber }}"
                                     title="Clique para ampliar"
                                     loading="lazy">
                                <button type="button"
                                        class="bs-page-preview__zoom-btn"
                                        data-bs-lightbox-open="{{ $pageNumber }}"
                                        title="Ampliar imagem"
                                        aria-label="Ampliar imagem da P&aacute;gina {{ $pageNumber }}">
                                    &#128269; Ampliar
                                </button>
                            @else
                                <div class="bs-page-preview__paper">
                                    <div class="bs-page-preview__paper-top">Page {{ $pageNumber }} &middot; {{ $page->sectionLabel() }}</div>
                                    <div class="bs-page-preview__paper-title">{{ $page->page_title }}</div>
                                    <div class="bs-page-preview__paper-text">{{ \Illuminate\Support\Str::limit($page->page_text, 160) }}</div>
                                    @if ($page->show_page_number)
                                        <div class="bs-page-preview__paper-num">{{ $pageNumber }}</div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="bs-dpi-wrap" data-bs-dpi-badge>
                            @if ($isPrintReady)
                                <div class="bs-dpi-badge bs-dpi-badge--ok">
                                    &#10003; Print Ready (300 DPI)
                                </div>
                                <div class="bs-dpi-meta">
                                    {{ $page->image_width }}&times;{{ $page->image_height }}px &bull; {{ number_format((float) $page->file_size_mb, 2) }} MB
                                </div>
                            @elseif ($hasImage)
                                <div class="bs-dpi-badge bs-dpi-badge--warn">
                                    &#9888; Low Res (Upscale before Lulu)
                                </div>
                                <div class="bs-dpi-meta">
                                    {{ $page->image_width }}&times;{{ $page->image_height }}px &bull; {{ number_format((float) $page->file_size_mb, 2) }} MB
                                </div>
                            @else
                                <div class="bs-dpi-badge bs-dpi-badge--empty">
                                    No Image Uploaded (Target: 2625&times;2625px)
                                </div>
                            @endif
                        </div>

                        <form method="POST"
                              action="{{ route('admin.book-studio.pages.upscale', ['book' => $book->code, 'pageNumber' => $pageNumber]) }}"
                              class="bs-page-upscale-form"
                              data-bs-page-upscale-form
                              @if (! $needsUpscale) hidden @endif>
                            @csrf
                            <button type="submit" class="admin-btn admin-btn--sm admin-btn--block bs-upscale-btn" data-bs-upscale-btn>
                                &#10024; Upscale to 2625px
                            </button>
                        </form>

                        <form method="POST"
                              action="{{ route('admin.book-studio.pages.upload-image', ['book' => $book->code, 'pageNumber' => $pageNumber]) }}"
                              enctype="multipart/form-data"
                              class="bs-page-upload-form"
                              data-bs-page-upload-form>
                            @csrf
                            <label class="admin-btn admin-btn--sm admin-btn--block bs-upload-trigger">
                                <input type="file"
                                       name="image"
                                       accept="image/png,image/jpeg,image/webp"
                                       class="sr-only"
                                       data-bs-page-file-input>
                                <span data-bs-upload-btn-text>{{ $hasImage ? 'Replace Image' : 'Upload Image' }}</span>
                            </label>
                            <button type="submit" class="admin-btn admin-btn--ghost admin-btn--sm admin-btn--block bs-upload-fallback-btn" hidden>
                                Submit Selected File
                            </button>
                            <div class="bs-upload-feedback" data-bs-upload-feedback role="status"></div>
                        </form>

                        <form method="POST"
                              action="{{ route('admin.book-studio.pages.delete-image', ['book' => $book->code, 'pageNumber' => $pageNumber]) }}"
                              class="bs-page-delete-form"
                              data-bs-page-delete-form
                              data-confirm="Remove uploaded image from Page {{ $pageNumber }}?"
                              @if (! $hasImage) hidden @endif>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm admin-btn--block" data-bs-delete-image-btn>
                                Delete Image
                            </button>
                        </form>
                    </div>

                    {{-- Right Column: Metadata, Text, Prompt & Copy Button --}}
                    <div class="bs-page-card__editor">
                        <div class="bs-page-card__head">
                            <div class="bs-page-card__identity">
                                <span class="bs-page-num-pill">Page {{ $pageNumber }}</span>
                                <h3 class="bs-page-card__title" data-bs-card-title>{{ $page->page_title }}</h3>
                                <span class="admin-badge bs-section-badge" data-bs-section-badge>{{ $page->sectionLabel() }}</span>
                            </div>
                            <div class="bs-page-card__actions">
                                <form method="POST"
                                      action="{{ route('admin.book-studio.pages.move', ['book' => $book->code, 'pageNumber' => $pageNumber]) }}"
                                      class="bs-inline-action-form">
                                    @csrf
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit"
                                            class="admin-btn admin-btn--sm bs-icon-btn"
                                            title="Move Page {{ $pageNumber }} Up"
                                            aria-label="Move Page {{ $pageNumber }} Up"
                                            @disabled($pageNumber === 1)>
                                        &uarr;
                                    </button>
                                </form>

                                <form method="POST"
                                      action="{{ route('admin.book-studio.pages.move', ['book' => $book->code, 'pageNumber' => $pageNumber]) }}"
                                      class="bs-inline-action-form">
                                    @csrf
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit"
                                            class="admin-btn admin-btn--sm bs-icon-btn"
                                            title="Move Page {{ $pageNumber }} Down"
                                            aria-label="Move Page {{ $pageNumber }} Down"
                                            @disabled($pageNumber === $totalPages)>
                                        &darr;
                                    </button>
                                </form>

                                <form method="POST"
                                      action="{{ route('admin.book-studio.pages.destroy', ['book' => $book->code, 'pageNumber' => $pageNumber]) }}"
                                      class="bs-inline-action-form"
                                      data-confirm="Excluir a P&aacute;gina {{ $pageNumber }}? As p&aacute;ginas seguintes ser&atilde;o renumeradas automaticamente.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="admin-btn admin-btn--danger admin-btn--sm"
                                            @disabled($totalPages <= 1)>
                                        Delete Page
                                    </button>
                                </form>

                                <button type="button"
                                        class="admin-btn admin-btn--sm bs-copy-prompt-btn"
                                        data-bs-copy-prompt
                                        data-bs-page-number="{{ $pageNumber }}">
                                    <span aria-hidden="true">&#128203;</span>
                                    Copy Full Image Prompt
                                </button>
                            </div>
                        </div>

                        <form method="POST"
                              action="{{ route('admin.book-studio.pages.update', ['book' => $book->code, 'pageNumber' => $pageNumber]) }}"
                              class="bs-page-edit-form"
                              data-bs-page-form>
                            @csrf
                            @method('PUT')

                            <div class="admin-form-grid-2">
                                <div class="admin-form-group">
                                    <label for="page-title-{{ $pageNumber }}">Page Title</label>
                                    <input type="text"
                                           id="page-title-{{ $pageNumber }}"
                                           name="page_title"
                                           class="admin-input"
                                           value="{{ $page->page_title }}"
                                           required
                                           data-bs-field="page_title">
                                </div>

                                <div class="admin-form-group">
                                    <label for="section-type-{{ $pageNumber }}">Section Type</label>
                                    <select id="section-type-{{ $pageNumber }}"
                                            name="section_type"
                                            class="admin-select"
                                            data-bs-field="section_type">
                                        @foreach ($sectionOptions as $secKey => $secLabel)
                                            <option value="{{ $secKey }}" @selected($page->section_type === $secKey)>{{ $secLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="admin-form-group bs-checkbox-row">
                                <input type="hidden" name="show_page_number" value="0">
                                <label class="admin-checkbox">
                                    <input type="checkbox"
                                           name="show_page_number"
                                           value="1"
                                           data-bs-field="show_page_number"
                                           @checked($page->show_page_number)>
                                    <span>Display printed page number "{{ $pageNumber }}" at bottom margin (Pages 7&ndash;32)</span>
                                </label>
                            </div>

                            <div class="admin-form-group">
                                <label for="page-text-{{ $pageNumber }}">Page Text</label>
                                <textarea id="page-text-{{ $pageNumber }}"
                                          name="page_text"
                                          class="admin-textarea bs-page-textarea"
                                          rows="4"
                                          data-bs-field="page_text">{{ $page->page_text }}</textarea>
                            </div>

                            <div class="admin-form-group">
                                <label for="illustration-prompt-{{ $pageNumber }}">Illustration Prompt</label>
                                <textarea id="illustration-prompt-{{ $pageNumber }}"
                                          name="illustration_prompt"
                                          class="admin-textarea bs-prompt-textarea"
                                          rows="4"
                                          data-bs-field="illustration_prompt">{{ $page->illustration_prompt }}</textarea>
                            </div>

                            <div class="bs-page-card__save-row">
                                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm" data-bs-save-btn>
                                    Save Changes
                                </button>
                                <span class="bs-save-status" data-bs-save-status role="status"></span>
                            </div>
                        </form>

                        @if ($pageNumber % 2 === 0 && $pageNumber < $totalPages)
                            <form method="POST"
                                  action="{{ route('admin.book-studio.pages.insert', $book->code) }}"
                                  class="bs-spread-mid-insert">
                                @csrf
                                <input type="hidden" name="position" value="{{ $nextInsertPos }}">
                                <button type="submit" class="bs-insert-divider__btn">
                                    + Inserir p&aacute;gina entre {{ $pageNumber }} e {{ $nextInsertPos }}
                                </button>
                            </form>
                        @endif
                    </div>
                </article>

                <div class="bs-insert-divider {{ $isSpreadBoundary ? 'bs-insert-divider--boundary' : 'bs-insert-divider--mid' }}" data-bs-insert-divider="{{ $nextInsertPos }}">
                    <form method="POST" action="{{ route('admin.book-studio.pages.insert', $book->code) }}" class="bs-insert-divider__form">
                        @csrf
                        <input type="hidden" name="position" value="{{ $nextInsertPos }}">
                        <button type="submit" class="bs-insert-divider__btn">
                            + Inserir p&aacute;gina aqui (P&aacute;g. {{ $nextInsertPos }})
                        </button>
                    </form>
                </div>
            @endfor
        </div>

        {{-- Flipbook Emulator Modal --}}
        <div class="bs-flipbook-modal"
             id="bs-flipbook-modal"
             data-bs-flipbook-modal
             aria-hidden="true">
            <div class="bs-flipbook__backdrop" data-bs-flipbook-close tabindex="-1"></div>
            <div class="bs-flipbook__dialog"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="bs-flipbook-title"
                 data-bs-flipbook-dialog>
                <div class="bs-flipbook__toolbar">
                    <div class="bs-flipbook__heading">
                        <span class="bs-code-badge">{{ $book->code }}</span>
                        <h2 id="bs-flipbook-title" class="bs-flipbook__title">{{ $book->title }}</h2>
                    </div>

                    <div class="bs-flipbook__toolbar-controls">
                        @php
                            $initialTotalSpreads = $totalPages <= 1 ? 1 : 1 + (int) ceil(($totalPages - 1) / 2);
                        @endphp
                        <span class="bs-flipbook__indicator" data-bs-flipbook-indicator>
                            Spread 1 of {{ $initialTotalSpreads }} &middot; Page 1 (Title / Cover)
                        </span>

                        <label for="bs-flipbook-jump" class="sr-only">Jump to page</label>
                        <select id="bs-flipbook-jump" class="admin-select bs-flipbook__jump" data-bs-flipbook-jump>
                            @for ($p = 1; $p <= $totalPages; $p++)
                                <option value="{{ $p }}">Page {{ $p }}</option>
                            @endfor
                        </select>

                        <button type="button" class="admin-btn admin-btn--sm" data-bs-flipbook-fullscreen>
                            &#9974; Fullscreen Preview
                        </button>

                        <button type="button" class="admin-modal__close" data-bs-flipbook-close aria-label="Close Flipbook">
                            &times;
                        </button>
                    </div>
                </div>

                <div class="bs-flipbook__stage">
                    <div class="bs-flipbook__spread" data-bs-flipbook-spread>
                        <div class="bs-flipbook__slot bs-flipbook__slot--left" data-bs-flipbook-left></div>
                        <div class="bs-flipbook__spine" data-bs-flipbook-spine aria-hidden="true"></div>
                        <div class="bs-flipbook__slot bs-flipbook__slot--right" data-bs-flipbook-right></div>
                    </div>
                </div>

                <div class="bs-flipbook__footer">
                    <button type="button" class="admin-btn" data-bs-flipbook-prev>&larr; Previous Spread</button>
                    <span class="bs-flipbook__hint">Keyboard: &larr; / &rarr; to flip spreads &middot; Esc to close</span>
                    <button type="button" class="admin-btn admin-btn--primary" data-bs-flipbook-next>Next Spread &rarr;</button>
                </div>
            </div>
        </div>

        {{-- Image Lightbox Modal --}}
        <div class="bs-lightbox-modal"
             id="bs-lightbox-modal"
             data-bs-lightbox-modal
             role="dialog"
             aria-modal="true"
             aria-labelledby="bs-lightbox-title"
             aria-hidden="true">
            <div class="bs-lightbox__backdrop" data-bs-lightbox-close tabindex="-1"></div>
            <div class="bs-lightbox__dialog">
                <div class="bs-lightbox__toolbar">
                    <div class="bs-lightbox__title-group">
                        <span class="bs-page-number-pill" data-bs-lightbox-page-pill>Page 1</span>
                        <div class="bs-lightbox__title-meta">
                            <h2 class="bs-lightbox__title" id="bs-lightbox-title" data-bs-lightbox-title>Page 1</h2>
                            <span class="bs-lightbox__meta" data-bs-lightbox-meta></span>
                        </div>
                    </div>

                    <div class="bs-lightbox__actions">
                        <button type="button" class="admin-btn admin-btn--sm" data-bs-lightbox-replace>
                            Replace Image
                        </button>
                        <button type="button"
                                class="admin-modal__close"
                                data-bs-lightbox-close
                                aria-label="Fechar visualiza&ccedil;&atilde;o ampliada">
                            &times;
                        </button>
                    </div>
                </div>

                <div class="bs-lightbox__stage">
                    <button type="button"
                            class="bs-lightbox__nav-btn bs-lightbox__nav-btn--prev"
                            data-bs-lightbox-prev
                            aria-label="Imagem anterior">
                        &larr;
                    </button>

                    <div class="bs-lightbox__frame">
                        <img src="" alt="" class="bs-lightbox__img" data-bs-lightbox-img>
                    </div>

                    <button type="button"
                            class="bs-lightbox__nav-btn bs-lightbox__nav-btn--next"
                            data-bs-lightbox-next
                            aria-label="Pr&oacute;xima imagem">
                        &rarr;
                    </button>
                </div>

                <div class="bs-lightbox__footer">
                    <button type="button" class="admin-btn" data-bs-lightbox-prev>&larr; Anterior</button>
                    <div class="bs-lightbox__footer-center">
                        <span class="bs-lightbox__counter" data-bs-lightbox-counter>1 de 1</span>
                        <span class="bs-lightbox__hint">Teclado: &larr; / &rarr; navegar &middot; Esc fechar</span>
                    </div>
                    <button type="button" class="admin-btn admin-btn--primary" data-bs-lightbox-next>Pr&oacute;xima &rarr;</button>
                </div>
            </div>
        </div>

        {{-- JSON Import Modal --}}
        <x-admin-modal id="bs-json-import-modal" title="Import / Update Pages (JSON)">
            <div class="bs-notice">
                <strong>Safe Upsert:</strong> Importing JSON updates page titles, section types, text, and illustration prompts while preserving all already-uploaded high-resolution images.
            </div>

            <form method="POST"
                  action="{{ route('admin.book-studio.import-json', $book->code) }}"
                  data-bs-json-form>
                @csrf

                <div class="bs-json-toolbar">
                    <button type="button"
                            class="admin-btn admin-btn--sm"
                            data-bs-load-json="{{ $exportJsonPayload }}">
                        Load Current Book JSON
                    </button>
                    <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm" data-bs-format-json>
                        Validate &amp; Format JSON
                    </button>
                </div>

                <div class="admin-form-group">
                    <label for="bs-json-payload">JSON Payload for {{ $book->code }}</label>
                    <textarea id="bs-json-payload"
                              name="payload"
                              class="admin-textarea bs-json-textarea"
                              rows="12"
                              required
                              placeholder='{"book_code": "{{ $book->code }}", "pages": [{"page_number": 1, "section_type": "front_matter", "page_title": "...", "page_text": "...", "illustration_prompt": "..."}]}'
                              data-bs-json-input>{{ old('payload') }}</textarea>
                    <div class="admin-form-error" data-bs-json-error hidden></div>
                    <div class="bs-json-valid" data-bs-json-valid hidden></div>
                </div>

                <div class="admin-form-actions">
                    <button type="submit" class="admin-btn admin-btn--primary">Import &amp; Upsert Pages</button>
                    <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
                </div>
            </form>
        </x-admin-modal>

        {{-- Batch Upload Modal --}}
        <x-admin-modal id="bs-batch-upload-modal" title="Batch Upload High-Res Images">
            <p class="bs-modal-lead">
                Drop up to 32 high-resolution pages (PNG, JPG, WebP; max 25 MB each). Files are auto-matched by filename (e.g., <code>01.png</code>, <code>page-12.jpg</code>, <code>L01_07.webp</code>) and uploaded sequentially to prevent proxy timeouts.
            </p>

            <form method="POST"
                  action="{{ route('admin.book-studio.batch-upload', $book->code) }}"
                  enctype="multipart/form-data"
                  data-bs-batch-form>
                @csrf

                <label class="bs-dropzone" for="bs-batch-files" data-bs-dropzone>
                    <input type="file"
                           id="bs-batch-files"
                           name="files[]"
                           multiple
                           accept="image/png,image/jpeg,image/webp"
                           class="bs-dropzone__input"
                           data-bs-batch-input>
                    <span class="bs-dropzone__icon" aria-hidden="true">&#128228;</span>
                    <strong class="bs-dropzone__title">Drag &amp; drop up to 32 image files here</strong>
                    <span class="bs-dropzone__sub">or click to browse PNG / JPG / WebP (target 2625&times;2625 px)</span>
                </label>

                <div class="bs-batch-progress" data-bs-batch-progress hidden>
                    <div class="bs-progress__header">
                        <span data-bs-batch-progress-label>Preparing upload...</span>
                        <span data-bs-batch-progress-pct>0%</span>
                    </div>
                    <div class="bs-progress__track">
                        <div class="bs-progress__fill" data-bs-batch-progress-fill></div>
                    </div>
                </div>

                <div class="bs-batch-preview" data-bs-batch-preview hidden></div>

                <div class="admin-form-actions">
                    <button type="button" class="admin-btn admin-btn--primary" data-bs-batch-ajax-start disabled>
                        Upload Matched Files
                    </button>
                    <button type="submit" class="admin-btn admin-btn--ghost" data-bs-batch-fallback-submit>
                        Standard Batch Submit
                    </button>
                    <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Close</button>
                </div>
            </form>
        </x-admin-modal>
    </div>
@endsection
