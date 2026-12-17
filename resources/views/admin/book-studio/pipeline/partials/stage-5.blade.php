@php
    $stage5Items = $itemsByStage->get(5, collect());
    $phase1Items = $stage5Items->where('phase_key', 'phase_1');
    $phase2Items = $stage5Items->where('phase_key', 'phase_2');
    $phase3Items = $stage5Items->where('phase_key', 'phase_3');
@endphp

<div class="bs-pipe-stage-grid">
    <div class="admin-card">
        <h2 class="admin-card__title">Cronograma de Lançamento de 60 Dias</h2>
        <p class="bs-card-desc">Defina a <strong>Data Alvo de Lançamento (Dia 22)</strong> para calcular automaticamente o período exato das 3 fases.</p>

        <form method="POST"
              action="{{ route('admin.book-studio.pipeline.update-settings', $pipeline->slug) }}"
              class="bs-pipe-inline-settings"
              data-bs-pipe-launch-form>
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_stage" value="5">
            <div class="admin-form-group">
                <label for="launch-target-date">Data Alvo de Lançamento (Dia 22)</label>
                <input type="date"
                       id="launch-target-date"
                       name="launch_target_date"
                       class="admin-input"
                       value="{{ $pipeline->launch_target_date?->format('Y-m-d') }}"
                       data-bs-pipe-launch-date>
            </div>
            <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Salvar Data Alvo</button>
        </form>

        <div class="bs-pipe-phases-grid" data-bs-pipe-phases>
            @foreach ($launchPhases as $phaseKey => $phase)
                <div class="bs-pipe-phase-box" data-bs-pipe-phase-card="{{ $phaseKey }}">
                    <span class="bs-series-tag">{{ $phase['days_range'] }}</span>
                    <h3>{{ $phase['label'] }}</h3>
                    <p class="bs-pipe-phase-dates" data-bs-pipe-phase-dates="{{ $phaseKey }}">
                        @if ($phase['start_date'] && $phase['end_date'])
                            {{ \Carbon\Carbon::parse($phase['start_date'])->format('d/m/Y') }} &rarr; {{ \Carbon\Carbon::parse($phase['end_date'])->format('d/m/Y') }}
                        @else
                            Defina a data alvo acima para calcular as datas.
                        @endif
                    </p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="admin-card">
        <div class="bs-pipe-alert bs-pipe-alert--danger">
            <strong>Regras Antifraude da Amazon (Obrigatório para ARC Team):</strong>
            <ol class="bs-pipe-ordered-list">
                <li><strong>Nunca</strong> pedir avaliação positiva ou oferecer pagamento — sempre solicitar avaliação honesta e voluntária.</li>
                <li><strong>Evitar</strong> familiares próximos e contas conectadas na mesma rede Wi-Fi.</li>
                <li><strong>Distribuir</strong> os avisos e avaliações ao longo da primeira semana (evitar pico suspeito no mesmo dia).</li>
                <li>Para avaliar <strong>sem comprar na Amazon</strong>, a conta do leitor precisa ter gasto pelo menos <strong>CAD$ 50</strong> na Amazon nos últimos 12 meses.</li>
            </ol>
        </div>
    </div>

    <div class="admin-card">
        <h2 class="admin-card__title">Fase 1: Preparação e Aquecimento (Dias 1 a 21)</h2>
        @include('admin.book-studio.pipeline.partials.checklist-list', ['items' => $phase1Items, 'pipeline' => $pipeline])
    </div>

    <div class="admin-card">
        <h2 class="admin-card__title">Fase 2: Semana de Lançamento (Dias 22 a 30)</h2>
        @include('admin.book-studio.pipeline.partials.checklist-list', ['items' => $phase2Items, 'pipeline' => $pipeline])
    </div>

    <div class="admin-card">
        <h2 class="admin-card__title">Fase 3: Escala e Sazonalidade (Dias 31 a 60 em diante)</h2>
        @include('admin.book-studio.pipeline.partials.checklist-list', ['items' => $phase3Items, 'pipeline' => $pipeline])
    </div>

    <div class="admin-card">
        <div class="admin-section-header">
            <div>
                <h2 class="admin-card__title">Controle de Avaliadores (ARC Team)</h2>
                <p class="bs-card-desc">Meta: 20 a 30 avaliadores (pais cristãos, professores de escola dominical e famílias de homeschooling — Ontário/Canadá e EUA).</p>
            </div>
            <span class="bs-spec-chip">
                {{ $summary['arc_total'] }} cadastrados &middot; {{ $summary['arc_reviewed'] }} avaliaram &middot; {{ $summary['arc_verified'] }} Verified Purchase
            </span>
        </div>

        <form method="POST"
              action="{{ route('admin.book-studio.pipeline.arc.store', $pipeline->slug) }}"
              class="bs-pipe-crud-add">
            @csrf
            <div class="bs-pipe-crud-add__fields">
                <div class="admin-form-group">
                    <label for="arc-name">Nome *</label>
                    <input type="text" id="arc-name" name="name" class="admin-input" required placeholder="Ex: Sarah Miller">
                </div>
                <div class="admin-form-group">
                    <label for="arc-email">E-mail</label>
                    <input type="email" id="arc-email" name="email" class="admin-input" placeholder="sarah@example.com">
                </div>
                <div class="admin-form-group">
                    <label for="arc-location">Localização (Ontário/CA/EUA)</label>
                    <input type="text" id="arc-location" name="location" class="admin-input" placeholder="Ottawa, ON / Canadá">
                </div>
                <div class="admin-form-group">
                    <label for="arc-notes">Notas</label>
                    <input type="text" id="arc-notes" name="notes" class="admin-input" placeholder="Igreja / Homeschool">
                </div>
            </div>

            <div class="bs-pipe-crud-add__flags">
                <label class="admin-checkbox">
                    <input type="checkbox" name="pdf_sent" value="1">
                    <span>PDF Enviado</span>
                </label>
                <label class="admin-checkbox">
                    <input type="checkbox" name="reviewed_on_amazon" value="1">
                    <span>Avaliou na Amazon</span>
                </label>
                <label class="admin-checkbox">
                    <input type="checkbox" name="verified_purchase" value="1">
                    <span>Selo Verified Purchase</span>
                </label>
                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">+ Adicionar Avaliador</button>
            </div>
        </form>

        @if ($pipeline->arcReviewers->isEmpty())
            <p class="bs-empty-state">Nenhum avaliador no ARC Team ainda. Adicione os primeiros contatos acima.</p>
        @else
            <div class="bs-pipe-records-list">
                @foreach ($pipeline->arcReviewers as $reviewer)
                    <div class="bs-pipe-record-row">
                        <form method="POST"
                              action="{{ route('admin.book-studio.pipeline.arc.update', ['pipeline' => $pipeline->slug, 'reviewer' => $reviewer->id]) }}"
                              class="bs-pipe-record-form">
                            @csrf
                            @method('PUT')
                            <div class="bs-pipe-record-inputs">
                                <input type="text" name="name" class="admin-input" value="{{ $reviewer->name }}" required aria-label="Nome do avaliador">
                                <input type="email" name="email" class="admin-input" value="{{ $reviewer->email }}" placeholder="E-mail" aria-label="E-mail">
                                <input type="text" name="location" class="admin-input" value="{{ $reviewer->location }}" placeholder="Localização" aria-label="Localização">
                                <input type="text" name="notes" class="admin-input" value="{{ $reviewer->notes }}" placeholder="Notas" aria-label="Notas">
                            </div>
                            <div class="bs-pipe-record-checks">
                                <label class="admin-checkbox">
                                    <input type="checkbox" name="pdf_sent" value="1" @checked($reviewer->pdf_sent)>
                                    <span>PDF Enviado</span>
                                </label>
                                <label class="admin-checkbox">
                                    <input type="checkbox" name="reviewed_on_amazon" value="1" @checked($reviewer->reviewed_on_amazon)>
                                    <span>Avaliou</span>
                                </label>
                                <label class="admin-checkbox">
                                    <input type="checkbox" name="verified_purchase" value="1" @checked($reviewer->verified_purchase)>
                                    <span>Verified Purchase</span>
                                </label>
                                <button type="submit" class="admin-btn admin-btn--sm">Salvar</button>
                            </div>
                        </form>
                        <form method="POST"
                              action="{{ route('admin.book-studio.pipeline.arc.destroy', ['pipeline' => $pipeline->slug, 'reviewer' => $reviewer->id]) }}"
                              data-confirm="Remover {{ $reviewer->name }} do ARC Team?"
                              class="bs-pipe-record-delete">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Excluir</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
