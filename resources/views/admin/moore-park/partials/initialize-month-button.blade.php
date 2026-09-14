@if ($canInitializeMonth)
    <form method="POST" action="{{ route('admin.moore-park.transactions.initialize-month') }}" class="mp-initialize-month">
        @csrf
        <input type="hidden" name="month" value="{{ $month->format('Y-m-d') }}">
        <input type="hidden" name="redirect" value="{{ $redirect }}">
        <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">
            Initialize {{ $month->format('F') }}
        </button>
    </form>
@else
    <div class="mp-initialize-month">
        <button
            type="button"
            class="admin-btn admin-btn--primary admin-btn--sm"
            disabled
            aria-disabled="true"
            title="Already initialized for {{ $month->format('F Y') }}"
        >
            Initialize {{ $month->format('F') }}
        </button>
    </div>
@endif
