<div class="bs-pipe-stage-grid">
    <div class="admin-card">
        <div class="admin-section-header">
            <div>
                <h2 class="admin-card__title">Calculadora Interativa de Preços e Margens (CAD$)</h2>
                <p class="bs-card-desc">Valores editáveis pré-carregados para o Site Próprio (Lulu Direct + Stripe). Calcula automaticamente preço/livro, economia %, taxa Stripe e lucro líquido antes do frete.</p>
            </div>
        </div>

        <form method="POST"
              action="{{ route('admin.book-studio.pipeline.update-settings', $pipeline->slug) }}"
              data-bs-pipe-pricing-form
              data-bs-pipe-default-pricing="{{ json_encode($defaultPricingConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_stage" value="4">

            <div class="bs-pipe-pricing-params">
                <div class="admin-form-group">
                    <label for="pipe-stripe-pct">Taxa Stripe (%)</label>
                    <input type="number" step="0.01" min="0" max="50" id="pipe-stripe-pct"
                           name="pricing[stripe_pct]" class="admin-input"
                           value="{{ number_format((float) $pricingConfig['stripe_pct'], 2, '.', '') }}"
                           data-bs-pipe-stripe-pct>
                </div>
                <div class="admin-form-group">
                    <label for="pipe-stripe-fixed">Taxa Fixa Stripe (CAD$)</label>
                    <input type="number" step="0.01" min="0" max="50" id="pipe-stripe-fixed"
                           name="pricing[stripe_fixed]" class="admin-input"
                           value="{{ number_format((float) $pricingConfig['stripe_fixed'], 2, '.', '') }}"
                           data-bs-pipe-stripe-fixed>
                </div>
                <div class="admin-form-group">
                    <label for="pipe-kdp-pb">KDP Brochura (CAD$ 19,90–21,90)</label>
                    <input type="number" step="0.01" min="0" id="pipe-kdp-pb"
                           name="pricing[kdp_paperback_cad]" class="admin-input"
                           value="{{ number_format((float) $pricingConfig['kdp_paperback_cad'], 2, '.', '') }}">
                </div>
                <div class="admin-form-group">
                    <label for="pipe-kdp-eb">KDP E-book (CAD$ 5,99–7,99)</label>
                    <input type="number" step="0.01" min="0" id="pipe-kdp-eb"
                           name="pricing[kdp_ebook_cad]" class="admin-input"
                           value="{{ number_format((float) $pricingConfig['kdp_ebook_cad'], 2, '.', '') }}">
                </div>
            </div>

            <div class="bs-pipe-tiers-stack">
                @foreach ($pricingConfig['tiers'] as $tierKey => $tier)
                    @php
                        $unitCost = (float) $tier['print_cost'];
                        $baseUnitPrice = (float) ($tier['prices']['1'] ?? 0);
                    @endphp
                    <div class="bs-pipe-tier-box" data-bs-pipe-tier="{{ $tierKey }}">
                        <div class="bs-pipe-tier-box__head">
                            <h3>{{ $tier['label'] }}</h3>
                            <div class="bs-pipe-tier-box__cost">
                                <label for="cost-{{ $tierKey }}">Custo Impressão/un (CAD$):</label>
                                <input type="number" step="0.01" min="0" id="cost-{{ $tierKey }}"
                                       name="pricing[tiers][{{ $tierKey }}][print_cost]"
                                       class="admin-input bs-pipe-compact-input"
                                       value="{{ number_format($unitCost, 2, '.', '') }}"
                                       data-bs-pipe-tier-cost="{{ $tierKey }}">
                            </div>
                        </div>

                        <div class="admin-table-scroll">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Pacote</th>
                                        <th>Preço Venda (CAD$)</th>
                                        <th>Valor / Livro</th>
                                        <th>Economia</th>
                                        <th>Impressão Total</th>
                                        <th>Taxa Stripe</th>
                                        <th>Lucro Líquido (pré-frete)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (['1' => '1 Livro', '2' => '2 Livros', '3' => ($tierKey === 'hardcover_premium' ? '3 Livros (Box Presente)' : '3 Livros (Mais Vendido)')] as $qtyKey => $qtyLabel)
                                        @php
                                            $qty = (int) $qtyKey;
                                            $price = (float) ($tier['prices'][$qtyKey] ?? 0);
                                            $perBook = $qty > 0 ? $price / $qty : 0;
                                            $savingsPct = ($qty > 1 && $baseUnitPrice > 0) ? max(0, (int) round((1 - ($perBook / $baseUnitPrice)) * 100)) : 0;
                                            $printTotal = round($unitCost * $qty, 2);
                                            $stripeFee = round(($price * ((float) $pricingConfig['stripe_pct'] / 100)) + (float) $pricingConfig['stripe_fixed'], 2);
                                            $netProfit = round($price - $printTotal - $stripeFee, 2);
                                        @endphp
                                        <tr data-bs-pipe-row="{{ $tierKey }}-{{ $qty }}">
                                            <td><strong>{{ $qtyLabel }}</strong></td>
                                            <td>
                                                <input type="number" step="0.01" min="0"
                                                       name="pricing[tiers][{{ $tierKey }}][prices][{{ $qtyKey }}]"
                                                       aria-label="{{ $tier['label'] }} {{ $qtyLabel }} preço CAD"
                                                       class="admin-input bs-pipe-compact-input"
                                                       value="{{ number_format($price, 2, '.', '') }}"
                                                       data-bs-pipe-price="{{ $tierKey }}-{{ $qty }}">
                                            </td>
                                            <td data-bs-pipe-per-book>CAD$ {{ number_format($perBook, 2, ',', '.') }}</td>
                                            <td data-bs-pipe-savings>
                                                @if ($qty === 1)
                                                    &mdash;
                                                @else
                                                    {{ $savingsPct }}% economia
                                                @endif
                                            </td>
                                            <td data-bs-pipe-print-total>CAD$ {{ number_format($printTotal, 2, ',', '.') }}</td>
                                            <td data-bs-pipe-stripe-fee>CAD$ {{ number_format($stripeFee, 2, ',', '.') }}</td>
                                            <td>
                                                <strong class="{{ $netProfit >= 0 ? 'bs-pipe-profit-pos' : 'bs-pipe-profit-neg' }}" data-bs-pipe-net-profit>
                                                    CAD$ {{ number_format($netProfit, 2, ',', '.') }}
                                                </strong>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Salvar Tabela CAD$</button>
                <button type="submit" name="reset_pricing" value="1" class="admin-btn admin-btn--ghost">
                    Restaurar Padrão CAD$
                </button>
            </div>
        </form>
    </div>

    <div class="bs-pipe-two-col">
        <div class="admin-card">
            <h2 class="admin-card__title">Checklist de Configuração de Oferta</h2>
            @include('admin.book-studio.pipeline.partials.checklist-list', [
                'items' => $itemsByStage->get(4, collect()),
                'pipeline' => $pipeline,
            ])
        </div>

        <aside class="admin-card bs-pipe-guide-card">
            <h2 class="admin-card__title">Guia Prático: Psicologia de Oferta</h2>
            <ul class="bs-pipe-guide-list">
                <li><strong>Ancoragem no Pacote de 3:</strong> Pré-selecione <em>Paperback</em> e o <em>Pacote de 3 Livros</em>. Oferecer frete grátis/reduzido + bônus PDF exclusivo no combo de 3 aumenta o ticket médio (AOV) e viabiliza anúncios pagos.</li>
                <li><strong>Standard vs Premium na Margem:</strong> No pacote de 3 Standard Color (CAD$ 47,90), sobram ~CAD$ 28,96 antes do frete — ideal para absorver CPA de CAD$ 15–22 no Meta Ads.</li>
                <li><strong>KDP como Porta de Entrada:</strong> Mantenha brochura individual na KDP entre CAD$ 19,90 e CAD$ 21,90 e E-book entre CAD$ 5,99 e CAD$ 7,99 (70% royalty na faixa US$ 2.99–9.99).</li>
            </ul>
        </aside>
    </div>
</div>
