@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Manage assignment')

@section('content')
    <div class="admin-card admin-card--narrow">
        <div class="admin-card__title">{{ $assignment->guest->name }} &middot; {{ $assignment->room->name }}</div>
        <p class="admin-form-help">
            Moved in {{ $assignment->start_date->format('M j, Y') }}
            &middot; {{ $assignment->rentLabel() }}
            @if (! $assignment->is_long_term && $assignment->isWholePeriodPricing())
                (flat stay price)
            @elseif (! $assignment->is_long_term)
                (short-term monthly)
            @endif
        </p>

        @if ($assignment->deposit)
            <p class="admin-form-help">
                Last-month deposit:
                <span class="admin-badge admin-badge--{{ $assignment->deposit->status }}">{{ ucfirst($assignment->deposit->status) }}</span>
                ${{ number_format($assignment->deposit->amount, 2) }}
            </p>
        @endif

        <form method="POST" action="{{ route('admin.moore-park.assignments.update', $assignment) }}" id="assignment-form">
            @method('PUT')
            @csrf

            <div class="admin-form-group" data-end-date-group>
                <label for="end_date">Move-out date</label>
                <input id="end_date" name="end_date" type="date" class="admin-input @error('end_date') admin-input--error @enderror" value="{{ old('end_date', optional($assignment->end_date)->format('Y-m-d')) }}">
                @error('end_date')
                    <div class="admin-form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="admin-form-group">
                <label class="admin-checkbox">
                    <input type="hidden" name="is_long_term" value="0">
                    <input type="checkbox" name="is_long_term" value="1" data-long-term @checked(old('is_long_term', $assignment->is_long_term))>
                    Long term (no fixed end date)
                </label>
            </div>

            <div class="admin-form-group" data-monthly-rent-group>
                <label for="monthly_rent">Monthly rent for this guest (CAD)</label>
                @include('admin.partials.currency-input', [
                    'name' => 'monthly_rent',
                    'id' => 'monthly_rent',
                    'value' => old('monthly_rent', $assignment->monthly_rent),
                    'extraAttributes' => 'data-monthly-rent',
                ])
                <div class="admin-form-help" data-long-term-rent-help>
                    For roommates, set each person's share of the room rent.
                </div>
                @error('monthly_rent')
                    <div class="admin-form-error">{{ $message }}</div>
                @enderror
            </div>

            <div data-short-term-pricing>
                <div class="admin-card__title" style="margin-top: 8px;">Short-term pricing</div>

                <div class="admin-form-group">
                    <label class="admin-checkbox">
                        <input
                            type="radio"
                            name="rent_pricing_mode"
                            value="{{ \App\Models\MoorePark\Assignment::PRICING_MONTHLY }}"
                            data-pricing-mode
                            @checked(old('rent_pricing_mode', $assignment->rent_pricing_mode ?: \App\Models\MoorePark\Assignment::PRICING_MONTHLY) === \App\Models\MoorePark\Assignment::PRICING_MONTHLY)
                        >
                        Monthly rate (prorated for partial months)
                    </label>
                    <label class="admin-checkbox">
                        <input
                            type="radio"
                            name="rent_pricing_mode"
                            value="{{ \App\Models\MoorePark\Assignment::PRICING_WHOLE_PERIOD }}"
                            data-pricing-mode
                            @checked(old('rent_pricing_mode', $assignment->rent_pricing_mode) === \App\Models\MoorePark\Assignment::PRICING_WHOLE_PERIOD)
                        >
                        Flat price for the whole stay
                    </label>
                </div>

                <div class="admin-form-group" data-period-rent-group hidden>
                    <label for="period_rent">Total rent for the whole stay (CAD)</label>
                    @include('admin.partials.currency-input', [
                        'name' => 'period_rent',
                        'id' => 'period_rent',
                        'value' => old('period_rent', $assignment->period_rent),
                        'extraAttributes' => 'data-period-rent',
                    ])
                    @error('period_rent')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="admin-form-group">
                <label class="admin-checkbox">
                    <input type="hidden" name="paid_last_month_upfront" value="0">
                    <input type="checkbox" name="paid_last_month_upfront" value="1" @checked(old('paid_last_month_upfront', $assignment->paid_last_month_upfront))>
                    Paid last month's rent upfront
                </label>
            </div>

            @unless ($assignment->deposit && ! $assignment->deposit->isHeld())
                <div class="admin-form-group">
                    <label for="deposit_amount">Last-month deposit amount (CAD)</label>
                    @include('admin.partials.currency-input', [
                        'name' => 'deposit_amount',
                        'id' => 'deposit_amount',
                        'value' => old('deposit_amount', optional($assignment->deposit)->amount),
                        'allowEmpty' => true,
                        'placeholder' => 'Defaults to the monthly rent',
                    ])
                </div>
            @endunless

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Save</button>
                <a href="{{ route('admin.moore-park.rooms.index') }}" class="admin-btn admin-btn--ghost">Cancel</a>
            </div>
        </form>
    </div>

    @if ($assignment->isActive())
        <div class="admin-card admin-card--narrow">
            <div class="admin-card__title">End This Assignment</div>
            <p class="admin-form-help">Use this if the guest is moving out now (or already left). Any held deposit is released and should be refunded manually via the Dashboard if applicable.</p>
            <form method="POST" action="{{ route('admin.moore-park.assignments.end', $assignment) }}" onsubmit="return confirm('End this assignment now?');">
                @csrf
                <button type="submit" class="admin-btn admin-btn--danger">End Assignment Now</button>
            </form>
        </div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('assignment-form');
    if (!form) return;

    var longTerm = form.querySelector('[data-long-term]');
    var shortTermPricing = form.querySelector('[data-short-term-pricing]');
    var monthlyGroup = form.querySelector('[data-monthly-rent-group]');
    var periodGroup = form.querySelector('[data-period-rent-group]');
    var monthlyInput = form.querySelector('[data-monthly-rent]');
    var periodInput = form.querySelector('[data-period-rent]');
    var endDateInput = form.querySelector('#end_date');
    var pricingModes = form.querySelectorAll('[data-pricing-mode]');
    var longTermHelp = form.querySelector('[data-long-term-rent-help]');

    function selectedPricingMode() {
        var checked = form.querySelector('[data-pricing-mode]:checked');
        return checked ? checked.value : 'monthly';
    }

    function refresh() {
        var isLongTerm = longTerm.checked;
        shortTermPricing.hidden = isLongTerm;
        if (longTermHelp) longTermHelp.hidden = !isLongTerm;

        if (isLongTerm) {
            endDateInput.removeAttribute('required');
            monthlyGroup.hidden = false;
            monthlyInput.removeAttribute('required');
            periodInput.removeAttribute('required');
            return;
        }

        endDateInput.setAttribute('required', 'required');

        var mode = selectedPricingMode();
        var isMonthly = mode === 'monthly';
        monthlyGroup.hidden = !isMonthly;
        periodGroup.hidden = isMonthly;

        if (isMonthly) {
            monthlyInput.setAttribute('required', 'required');
            periodInput.removeAttribute('required');
        } else {
            periodInput.setAttribute('required', 'required');
            monthlyInput.removeAttribute('required');
        }
    }

    longTerm.addEventListener('change', refresh);
    pricingModes.forEach(function (el) {
        el.addEventListener('change', refresh);
    });

    refresh();
})();
</script>
@endpush
