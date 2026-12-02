@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Manage assignment')

@section('content')
    <div class="admin-card admin-card--narrow">
        <div class="admin-card__title">{{ $assignment->guest->displayName() }} &middot; {{ $assignment->room->name }}</div>
        <p class="admin-form-help">
            Moved in {{ $assignment->start_date->format('M j, Y') }}
            &middot; {{ $assignment->rentLabel() }}
            @if (! $assignment->is_long_term && $assignment->isWholePeriodPricing())
                (flat stay price)
            @elseif (! $assignment->is_long_term && $assignment->isDailyPricing())
                (short-term daily)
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

        <form method="POST" action="{{ route('admin.moore-park.assignments.update', $assignment) }}" id="assignment-form" data-start-date="{{ $assignment->start_date->format('Y-m-d') }}" data-original-monthly-rent="{{ number_format((float) $assignment->monthly_rent, 2, '.', '') }}">
            @method('PUT')
            @csrf

            <div class="admin-form-group" data-end-date-group>
                <div class="admin-label-row">
                    <label for="end_date">Move-out date</label>
                    @include('admin.partials.info-tip', [
                        'align' => 'end',
                        'label' => 'About move-out and rent lines',
                        'text' => 'Saving a move-out date removes unpaid pending rent for later months. The move-out month is left as is, so you can edit or remove it.',
                    ])
                </div>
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
                    'dataAttribute' => 'monthly-rent',
                ])
                <div class="admin-form-help" data-long-term-rent-help>
                    For roommates, set each person's share of the room rent.
                </div>
                @error('monthly_rent')
                    <div class="admin-form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="admin-form-group" data-rent-effective-group @if (! $errors->has('rent_effective_on')) hidden @endif>
                <div class="admin-label-row">
                    <label for="rent_effective_on">Rent change takes effect</label>
                    @include('admin.partials.info-tip', [
                        'align' => 'end',
                        'label' => 'About rent rate changes',
                        'text' => 'Unpaid pending or partial rent from this month onward is updated to the new amount. Earlier months stay as they are. Fully paid months are not changed.',
                    ])
                </div>
                <input id="rent_effective_on" name="rent_effective_on" type="date" class="admin-input @error('rent_effective_on') admin-input--error @enderror" value="{{ old('rent_effective_on', now()->startOfMonth()->format('Y-m-d')) }}">
                @error('rent_effective_on')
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
                            value="{{ \App\Models\MoorePark\Assignment::PRICING_DAILY }}"
                            data-pricing-mode
                            @checked(old('rent_pricing_mode', $assignment->rent_pricing_mode) === \App\Models\MoorePark\Assignment::PRICING_DAILY)
                        >
                        Daily rate (nights × rate)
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

                <div class="admin-form-group" data-daily-rent-group hidden>
                    <label for="daily_rent">Daily rate (CAD)</label>
                    @include('admin.partials.currency-input', [
                        'name' => 'daily_rent',
                        'id' => 'daily_rent',
                        'value' => old('daily_rent', $assignment->daily_rent),
                        'dataAttribute' => 'daily-rent',
                    ])
                    <div class="admin-form-help">Move-out day is not billed — Aug 21 to Sep 3 is 13 nights.</div>
                    <div class="admin-form-help" data-daily-rent-preview></div>
                    @error('daily_rent')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="admin-form-group" data-period-rent-group hidden>
                    <label for="period_rent">Total rent for the whole stay (CAD)</label>
                    @include('admin.partials.currency-input', [
                        'name' => 'period_rent',
                        'id' => 'period_rent',
                        'value' => old('period_rent', $assignment->period_rent),
                        'dataAttribute' => 'period-rent',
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
            <form method="POST" action="{{ route('admin.moore-park.assignments.end', $assignment) }}" data-confirm="End this assignment now?">
                @csrf
                <button type="submit" class="admin-btn admin-btn--danger">End Assignment Now</button>
            </form>
        </div>
    @endif
@endsection
