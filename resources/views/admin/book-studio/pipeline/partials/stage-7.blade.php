@php
    $stage7Items = $itemsByStage->get(7, collect());
    $amazonAdsItems = $stage7Items->where('phase_key', 'amazon_ads');
    $metaAdsItems = $stage7Items->where('phase_key', 'meta_ads');
@endphp

<div class="bs-pipe-stage-grid">
    <div class="bs-pipe-two-col">
        {{-- Bloco 1: Amazon Ads --}}
        <div class="admin-card">
            <h2 class="admin-card__title">Bloco 1: Amazon Ads (Sponsored Products para Amazon KDP)</h2>
            <div class="bs-pipe-alert bs-pipe-alert--info">
                <strong>Verba inicial sugerida:</strong> CAD$ 15 a CAD$ 25 por dia.<br>
                <strong>Estratégia:</strong> Concentrar a verba no <strong>Livro 1</strong> para gerar o efeito série (vendas orgânicas dos Livros 2 e 3).
            </div>

            <div class="bs-pipe-copy-block">
                <div class="bs-pipe-copy-block__text">christian picture books for kids
bible stories for bedtime
christian books about fear for kids
devotional books for young kids</div>
                <button type="button"
                        class="admin-btn admin-btn--sm"
                        data-bs-copy-text="christian picture books for kids&#10;bible stories for bedtime&#10;christian books about fear for kids&#10;devotional books for young kids">
                    Copiar Termos Exatos
                </button>
            </div>

            <div class="bs-pipe-copy-block">
                <div class="bs-pipe-copy-block__text">Concorrentes ASIN: Good News for Little Hearts, Jesus Moments, The Jesus Storybook Bible</div>
                <button type="button"
                        class="admin-btn admin-btn--sm"
                        data-bs-copy-text="Good News for Little Hearts&#10;Jesus Moments&#10;The Jesus Storybook Bible">
                    Copiar Concorrentes
                </button>
            </div>

            @include('admin.book-studio.pipeline.partials.checklist-list', ['items' => $amazonAdsItems, 'pipeline' => $pipeline])
        </div>

        {{-- Bloco 2: Meta Ads --}}
        <div class="admin-card">
            <h2 class="admin-card__title">Bloco 2: Meta Ads (Instagram e Facebook para Site Próprio / Lulu Direct)</h2>
            <div class="bs-pipe-alert bs-pipe-alert--danger">
                <strong>REGRA DE OURO (NÃO QUEBRAR):</strong> <strong>NUNCA anunciar 1 livro avulso no Meta Ads</strong> (custo por venda de CAD$ 15 a CAD$ 25 gera prejuízo em um livro de CAD$ 19,90). <strong>Anunciar exclusivamente o Pacote de 3 Livros</strong> (CAD$ 47,90 na brochura Standard ou CAD$ 89,90 na capa dura).
            </div>
            <div class="bs-pipe-alert bs-pipe-alert--success">
                <strong>Verba inicial sugerida:</strong> CAD$ 20 a CAD$ 35 por dia (conjuntos separados para <strong>Canadá</strong> e <strong>Estados Unidos</strong>).
            </div>

            @include('admin.book-studio.pipeline.partials.checklist-list', ['items' => $metaAdsItems, 'pipeline' => $pipeline])
        </div>
    </div>

    {{-- Bloco 3: Alerta Google Ads --}}
    <div class="admin-card">
        <div class="bs-pipe-alert bs-pipe-alert--warning">
            <strong>Bloco 3 — Alerta sobre Google Ads:</strong> <strong>Evite Google Search Ads</strong> para livro individual no início devido ao baixo volume de busca específica pelo título e alto custo por clique (CPC), priorizando Amazon Ads e Meta Ads (Pacote de 3 Livros).
        </div>
    </div>

    {{-- Registro de Verbas, Pixel & IDs/Links de Campanhas --}}
    <div class="admin-card">
        <h2 class="admin-card__title">Registro de Verba Diária e Campanhas Ativas</h2>
        <p class="bs-card-desc">Salve os orçamentos diários, IDs do Pixel/Campanhas e links dos criativos ativos desta esteira.</p>

        <form method="POST" action="{{ route('admin.book-studio.pipeline.update-settings', $pipeline->slug) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_stage" value="7">

            <div class="admin-form-grid-2">
                <div class="admin-form-group">
                    <label for="ads-amazon-daily">Amazon Ads — Verba Diária (CAD$ 15–25)</label>
                    <input type="number" step="0.01" min="0" id="ads-amazon-daily" name="ads[amazon_daily_cad]"
                           class="admin-input" value="{{ number_format((float) ($adsConfig['amazon_daily_cad'] ?? 20), 2, '.', '') }}">
                </div>
                <div class="admin-form-group">
                    <label for="ads-amazon-focus">Livro Foco (Efeito Série)</label>
                    <input type="text" id="ads-amazon-focus" name="ads[amazon_focus_book]"
                           class="admin-input" value="{{ $adsConfig['amazon_focus_book'] ?? 'L01' }}" placeholder="L01">
                </div>
                <div class="admin-form-group">
                    <label for="ads-amazon-auto">Campanha 1 (Automática) — ID / Link</label>
                    <input type="text" id="ads-amazon-auto" name="ads[amazon_auto_campaign_id]"
                           class="admin-input" value="{{ $adsConfig['amazon_auto_campaign_id'] ?? '' }}" placeholder="ID ou URL da campanha automática">
                </div>
                <div class="admin-form-group">
                    <label for="ads-amazon-exact">Campanha 2 (Manual Exatas) — ID / Link</label>
                    <input type="text" id="ads-amazon-exact" name="ads[amazon_exact_campaign_id]"
                           class="admin-input" value="{{ $adsConfig['amazon_exact_campaign_id'] ?? '' }}" placeholder="ID ou URL das palavras exatas">
                </div>
                <div class="admin-form-group">
                    <label for="ads-amazon-asin">Campanha 3 (Segmentação ASIN) — ID / Link</label>
                    <input type="text" id="ads-amazon-asin" name="ads[amazon_asin_campaign_id]"
                           class="admin-input" value="{{ $adsConfig['amazon_asin_campaign_id'] ?? '' }}" placeholder="ID ou URL da campanha ASIN">
                </div>
                <div class="admin-form-group">
                    <label for="ads-meta-daily">Meta Ads — Verba Diária (CAD$ 20–35)</label>
                    <input type="number" step="0.01" min="0" id="ads-meta-daily" name="ads[meta_daily_cad]"
                           class="admin-input" value="{{ number_format((float) ($adsConfig['meta_daily_cad'] ?? 25), 2, '.', '') }}">
                </div>
                <div class="admin-form-group">
                    <label for="ads-meta-pixel">Meta Pixel ID (Checkout Stripe)</label>
                    <input type="text" id="ads-meta-pixel" name="ads[meta_pixel_id]"
                           class="admin-input" value="{{ $adsConfig['meta_pixel_id'] ?? '' }}" placeholder="Ex: 123456789012345">
                </div>
                <div class="admin-form-group">
                    <label for="ads-meta-ca">Meta Conjunto Canadá — ID / Link</label>
                    <input type="text" id="ads-meta-ca" name="ads[meta_ca_campaign_id]"
                           class="admin-input" value="{{ $adsConfig['meta_ca_campaign_id'] ?? '' }}" placeholder="ID ou URL conjunto Canadá">
                </div>
                <div class="admin-form-group">
                    <label for="ads-meta-us">Meta Conjunto EUA — ID / Link</label>
                    <input type="text" id="ads-meta-us" name="ads[meta_us_campaign_id]"
                           class="admin-input" value="{{ $adsConfig['meta_us_campaign_id'] ?? '' }}" placeholder="ID ou URL conjunto EUA">
                </div>
                <div class="admin-form-group">
                    <label for="ads-meta-creative">Link do Criativo Principal (Vídeo 3 Livros)</label>
                    <input type="text" id="ads-meta-creative" name="ads[meta_creative_url]"
                           class="admin-input" value="{{ $adsConfig['meta_creative_url'] ?? '' }}" placeholder="https://...">
                </div>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Salvar Dados de Campanhas &amp; Verbas</button>
            </div>
        </form>
    </div>
</div>
