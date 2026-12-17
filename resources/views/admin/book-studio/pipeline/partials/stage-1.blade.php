<div class="bs-pipe-stage-grid">
    <div class="admin-card">
        <div class="admin-section-header">
            <div>
                <h2 class="admin-card__title">Livros Vinculados a Esta Esteira</h2>
                <p class="bs-card-desc">Acompanhe o status editorial das 32 páginas no Book Studio e acesse a exportação PDF 8.75"×8.75".</p>
            </div>
            <a href="{{ route('admin.book-studio.index') }}" class="admin-btn admin-btn--sm">Ver Catálogo (12 Livros)</a>
        </div>

        @if ($pipelineBooks->isEmpty())
            <p class="bs-empty-state">Nenhum livro associado a esta esteira ainda.</p>
        @else
            <div class="bs-pipe-books-grid">
                @foreach ($pipelineBooks as $book)
                    @php
                        $total = max(1, (int) ($book->total_pages ?: 32));
                        $uploaded = $book->pages->filter(fn ($p) => $p->hasImage())->count();
                        $ready = $book->pages->filter(fn ($p) => $p->isPrintReady())->count();
                        $pct = min(100, (int) round(($uploaded / $total) * 100));
                    @endphp
                    <div class="bs-pipe-book-card">
                        <div class="bs-book-card__top">
                            <span class="bs-code-badge">{{ $book->code }}</span>
                            <span class="admin-badge bs-status-badge bs-status-badge--{{ $book->status }}">
                                {{ $book->statusLabel() }}
                            </span>
                        </div>
                        <h3 class="bs-pipe-book-card__title">{{ $book->title }}</h3>
                        <p class="bs-pipe-book-card__meta">{{ $book->bible_reference }} &middot; {{ $total }} páginas</p>

                        <div class="bs-progress">
                            <div class="bs-progress__header">
                                <span>{{ $uploaded }} / {{ $total }} ilustrações</span>
                                <span class="bs-progress__ready">{{ $ready }} Print Ready</span>
                            </div>
                            <div class="bs-progress__track">
                                <div class="bs-progress__fill {{ $ready === $total ? 'is-complete' : '' }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>

                        <div class="bs-pipe-book-card__actions">
                            <a href="{{ route('admin.book-studio.show', $book->code) }}" class="admin-btn admin-btn--primary admin-btn--sm">
                                Abrir Estúdio ({{ $book->code }})
                            </a>
                            <a href="{{ route('admin.book-studio.export-pdf', $book->code) }}" class="admin-btn admin-btn--sm">
                                Exportar PDF
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="bs-pipe-two-col">
        <div class="admin-card">
            <h2 class="admin-card__title">Checklist de Fechamento Editorial</h2>
            <p class="bs-card-desc">Marque cada item conforme o lote ou livro estiver revisado para publicação.</p>
            @include('admin.book-studio.pipeline.partials.checklist-list', [
                'items' => $itemsByStage->get(1, collect()),
                'pipeline' => $pipeline,
            ])
        </div>

        <aside class="admin-card bs-pipe-guide-card">
            <h2 class="admin-card__title">Guia Prático: Como Executar a Etapa 1</h2>
            <ul class="bs-pipe-guide-list">
                <li><strong>Padrão 8.5" × 8.5" (32 páginas):</strong> Esse formato quadrado atende simultaneamente a brochura da Amazon KDP e as versões Brochura + Capa Dura da Lulu Direct (sangria 8.75" × 8.75" @ 300 DPI).</li>
                <li><strong>Arco Narrativo:</strong> Comece com um dilema ou medo real infantil (escuro, ansiedade, medo do novo), conecte com a história bíblica (AT ou Jesus) e volte ao presente com aplicação prática.</li>
                <li><strong>Página Final + QR Code:</strong> Use a última página (pág. 32) como ponte: versículo, 3 perguntas em família, oração e QR Code levando compradores da Amazon para o pacote de 3 livros, capa dura e colorir grátis no site próprio.</li>
                <li><strong>Bônus PDF (Pacote de 3):</strong> Compile páginas de colorir dos 3 livros + guia rápido para pais em 1 PDF leve para entrega automática após checkout Stripe.</li>
            </ul>
        </aside>
    </div>
</div>
