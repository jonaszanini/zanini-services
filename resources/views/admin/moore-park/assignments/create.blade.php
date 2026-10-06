@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Assign a guest to a room')

@section('content')
    <div class="admin-card admin-card--narrow">
        <form method="POST" action="{{ route('admin.moore-park.assignments.store') }}" id="assignment-form" data-usd-cad-rate="{{ $usdCadRate }}">
            @csrf

            <div class="admin-form-grid-2">
                <div class="admin-form-group">
                    <label for="room_id">Room</label>
                    <select id="room_id" name="room_id" class="admin-select @error('room_id') admin-input--error @enderror" data-rooms>
                        @foreach ($rooms as $room)
                            <option
                                value="{{ $room->id }}"
                                data-rent="{{ $room->rent_amount }}"
                                @selected(old('room_id', $assignment->room_id) == $room->id)
                            >
                                {{ $room->floorLabel() }} - {{ $room->name }} (${{ number_format($room->rent_amount, 2) }}/mo)
                            </option>
                        @endforeach
                    </select>
                    @error('room_id')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="admin-form-group">
                    <label for="guest_id">Guest</label>
                    <select id="guest_id" name="guest_id" class="admin-select @error('guest_id') admin-input--error @enderror" data-guest-select>
                        <option value="">Select a guest&hellip;</option>
                        <option value="{{ \App\Models\MoorePark\Guest::AIRBNB_SELECT_VALUE }}" @selected(old('guest_id') === \App\Models\MoorePark\Guest::AIRBNB_SELECT_VALUE)>Airbnb</option>
                        @foreach ($guests as $guest)
                            <option value="{{ $guest->id }}" @selected((string) old('guest_id') === (string) $guest->id)>{{ $guest->displayName() }}</option>
                        @endforeach
                    </select>
                    <div class="admin-form-help" data-regular-guest-help>
                        Guest not listed? <a href="{{ route('admin.moore-park.guests.create') }}">Add a new guest</a> first.
                        Rooms can have more than one guest (roommates).
                    </div>
                    @error('guest_id')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="admin-form-group" data-airbnb-name-group @if (old('guest_id') !== \App\Models\MoorePark\Guest::AIRBNB_SELECT_VALUE) hidden @endif>
                <label for="airbnb_guest_name">Airbnb guest name</label>
                <input
                    id="airbnb_guest_name"
                    name="airbnb_guest_name"
                    type="text"
                    class="admin-input @error('airbnb_guest_name') admin-input--error @enderror"
                    value="{{ old('airbnb_guest_name') }}"
                    maxlength="190"
                    autocomplete="name"
                    data-airbnb-guest-name
                >
                <div class="admin-form-help">Airbnb stays always keep this option in the list. Enter the traveler’s name for this booking.</div>
                @error('airbnb_guest_name')
                    <div class="admin-form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="admin-form-grid-2">
                <div class="admin-form-group">
                    <label for="start_date">Move-in date</label>
                    <input id="start_date" name="start_date" type="date" class="admin-input @error('start_date') admin-input--error @enderror" value="{{ old('start_date', $assignment->start_date) }}" required>
                    @error('start_date')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="admin-form-group" data-end-date-group>
                    <label for="end_date">Move-out date</label>
                    <input id="end_date" name="end_date" type="date" class="admin-input @error('end_date') admin-input--error @enderror" value="{{ old('end_date') }}">
                    @error('end_date')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="admin-form-group">
                <label class="admin-checkbox">
                    <input type="hidden" name="is_long_term" value="0">
                    <input type="checkbox" name="is_long_term" value="1" data-long-term @checked(old('is_long_term', $assignment->is_long_term))>
                    Long term (no fixed end date)
                </label>
            </div>

            <div class="admin-form-group" data-amount-currency-group @if (old('guest_id') !== \App\Models\MoorePark\Guest::AIRBNB_SELECT_VALUE) hidden @endif>
                <div class="admin-card__title" style="margin-top: 8px;">Amount currency</div>
                <p class="admin-form-help">Airbnb payouts are often in USD. USD is converted to CAD using today’s rate ({{ number_format($usdCadRate, 4) }}).</p>
                <label class="admin-checkbox">
                    <input type="radio" name="amount_currency" value="CAD" data-amount-currency @checked(old('amount_currency', 'CAD') === 'CAD')>
                    CAD
                </label>
                <label class="admin-checkbox">
                    <input type="radio" name="amount_currency" value="USD" data-amount-currency @checked(old('amount_currency') === 'USD')>
                    USD (convert to CAD)
                </label>
                <div class="admin-form-help" data-usd-conversion-preview></div>
            </div>

            <div class="admin-form-group" data-monthly-rent-group>
                <label for="monthly_rent">Monthly rent for this guest (<span data-currency-label>CAD</span>)</label>
                @include('admin.partials.currency-input', [
                    'name' => 'monthly_rent',
                    'id' => 'monthly_rent',
                    'value' => old('monthly_rent'),
                    'extraAttributes' => 'data-monthly-rent',
                ])
                <div class="admin-form-help" data-long-term-rent-help>
                    Defaults to the room rate. For roommates, enter each person's share.
                </div>
                <div class="admin-form-help" data-short-term-rent-help hidden>
                    Defaults to the room's long-term rent — change it for this short-term stay.
                </div>
                @error('monthly_rent')
                    <div class="admin-form-error">{{ $message }}</div>
                @enderror
            </div>

            <div data-short-term-pricing>
                <div class="admin-card__title" style="margin-top: 8px;">Short-term pricing</div>
                <p class="admin-form-help">Short-term guests often pay a different rate than the room's long-term price.</p>

                <div class="admin-form-group">
                    <label class="admin-checkbox">
                        <input
                            type="radio"
                            name="rent_pricing_mode"
                            value="{{ \App\Models\MoorePark\Assignment::PRICING_MONTHLY }}"
                            data-pricing-mode
                            @checked(old('rent_pricing_mode', \App\Models\MoorePark\Assignment::PRICING_MONTHLY) === \App\Models\MoorePark\Assignment::PRICING_MONTHLY)
                        >
                        Monthly rate (prorated for partial months)
                    </label>
                    <label class="admin-checkbox">
                        <input
                            type="radio"
                            name="rent_pricing_mode"
                            value="{{ \App\Models\MoorePark\Assignment::PRICING_DAILY }}"
                            data-pricing-mode
                            @checked(old('rent_pricing_mode') === \App\Models\MoorePark\Assignment::PRICING_DAILY)
                        >
                        Daily rate (nights × rate)
                    </label>
                    <label class="admin-checkbox">
                        <input
                            type="radio"
                            name="rent_pricing_mode"
                            value="{{ \App\Models\MoorePark\Assignment::PRICING_WHOLE_PERIOD }}"
                            data-pricing-mode
                            @checked(old('rent_pricing_mode') === \App\Models\MoorePark\Assignment::PRICING_WHOLE_PERIOD)
                        >
                        Flat price for the whole stay
                    </label>
                </div>

                <div class="admin-form-group" data-daily-rent-group hidden>
                    <label for="daily_rent">Daily rate (<span data-currency-label>CAD</span>)</label>
                    @include('admin.partials.currency-input', [
                        'name' => 'daily_rent',
                        'id' => 'daily_rent',
                        'value' => old('daily_rent'),
                        'extraAttributes' => 'data-daily-rent',
                    ])
                    <div class="admin-form-help">Move-out day is not billed — Aug 21 to Sep 3 is 13 nights.</div>
                    <div class="admin-form-help" data-daily-rent-preview></div>
                    @error('daily_rent')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="admin-form-group" data-period-rent-group hidden>
                    <label for="period_rent">Total rent for the whole stay (<span data-currency-label>CAD</span>)</label>
                    @include('admin.partials.currency-input', [
                        'name' => 'period_rent',
                        'id' => 'period_rent',
                        'value' => old('period_rent'),
                        'extraAttributes' => 'data-period-rent',
                    ])
                    <div class="admin-form-help">One charge covering the entire stay (not billed month by month).</div>
                    @error('period_rent')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="admin-form-group">
                <label class="admin-checkbox">
                    <input type="hidden" name="paid_last_month_upfront" value="0">
                    <input type="checkbox" name="paid_last_month_upfront" value="1" @checked(old('paid_last_month_upfront'))>
                    Paid last month's rent upfront
                </label>
            </div>

            <div class="admin-form-group">
                <label for="deposit_amount">Last-month deposit amount (<span data-currency-label>CAD</span>)</label>
                @include('admin.partials.currency-input', [
                    'name' => 'deposit_amount',
                    'id' => 'deposit_amount',
                    'value' => old('deposit_amount'),
                    'allowEmpty' => true,
                    'placeholder' => 'Defaults to the monthly rent',
                ])
                <div class="admin-form-help">Only used if "paid upfront" above is checked. Held as a liability and auto-applied to their final month's rent.</div>
                @error('deposit_amount')
                    <div class="admin-form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Assign Guest</button>
                <a href="{{ route('admin.moore-park.rooms.index') }}" class="admin-btn admin-btn--ghost">Cancel</a>
            </div>
        </form>
    </div>
@endsection
