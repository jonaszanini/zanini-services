{{--
  Click-to-open help. Expects $text. Optional $label (button name) and $align (end).
--}}
@php
    static $infoTipSequence = 0;
    $infoTipSequence++;
    $infoTipId = 'info-tip-'.$infoTipSequence;
    $infoTipAlign = ($align ?? '') === 'end' ? ' admin-info--end' : '';
@endphp
<span class="admin-info{{ $infoTipAlign }}" data-info-tip>
    <button
        type="button"
        class="admin-info__button"
        data-info-tip-button
        aria-expanded="false"
        aria-controls="{{ $infoTipId }}"
        aria-label="{{ $label ?? 'More information' }}"
    >
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M12 11v6"></path>
            <path d="M12 8h.01"></path>
        </svg>
    </button>
    <span id="{{ $infoTipId }}" class="admin-info__panel" data-info-tip-panel hidden>{{ $text }}</span>
</span>
