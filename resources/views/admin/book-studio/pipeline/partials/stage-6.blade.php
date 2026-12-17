<div class="bs-pipe-stage-grid">
    <div class="bs-pipe-guide-grid">
        <div class="admin-card bs-pipe-guide-card">
            <h2 class="admin-card__title">Instagram Reels, TikTok e YouTube Shorts</h2>
            <p class="bs-card-desc">Vídeos curtos de <strong>15 a 30 segundos</strong> focados na dor dos pais na rotina noturna, mostrando o livro físico real sendo folheado.</p>

            <div class="bs-pipe-copy-block">
                <div class="bs-pipe-copy-block__text">Does your child fear the dark at bedtime? Instead of just saying not to be afraid, read this story together</div>
                <button type="button"
                        class="admin-btn admin-btn--sm"
                        data-bs-copy-text="Does your child fear the dark at bedtime? Instead of just saying not to be afraid, read this story together">
                    Copiar Gancho 1
                </button>
            </div>

            <div class="bs-pipe-copy-block">
                <div class="bs-pipe-copy-block__text">3 faith based books to replace screens before bed</div>
                <button type="button"
                        class="admin-btn admin-btn--sm"
                        data-bs-copy-text="3 faith based books to replace screens before bed">
                    Copiar Gancho 2
                </button>
            </div>
        </div>

        <div class="admin-card bs-pipe-guide-card">
            <h2 class="admin-card__title">Pinterest (Foco Canadá e EUA)</h2>
            <p class="bs-card-desc">Rotina de pins diários apontando diretamente para a página do <strong>pacote de 3 livros</strong>.</p>
            <div class="bs-pipe-copy-block">
                <div class="bs-pipe-copy-block__text">Christian bedtime stories, Bible books for kids ages 4 to 8, Christian homeschool books, faith based books for kids about fear</div>
                <button type="button"
                        class="admin-btn admin-btn--sm"
                        data-bs-copy-text="Christian bedtime stories, Bible books for kids ages 4 to 8, Christian homeschool books, faith based books for kids about fear">
                    Copiar Palavras-chave
                </button>
            </div>
        </div>

        <div class="admin-card bs-pipe-guide-card">
            <h2 class="admin-card__title">Microinfluenciadores (5k a 30k seguidores)</h2>
            <p class="bs-card-desc">Enviar o kit físico de 3 livros (custo aprox. <strong>CAD$ 17,25 de impressão + frete</strong> no Standard Color) para <strong>15 a 20 perfis</strong> de maternidade cristã e homeschooling (priorizando Ontário e Canadá, depois EUA) em troca de Stories ou Reels lendo com os filhos.</p>
            <div class="bs-pipe-copy-block">
                <div class="bs-pipe-copy-block__text">Hi! We'd love to gift your family our 3-book Christian bedtime storybook bundle (ages 3-8) — no pressure, just an honest share if your kids enjoy reading them together!</div>
                <button type="button"
                        class="admin-btn admin-btn--sm"
                        data-bs-copy-text="Hi! We'd love to gift your family our 3-book Christian bedtime storybook bundle (ages 3-8) — no pressure, just an honest share if your kids enjoy reading them together!">
                    Copiar Convite DM
                </button>
            </div>
        </div>

        <div class="admin-card bs-pipe-guide-card">
            <h2 class="admin-card__title">Igrejas Locais e Ministérios Infantis</h2>
            <p class="bs-card-desc">Abordar igrejas em <strong>Ontário e no Canadá</strong> oferecendo kits de 3 livros com condição especial para salas de aula, presentes de aniversário e cerimônias de dedicação de bebês.</p>
            <div class="bs-pipe-copy-block">
                <div class="bs-pipe-copy-block__text">Special church &amp; kids ministry bundle pricing available for Sunday School classrooms, baby dedications, and birthday gifts in Ontario &amp; across Canada.</div>
                <button type="button"
                        class="admin-btn admin-btn--sm"
                        data-bs-copy-text="Special church &amp; kids ministry bundle pricing available for Sunday School classrooms, baby dedications, and birthday gifts in Ontario &amp; across Canada.">
                    Copiar Texto Igrejas
                </button>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <h2 class="admin-card__title">Checklist Recorrente de Divulgação Orgânica</h2>
        @include('admin.book-studio.pipeline.partials.checklist-list', [
            'items' => $itemsByStage->get(6, collect()),
            'pipeline' => $pipeline,
        ])
    </div>

    <div class="admin-card">
        <div class="admin-section-header">
            <div>
                <h2 class="admin-card__title">Prospecção de Parceiros (Microinfluenciadores e Igrejas)</h2>
                <p class="bs-card-desc">Gerencie contatos, envio de kits físicos (CAD$ 17,25 + frete) e publicações fechadas.</p>
            </div>
            <span class="bs-spec-chip">
                {{ $summary['partners_total'] }} parceiros &middot; {{ $summary['kits_sent'] }} kits enviados &middot; {{ $summary['partners_posted'] }} postados/fechados
            </span>
        </div>

        <div class="bs-filter-pills" data-bs-pipe-partner-filters>
            <button type="button" class="bs-pill is-active" data-bs-partner-filter="all">Todos ({{ $pipeline->outreachPartners->count() }})</button>
            <button type="button" class="bs-pill" data-bs-partner-filter="influencer">Microinfluenciadores</button>
            <button type="button" class="bs-pill" data-bs-partner-filter="church">Igrejas / Ministérios</button>
        </div>

        <form method="POST"
              action="{{ route('admin.book-studio.pipeline.partners.store', $pipeline->slug) }}"
              class="bs-pipe-crud-add">
            @csrf
            <div class="bs-pipe-crud-add__fields">
                <div class="admin-form-group">
                    <label for="partner-type">Tipo *</label>
                    <select id="partner-type" name="partner_type" class="admin-select" required>
                        @foreach ($partnerTypes as $tKey => $tLabel)
                            <option value="{{ $tKey }}">{{ $tLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-form-group">
                    <label for="partner-name">Nome *</label>
                    <input type="text" id="partner-name" name="name" class="admin-input" required placeholder="@gracehomeschool ou Harvest Church">
                </div>
                <div class="admin-form-group">
                    <label for="partner-channel">Canal / Cidade</label>
                    <input type="text" id="partner-channel" name="channel_or_city" class="admin-input" placeholder="Instagram / Toronto, ON">
                </div>
                <div class="admin-form-group">
                    <label for="partner-size">Seguidores ou Tamanho</label>
                    <input type="text" id="partner-size" name="audience_size" class="admin-input" placeholder="14k seguidores / 120 crianças">
                </div>
                <div class="admin-form-group">
                    <label for="partner-status">Status do Contato</label>
                    <select id="partner-status" name="contact_status" class="admin-select">
                        @foreach ($contactStatuses as $sKey => $sLabel)
                            <option value="{{ $sKey }}">{{ $sLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="bs-pipe-crud-add__flags">
                <label class="admin-checkbox">
                    <input type="checkbox" name="kit_sent" value="1">
                    <span>Kit Enviado</span>
                </label>
                <label class="admin-checkbox">
                    <input type="checkbox" name="posted_or_closed" value="1">
                    <span>Postado / Fechado</span>
                </label>
                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">+ Adicionar Parceiro</button>
            </div>
        </form>

        @if ($pipeline->outreachPartners->isEmpty())
            <p class="bs-empty-state">Nenhum parceiro cadastrado ainda. Use o formulário acima para iniciar sua lista.</p>
        @else
            <div class="bs-pipe-records-list">
                @foreach ($pipeline->outreachPartners as $partner)
                    <div class="bs-pipe-record-row" data-bs-partner-row="{{ $partner->partner_type }}">
                        <form method="POST"
                              action="{{ route('admin.book-studio.pipeline.partners.update', ['pipeline' => $pipeline->slug, 'partner' => $partner->id]) }}"
                              class="bs-pipe-record-form">
                            @csrf
                            @method('PUT')
                            <div class="bs-pipe-record-inputs">
                                <select name="partner_type" class="admin-select" aria-label="Tipo de parceiro">
                                    @foreach ($partnerTypes as $tKey => $tLabel)
                                        <option value="{{ $tKey }}" @selected($partner->partner_type === $tKey)>{{ $tLabel }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="name" class="admin-input" value="{{ $partner->name }}" required aria-label="Nome do parceiro">
                                <input type="text" name="channel_or_city" class="admin-input" value="{{ $partner->channel_or_city }}" placeholder="Canal / Cidade" aria-label="Canal ou Cidade">
                                <input type="text" name="audience_size" class="admin-input" value="{{ $partner->audience_size }}" placeholder="Seguidores / Tamanho" aria-label="Seguidores ou Tamanho">
                                <select name="contact_status" class="admin-select" aria-label="Status do contato">
                                    @foreach ($contactStatuses as $sKey => $sLabel)
                                        <option value="{{ $sKey }}" @selected($partner->contact_status === $sKey)>{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="bs-pipe-record-checks">
                                <label class="admin-checkbox">
                                    <input type="checkbox" name="kit_sent" value="1" @checked($partner->kit_sent)>
                                    <span>Kit Enviado</span>
                                </label>
                                <label class="admin-checkbox">
                                    <input type="checkbox" name="posted_or_closed" value="1" @checked($partner->posted_or_closed)>
                                    <span>Postado / Fechado</span>
                                </label>
                                <button type="submit" class="admin-btn admin-btn--sm">Salvar</button>
                            </div>
                        </form>
                        <form method="POST"
                              action="{{ route('admin.book-studio.pipeline.partners.destroy', ['pipeline' => $pipeline->slug, 'partner' => $partner->id]) }}"
                              data-confirm="Remover parceiro {{ $partner->name }}?"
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
