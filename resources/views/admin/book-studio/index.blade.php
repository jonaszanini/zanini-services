@extends('admin.layouts.app')

@section('heading', 'Book Studio')
@section('subtitle', '12-book children’s print catalog (Lulu Direct 8.5" × 8.5" square)')

@section('content')
    @include('admin.book-studio.partials.subnav')

    @php
        $totalBooksCount = (int) ($stats['total_books'] ?? $books->count());
        $uploadedPagesCount = (int) ($stats['uploaded_pages'] ?? $books->sum('uploaded_pages_count'));
        $targetPagesCount = (int) ($stats['total_pages_target'] ?? $stats['total_target_pages'] ?? ($books->sum('total_pages') ?: ($totalBooksCount * 32 ?: 384)));
        $printReadyCount = (int) ($stats['print_ready_pages'] ?? $books->sum('print_ready_pages_count'));
        $readyPublishedCount = (int) ($stats['ready_or_published_books'] ?? $stats['ready_or_published'] ?? $books->whereIn('status', ['ready_for_lulu', 'published'])->count());
        $uploadedPct = $targetPagesCount > 0 ? min(100, (int) round(($uploadedPagesCount / $targetPagesCount) * 100)) : 0;
        $activeSeries = request('series', '');
        $activeStatus = request('status', '');
    @endphp

    <div class="admin-stat-grid">
        <div class="admin-stat">
            <div class="admin-stat__label">Total Books</div>
            <div class="admin-stat__value">{{ $totalBooksCount }}</div>
            <div class="admin-stat__sub">10 Color &middot; 2 B&amp;W Coloring</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Pages Uploaded</div>
            <div class="admin-stat__value">{{ $uploadedPagesCount }} / {{ $targetPagesCount }}</div>
            <div class="admin-stat__sub">{{ $uploadedPct }}% artwork uploaded</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Print Ready 300 DPI</div>
            <div class="admin-stat__value {{ $printReadyCount > 0 ? 'admin-stat__value--positive' : '' }}">{{ $printReadyCount }}</div>
            <div class="admin-stat__sub">&ge; 2550&times;2550 px verified</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Ready / Published</div>
            <div class="admin-stat__value">{{ $readyPublishedCount }}</div>
            <div class="admin-stat__sub">Ready for Lulu or live</div>
        </div>
    </div>

    <div class="admin-card">
        <div class="bs-filter-pills" role="navigation" aria-label="Filter catalog by series">
            <a href="{{ route('admin.book-studio.index', array_filter(['status' => $activeStatus])) }}"
               class="bs-pill {{ $activeSeries === '' ? 'is-active' : '' }}">
                All Series
            </a>
            @foreach ($seriesList as $seriesName)
                <a href="{{ route('admin.book-studio.index', array_filter(['series' => $seriesName, 'status' => $activeStatus])) }}"
                   class="bs-pill {{ $activeSeries === $seriesName ? 'is-active' : '' }}">
                    {{ $seriesName }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.book-studio.index') }}" class="cp-filters bs-catalog-filters">
            <div class="cp-filters__fields">
                <div class="admin-form-group">
                    <label for="filter-series">Series</label>
                    <select id="filter-series" name="series" class="admin-select">
                        <option value="">All Series</option>
                        @foreach ($seriesList as $seriesName)
                            <option value="{{ $seriesName }}" @selected($activeSeries === $seriesName)>{{ $seriesName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="admin-form-group">
                    <label for="filter-status">Status</label>
                    <select id="filter-status" name="status" class="admin-select">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $statusKey => $statusLabel)
                            <option value="{{ $statusKey }}" @selected($activeStatus === $statusKey)>{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="cp-filters__actions">
                <button type="submit" class="admin-btn admin-btn--primary">Apply</button>
                <a href="{{ route('admin.book-studio.index') }}" class="admin-btn admin-btn--ghost">Reset</a>
            </div>
        </form>
    </div>

    @if ($books->isEmpty())
        <div class="admin-card">
            <p class="bs-empty-state">No books match the selected filters. <a href="{{ route('admin.book-studio.index') }}">Clear filters</a>.</p>
        </div>
    @else
        <div class="bs-catalog-grid">
            @foreach ($books as $book)
                @php
                    $bookTotal = (int) ($book->total_pages ?: 32);
                    $bookUploaded = (int) ($book->uploaded_pages_count ?? 0);
                    $bookPrintReady = (int) ($book->print_ready_pages_count ?? 0);
                    $bookPct = $bookTotal > 0 ? min(100, (int) round(($bookUploaded / $bookTotal) * 100)) : 0;
                @endphp
                <article class="admin-card bs-book-card">
                    <div class="bs-book-card__top">
                        <span class="bs-code-badge">{{ $book->code }}</span>
                        <span class="bs-series-tag">{{ $book->series }}</span>
                        <span class="admin-badge bs-status-badge bs-status-badge--{{ $book->status }}">
                            {{ $book->statusLabel() }}
                        </span>
                    </div>

                    <h2 class="bs-book-card__title">{{ $book->title }}</h2>

                    @if ($book->subtitle)
                        <p class="bs-book-card__subtitle">{{ $book->subtitle }}</p>
                    @endif

                    <div class="bs-book-card__ref">
                        <span class="bs-book-card__ref-label">Scripture:</span>
                        {{ $book->bible_reference }}
                    </div>

                    <div class="bs-book-card__specs">
                        <span>{{ $book->interiorLabel() }}</span>
                        <span class="bs-dot" aria-hidden="true">&bull;</span>
                        <span>Lulu Cost: <strong>${{ number_format((float) $book->print_cost_usd, 2) }}</strong></span>
                    </div>

                    <div class="bs-progress">
                        <div class="bs-progress__header">
                            <span>{{ $bookUploaded }} / {{ $bookTotal }} pages uploaded</span>
                            <span class="bs-progress__ready">{{ $bookPrintReady }} Print Ready</span>
                        </div>
                        <div class="bs-progress__track" role="progressbar" aria-valuenow="{{ $bookPct }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="bs-progress__fill {{ $bookPrintReady === $bookTotal && $bookTotal > 0 ? 'is-complete' : '' }}" style="width: {{ $bookPct }}%"></div>
                        </div>
                    </div>

                    <div class="bs-book-card__actions">
                        <a href="{{ route('admin.book-studio.show', $book->code) }}" class="admin-btn admin-btn--primary admin-btn--block">
                            Open Studio
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
