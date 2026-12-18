@php
    $annualRevenue = (float) ($pipeline->annual_cad_revenue ?? 0);
    $gstPercent = min(100, (int) round(($annualRevenue / max(1, $gstThresholdCad)) * 100));
    $gstStatusClass = $annualRevenue >= $gstThresholdCad
        ? 'bs-pipe-alert--danger'
        : ($annualRevenue >= ($gstThresholdCad * 0.8) ? 'bs-pipe-alert--warning' : 'bs-pipe-alert--info');
@endphp

<div class="bs-pipe-stage-grid">
    <div class="admin-card">
        <div class="admin-section-header">
            <div>
                <h2 class="admin-card__title">Registro de ISBNs, ASIN e SKUs por Livro</h2>
                <p class="bs-card-desc">Armazene os 3 ISBNs distintos (Brochura, Capa Dura e E-book) emitidos pela Library and Archives Canada (LAC).</p>
            </div>
            <button type="button" class="admin-btn admin-btn--sm" data-modal-open="bs-manage-books-modal">
                Gerenciar Livros
            </button>
        </div>

        @if ($pipelineBooks->isEmpty())
            <p class="bs-empty-state">Nenhum livro vinculado a esta esteira. Use <strong>Gerenciar Livros</strong> para adicionar livros e cadastrar ISBNs.</p>
        @else
            <div class="bs-pipe-isbn-list">
            @foreach ($pipelineBooks as $book)
                <form method="POST"
                      action="{{ route('admin.book-studio.pipeline.books.update-isbn', ['pipeline' => $pipeline->slug, 'book' => $book->code]) }}"
                      class="bs-pipe-isbn-card">
                    @csrf
                    @method('PUT')

                    <div class="bs-pipe-isbn-card__head">
                        <span class="bs-code-badge">{{ $book->code }}</span>
                        <strong>{{ $book->title }}</strong>
                    </div>

                    <div class="bs-pipe-isbn-grid">
                        <div class="admin-form-group">
                            <label for="isbn-pb-{{ $book->code }}">ISBN Brochura (Paperback)</label>
                            <input type="text" id="isbn-pb-{{ $book->code }}" name="isbn_paperback" class="admin-input"
                                   value="{{ $book->isbn_paperback }}" placeholder="978-1-..." maxlength="32">
                        </div>
                        <div class="admin-form-group">
                            <label for="isbn-hc-{{ $book->code }}">ISBN Capa Dura (Hardcover)</label>
                            <input type="text" id="isbn-hc-{{ $book->code }}" name="isbn_hardcover" class="admin-input"
                                   value="{{ $book->isbn_hardcover }}" placeholder="978-1-..." maxlength="32">
                        </div>
                        <div class="admin-form-group">
                            <label for="isbn-eb-{{ $book->code }}">ISBN E-book (KDP)</label>
                            <input type="text" id="isbn-eb-{{ $book->code }}" name="isbn_ebook" class="admin-input"
                                   value="{{ $book->isbn_ebook }}" placeholder="978-1-..." maxlength="32">
                        </div>
                        <div class="admin-form-group">
                            <label for="kdp-asin-{{ $book->code }}">Amazon ASIN</label>
                            <input type="text" id="kdp-asin-{{ $book->code }}" name="kdp_asin" class="admin-input"
                                   value="{{ $book->kdp_asin }}" placeholder="B0..." maxlength="32">
                        </div>
                        <div class="admin-form-group">
                            <label for="sku-pb-{{ $book->code }}">SKU Lulu Brochura</label>
                            <input type="text" id="sku-pb-{{ $book->code }}" name="lulu_sku_paperback" class="admin-input"
                                   value="{{ $book->lulu_sku_paperback }}" placeholder="LULU-PB-{{ $book->code }}" maxlength="64">
                        </div>
                        <div class="admin-form-group">
                            <label for="sku-hc-{{ $book->code }}">SKU Lulu Capa Dura</label>
                            <input type="text" id="sku-hc-{{ $book->code }}" name="lulu_sku_hardcover" class="admin-input"
                                   value="{{ $book->lulu_sku_hardcover }}" placeholder="LULU-HC-{{ $book->code }}" maxlength="64">
                        </div>
                    </div>

                    <div class="admin-form-actions">
                        <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">
                            Salvar ISBNs de {{ $book->code }}
                        </button>
                    </div>
                </form>
            @endforeach
            </div>
        @endif
    </div>

    <div class="admin-card">
        <h2 class="admin-card__title">Monitor de Faturamento Anual no Canadá (GST/HST)</h2>
        <div class="bs-pipe-alert {{ $gstStatusClass }}">
            @if ($annualRevenue >= $gstThresholdCad)
                <strong>Atenção Obrigatória:</strong> Faturamento em <strong>CAD$ {{ number_format($annualRevenue, 2, ',', '.') }}</strong> atingiu/superou o teto de <strong>CAD$ 30.000,00</strong> em 4 trimestres. O registro e cobrança de <strong>GST/HST</strong> no Canadá é obrigatório.
            @elseif ($annualRevenue >= ($gstThresholdCad * 0.8))
                <strong>Aproximando do Teto:</strong> Faturamento em <strong>CAD$ {{ number_format($annualRevenue, 2, ',', '.') }}</strong> ({{ $gstPercent }}% do limite de CAD$ 30.000,00). Prepare o registro de GST/HST com antecedência.
            @else
                <strong>Isenção Small Supplier:</strong> Faturamento atual em <strong>CAD$ {{ number_format($annualRevenue, 2, ',', '.') }}</strong> ({{ $gstPercent }}% do teto anual de CAD$ 30.000,00). Acima de CAD$ 30.000 o registro de GST/HST passa a ser obrigatório.
            @endif
        </div>

        <div class="bs-progress">
            <div class="bs-progress__header">
                <span>Acumulado: CAD$ {{ number_format($annualRevenue, 2, ',', '.') }}</span>
                <span>Limite Small Supplier: CAD$ 30.000,00</span>
            </div>
            <div class="bs-progress__track">
                <div class="bs-progress__fill {{ $annualRevenue >= $gstThresholdCad ? 'is-complete' : '' }}" style="width: {{ $gstPercent }}%"></div>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.book-studio.pipeline.update-settings', $pipeline->slug) }}" class="bs-pipe-inline-settings">
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_stage" value="2">
            <div class="admin-form-group">
                <label for="annual-cad-revenue">Faturamento Anual Acumulado (CAD$)</label>
                <input type="number" step="0.01" min="0" id="annual-cad-revenue" name="annual_cad_revenue"
                       class="admin-input" value="{{ number_format($annualRevenue, 2, '.', '') }}">
            </div>
            <button type="submit" class="admin-btn admin-btn--sm">Atualizar Faturamento</button>
        </form>
    </div>

    <div class="bs-pipe-two-col">
        <div class="admin-card">
            <h2 class="admin-card__title">Checklist de Registro, ISBN e Conformidade</h2>
            @include('admin.book-studio.pipeline.partials.checklist-list', [
                'items' => $itemsByStage->get(2, collect()),
                'pipeline' => $pipeline,
            ])
        </div>

        <aside class="admin-card bs-pipe-guide-card">
            <h2 class="admin-card__title">Guia Prático: Canadá (LAC) &amp; EUA (KDP)</h2>
            <ul class="bs-pipe-guide-list">
                <li><strong>ISBNs Gratuitos na LAC:</strong> Residentes no Canadá podem solicitar blocos de 10 ou 100 ISBNs gratuitamente pela <em>Library and Archives Canada</em> (aprovação em 1 a 10 dias úteis). Nunca use o ISBN gratuito da KDP se quiser publicar o mesmo livro na Lulu/site próprio.</li>
                <li><strong>1 Formato = 1 ISBN:</strong> Brochura, Capa Dura e E-book precisam cada um de seu próprio ISBN exclusivo.</li>
                <li><strong>Legal Deposit LAC:</strong> Após publicar cada edição impressa, envie os 2 exemplares obrigatórios para o programa gratuito de Depósito Legal da LAC.</li>
                <li><strong>Regras de IA na Amazon KDP:</strong> Declare honestamente uso de conteúdo assistido/gerado por IA no painel interno da KDP e respeite o limite máximo de 3 novos títulos por dia.</li>
            </ul>
        </aside>
    </div>
</div>
