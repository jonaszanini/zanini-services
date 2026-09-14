@props([
    'id',
    'title',
    'open' => false,
])

<div
    class="admin-modal{{ $open ? ' is-open' : '' }}"
    id="{{ $id }}"
    data-modal
    @if ($open) data-modal-open-on-load @endif
>
    <div class="admin-modal__backdrop" data-modal-close tabindex="-1"></div>
    <div
        class="admin-modal__dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $id }}-title"
    >
        <div class="admin-modal__header">
            <h2 id="{{ $id }}-title" class="admin-modal__title">{{ $title }}</h2>
            <button type="button" class="admin-modal__close" data-modal-close aria-label="Close">
                &times;
            </button>
        </div>
        <div class="admin-modal__body">
            {{ $slot }}
        </div>
    </div>
</div>
