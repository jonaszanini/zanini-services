<div class="bs-pipe-checklist" data-bs-pipe-checklist>
    @foreach ($items as $item)
        <form method="POST"
              action="{{ route('admin.book-studio.pipeline.checklist.update', ['pipeline' => $pipeline->slug, 'item' => $item->id]) }}"
              class="bs-pipe-check-item {{ $item->is_completed ? 'is-done' : '' }}"
              data-bs-pipe-item="{{ $item->id }}"
              data-bs-pipe-stage="{{ $item->stage_number }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="is_completed" value="0">

            <div class="bs-pipe-check-item__main">
                <label class="bs-pipe-check-label">
                    <input type="checkbox"
                           name="is_completed"
                           value="1"
                           class="bs-pipe-check-input"
                           data-bs-pipe-checkbox
                           @checked($item->is_completed)>
                    <span class="bs-pipe-check-title">{{ $item->title }}</span>
                </label>

                <div class="bs-pipe-check-meta">
                    <span class="admin-badge {{ $item->is_completed ? 'admin-badge--active' : 'admin-badge--archived' }}"
                          data-bs-pipe-item-badge>
                        {{ $item->is_completed ? 'Concluído' : 'Pendente' }}
                    </span>
                    <span class="bs-pipe-check-date" data-bs-pipe-item-date>
                        @if ($item->is_completed && $item->completed_at)
                            em {{ $item->completed_at->format('d/m/Y H:i') }}
                        @endif
                    </span>
                </div>
            </div>

            <div class="bs-pipe-check-item__notes">
                <label for="pipe-note-{{ $item->id }}" class="sr-only">Notas do item</label>
                <input type="text"
                       id="pipe-note-{{ $item->id }}"
                       name="notes"
                       class="admin-input bs-pipe-note-input"
                       value="{{ $item->notes }}"
                       placeholder="Notas opcionais (links, observações, datas...)"
                       data-bs-pipe-note>
                <button type="submit" class="admin-btn admin-btn--sm" data-bs-pipe-save-btn>
                    Salvar Nota
                </button>
                <span class="bs-save-status" data-bs-pipe-save-status role="status"></span>
            </div>
        </form>
    @endforeach
</div>
