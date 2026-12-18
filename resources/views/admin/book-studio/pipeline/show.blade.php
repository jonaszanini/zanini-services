@extends('admin.layouts.app')

@section('heading', 'Esteira de Produção — ' . $pipeline->name)
@section('subtitle', 'Da criação editorial até publicação dual (Amazon KDP + Lulu Direct), lançamento de 60 dias, orgânico e Ads')

@section('content')
    @include('admin.book-studio.partials.subnav')

    <div class="bs-pipeline"
         data-bs-pipeline
         data-bs-pipeline-slug="{{ $pipeline->slug }}"
         data-bs-csrf="{{ csrf_token() }}"
         data-bs-active-stage="{{ $activeStage }}">

        {{-- Summary Dashboard --}}
        <div class="admin-stat-grid">
            <div class="admin-stat">
                <div class="admin-stat__label">Progresso do Lote</div>
                <div class="admin-stat__value" data-bs-pipe-overall-pct>{{ $summary['overall_percent'] }}%</div>
                <div class="admin-stat__sub">
                    <span data-bs-pipe-completed-count>{{ $summary['completed_items'] }}</span> / <span data-bs-pipe-total-count>{{ $summary['total_items'] }}</span> itens concluídos
                </div>
            </div>

            <div class="admin-stat">
                <div class="admin-stat__label">Etapa Atual Ativa</div>
                <div class="admin-stat__value bs-pipe-stat-stage" data-bs-pipe-current-stage-label>{{ $summary['current_stage_label'] }}</div>
                <div class="admin-stat__sub">{{ $pipeline->scopeLabel() }}</div>
            </div>

            <div class="admin-stat">
                <div class="admin-stat__label">ARC Team Confirmados</div>
                <div class="admin-stat__value {{ $summary['arc_total'] > 0 ? 'admin-stat__value--positive' : '' }}">{{ $summary['arc_total'] }}</div>
                <div class="admin-stat__sub">{{ $summary['arc_reviewed'] }} avaliaram &middot; {{ $summary['arc_verified'] }} Verified</div>
            </div>

            <div class="admin-stat">
                <div class="admin-stat__label">Kits Enviados (Parceiros)</div>
                <div class="admin-stat__value">{{ $summary['kits_sent'] }}</div>
                <div class="admin-stat__sub">{{ $summary['partners_total'] }} parceiros &middot; {{ $summary['partners_posted'] }} postados</div>
            </div>
        </div>

        {{-- Overall Progress + Pipeline Switcher --}}
        <section class="admin-card bs-pipe-toolbar-card">
            <div class="bs-pipe-toolbar">
                <div class="bs-pipe-toolbar__select">
                    <label for="bs-pipeline-jump" class="sr-only">Selecionar esteira</label>
                    <select id="bs-pipeline-jump" class="admin-select" data-bs-pipeline-jump>
                        @foreach ($allPipelines as $otherPipeline)
                            <option value="{{ route('admin.book-studio.pipeline.show', $otherPipeline->slug) }}" @selected($otherPipeline->id === $pipeline->id)>
                                {{ $otherPipeline->name }} ({{ $otherPipeline->scopeLabel() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="bs-pipe-toolbar__actions">
                    <button type="button" class="admin-btn admin-btn--sm" data-modal-open="bs-manage-books-modal">
                        Gerenciar Livros ({{ $pipelineBooks->count() }})
                    </button>
                    <button type="button" class="admin-btn admin-btn--primary admin-btn--sm" data-modal-open="bs-new-pipeline-modal">
                        + Nova Esteira (Lote 3 Livros / Individual)
                    </button>
                </div>
            </div>

            <div class="bs-progress bs-progress--studio">
                <div class="bs-progress__header">
                    <span>Progresso Geral da Esteira (<strong data-bs-pipe-overall-pct-bar>{{ $summary['overall_percent'] }}%</strong>)</span>
                    <span>
                        Livros:
                        @forelse ($pipelineBooks as $b)
                            <strong>{{ $b->code }}</strong>@if (!$loop->last), @endif
                        @empty
                            Nenhum
                        @endforelse
                    </span>
                </div>
                <div class="bs-progress__track" role="progressbar" aria-valuenow="{{ $summary['overall_percent'] }}" aria-valuemin="0" aria-valuemax="100" data-bs-pipe-progress-bar>
                    <div class="bs-progress__fill {{ $summary['overall_percent'] === 100 ? 'is-complete' : '' }}" style="width: {{ $summary['overall_percent'] }}%" data-bs-pipe-progress-fill></div>
                </div>
            </div>

            {{-- 7-Stage Navigation Tabs --}}
            <nav class="bs-pipe-stages-nav" aria-label="Etapas da esteira" data-bs-stage-tabs>
                @foreach ($summary['stages'] as $stageNum => $stageMeta)
                    <button type="button"
                            class="bs-pipe-stage-tab {{ $activeStage === $stageNum ? 'is-active' : '' }} {{ $stageMeta['is_complete'] ? 'is-complete' : '' }}"
                            data-bs-stage-tab="{{ $stageNum }}"
                            aria-pressed="{{ $activeStage === $stageNum ? 'true' : 'false' }}">
                        <span class="bs-pipe-stage-tab__label">{{ $stageMeta['short'] }}</span>
                        <span class="bs-pipe-stage-tab__count" data-bs-stage-tab-count="{{ $stageNum }}">
                            {{ $stageMeta['completed'] }}/{{ $stageMeta['total'] }}
                        </span>
                    </button>
                @endforeach
            </nav>
        </section>

        {{-- 7 Stage Panels --}}
        @foreach ($summary['stages'] as $stageNum => $stageMeta)
            <section class="bs-pipe-stage-panel"
                     data-bs-stage-panel="{{ $stageNum }}"
                     @if ($activeStage !== $stageNum) hidden @endif>
                <div class="bs-pipe-stage-banner">
                    <h2>{{ $stageMeta['title'] }}</h2>
                    <p>{{ $stageMeta['subtitle'] }}</p>
                </div>

                @include('admin.book-studio.pipeline.partials.stage-' . $stageNum)
            </section>
        @endforeach

        {{-- Modal: Create New Pipeline (Bundle of 3 Books or Individual Book) --}}
        <x-admin-modal id="bs-new-pipeline-modal" title="Nova Esteira de Produção">
            <form method="POST" action="{{ route('admin.book-studio.pipeline.store') }}" data-bs-new-pipeline-form>
                @csrf

                <div class="admin-form-group">
                    <label for="new-pipe-name">Nome da Esteira / Coleção *</label>
                    <input type="text"
                           id="new-pipe-name"
                           name="name"
                           class="admin-input"
                           required
                           placeholder="Ex: Lote 2 — Série Bondade (L06, L07, L08)">
                </div>

                <div class="admin-form-group">
                    <label for="new-pipe-scope">Tipo de Esteira *</label>
                    <select id="new-pipe-scope" name="scope_type" class="admin-select" data-bs-new-pipe-scope>
                        <option value="bundle">Coleção / Lote (3 Livros)</option>
                        <option value="book">Livro Individual</option>
                    </select>
                </div>

                <div class="admin-form-group" data-bs-new-pipe-bundle-group>
                    <label>Livros do Lote (selecione até 3 ou mais livros)</label>
                    <div class="bs-pipe-book-checkboxes">
                        @foreach ($allBooks as $b)
                            <label class="admin-checkbox">
                                <input type="checkbox"
                                       name="book_codes[]"
                                       value="{{ $b->code }}"
                                       @checked(in_array($b->code, ['L01', 'L02', 'L03'], true))>
                                <span><strong>{{ $b->code }}</strong> &mdash; {{ \Illuminate\Support\Str::limit($b->title, 42) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="admin-form-group" data-bs-new-pipe-single-group hidden>
                    <label for="new-pipe-book-id">Livro Individual</label>
                    <select id="new-pipe-book-id" name="book_id" class="admin-select">
                        @foreach ($allBooks as $b)
                            <option value="{{ $b->id }}">{{ $b->code }} — {{ $b->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="admin-form-group">
                    <label for="new-pipe-launch-date">Data Alvo de Lançamento (opcional)</label>
                    <input type="date" id="new-pipe-launch-date" name="launch_target_date" class="admin-input">
                </div>

                <div class="admin-form-actions">
                    <button type="submit" class="admin-btn admin-btn--primary">Criar Esteira (7 Etapas)</button>
                    <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancelar</button>
                </div>
            </form>
        </x-admin-modal>

        {{-- Modal: Manage Linked Books in This Pipeline --}}
        <x-admin-modal id="bs-manage-books-modal" title="Gerenciar Livros desta Esteira">
            <div class="bs-pipe-alert bs-pipe-alert--info">
                <strong>Segurança do Catálogo:</strong> Desmarcar um livro remove apenas o vínculo com esta esteira. O livro, suas páginas, imagens e ISBNs permanecem intactos no catálogo do Book Studio.
            </div>

            <form method="POST" action="{{ route('admin.book-studio.pipeline.books.sync', $pipeline->slug) }}" data-bs-manage-books-form>
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_stage" value="{{ $activeStage }}" data-bs-pipe-redirect-stage>

                <div class="admin-form-group">
                    <label>Livros vinculados a esta esteira ({{ $pipelineBooks->count() }} selecionados)</label>
                    <div class="bs-pipe-book-checkboxes">
                        @foreach ($allBooks as $b)
                            <label class="admin-checkbox">
                                <input type="checkbox"
                                       name="book_codes[]"
                                       value="{{ $b->code }}"
                                       @checked(in_array($b->code, $linkedBookCodes, true))>
                                <span><strong>{{ $b->code }}</strong> &mdash; {{ \Illuminate\Support\Str::limit($b->title, 52) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="admin-form-actions">
                    <button type="submit" class="admin-btn admin-btn--primary">Salvar Livros da Esteira</button>
                    <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancelar</button>
                </div>
            </form>
        </x-admin-modal>
    </div>
@endsection
