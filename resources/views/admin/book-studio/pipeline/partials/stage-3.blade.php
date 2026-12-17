<div class="bs-pipe-stage-grid">
    <div class="admin-card">
        <h2 class="admin-card__title">Regras Técnicas Fixas: Amazon KDP vs. Lulu Direct</h2>
        <div class="bs-pipe-alerts-stack">
            <div class="bs-pipe-alert bs-pipe-alert--info">
                <strong>Amazon KDP:</strong> Brochura a partir de <strong>24 páginas</strong> (ideal para 32 páginas) e E-book. <strong>Não permite capa dura abaixo de 75 páginas.</strong>
            </div>
            <div class="bs-pipe-alert bs-pipe-alert--success">
                <strong>Lulu Direct (Site Próprio):</strong> Permite <strong>Brochura e Capa Dura a partir de 24 páginas</strong>, com 100% do lucro líquido após custo de impressão (pagando apenas taxa Stripe de ~2,9% + CAD$ 0,30).
            </div>
            <div class="bs-pipe-alert bs-pipe-alert--danger">
                <strong>Alerta Global Distribution:</strong> <strong>NÃO ativar</strong> a Global Distribution da Lulu para títulos publicados diretamente na Amazon KDP (margens negativas/baixas em livros coloridos, prazo de 12 semanas e bloqueio para títulos já listados na Amazon).
            </div>
        </div>
    </div>

    <div class="bs-pipe-two-col">
        <div class="admin-card">
            <h2 class="admin-card__title">Checklist de Publicação Dual e Provas Físicas</h2>
            @include('admin.book-studio.pipeline.partials.checklist-list', [
                'items' => $itemsByStage->get(3, collect()),
                'pipeline' => $pipeline,
            ])
        </div>

        <aside class="admin-card bs-pipe-guide-card">
            <h2 class="admin-card__title">Guia Prático: Provas Físicas &amp; Checkout</h2>
            <ul class="bs-pipe-guide-list">
                <li><strong>Teste 60# vs 80#:</strong> Peça as duas provas na Lulu para comparar cenas noturnas e tons quentes. Se o Standard Color (60#) ficar fiel e vivo, ele garante ~CAD$ 6,70 a mais de margem por livro em Meta Ads.</li>
                <li><strong>Simplifique para os Pais:</strong> Nos bastidores você escolhe o papel da brochura; no site mostre apenas <strong>Paperback</strong> e <strong>Hardcover (Gift Edition)</strong>.</li>
                <li><strong>Criativos Reais:</strong> Grave vídeos em luz natural de manhã/tarde folheando os 3 livros físicos na mão e tire fotos em mesa de madeira ou quarto infantil.</li>
            </ul>
        </aside>
    </div>
</div>
