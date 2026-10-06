{{--
  Short stay form for the Dashboard modal.
  Expects $month (Carbon or Y-m-d string), $rooms collection.
--}}
@php
    $monthValue = $month instanceof \Carbon\Carbon ? $month->format('Y-m-d') : $month;
@endphp
<form method="POST" action="{{ route('admin.moore-park.short-stays.store') }}">
    @csrf
    <input type="hidden" name="_modal" value="short-stay">

    <div class="admin-form-grid-2">
        <div class="admin-form-group">
            <label for="short_stay_guest_name">Guest Name</label>
            <input id="short_stay_guest_name" name="guest_name" type="text" class="admin-input @error('guest_name') admin-input--error @enderror" value="{{ old('guest_name') }}" maxlength="190" required>
            @error('guest_name')
                <div class="admin-form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="admin-form-group">
            <label for="short_stay_platform">Platform</label>
            <select id="short_stay_platform" name="platform" class="admin-select" required>
                @foreach (\App\Models\MoorePark\ShortStay::PLATFORMS as $platform)
                    <option value="{{ $platform }}" @selected(old('platform', 'airbnb') === $platform)>
                        {{ \App\Models\MoorePark\ShortStay::PLATFORM_LABELS[$platform] }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="admin-form-group">
        <label for="short_stay_room">Room</label>
        <select id="short_stay_room" name="room_id" class="admin-select" required>
            <option value="">Select room...</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>
                    {{ $room->floorLabel() }} — {{ $room->name }}
                </option>
            @endforeach
        </select>
        @error('room_id')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-grid-2">
        <div class="admin-form-group">
            <label for="short_stay_check_in">Check In</label>
            <input id="short_stay_check_in" name="check_in" type="date" class="admin-input @error('check_in') admin-input--error @enderror" value="{{ old('check_in', $monthValue) }}" required>
            @error('check_in')
                <div class="admin-form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="admin-form-group">
            <label for="short_stay_check_out">Check Out</label>
            <input id="short_stay_check_out" name="check_out" type="date" class="admin-input @error('check_out') admin-input--error @enderror" value="{{ old('check_out') }}" required>
            @error('check_out')
                <div class="admin-form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="admin-form-grid-2">
        <div class="admin-form-group">
            <label for="short_stay_amount">Amount (CAD)</label>
            @include('admin.partials.currency-input', [
                'name' => 'amount',
                'id' => 'short_stay_amount',
                'value' => old('amount'),
                'required' => true,
            ])
            @error('amount')
                <div class="admin-form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="admin-form-group">
            <label for="short_stay_is_nightly_rate">Rate Type</label>
            <select id="short_stay_is_nightly_rate" name="is_nightly_rate" class="admin-select">
                <option value="0" @selected(!old('is_nightly_rate'))>Total amount</option>
                <option value="1" @selected(old('is_nightly_rate'))>Per night</option>
            </select>
        </div>
    </div>

    <div class="admin-form-grid-2">
        <div class="admin-form-group">
            <label for="short_stay_payout_date">Payout Date</label>
            <input id="short_stay_payout_date" name="payout_date" type="date" class="admin-input" value="{{ old('payout_date') }}">
            <div class="admin-form-help">When the platform pays out. Leave blank if unknown.</div>
        </div>

        <div class="admin-form-group">
            <label for="short_stay_is_paid">Status</label>
            <select id="short_stay_is_paid" name="is_paid" class="admin-select">
                <option value="0" @selected(!old('is_paid'))>Payout pending</option>
                <option value="1" @selected(old('is_paid'))>Payout received</option>
            </select>
        </div>
    </div>

    <div class="admin-form-group">
        <label for="short_stay_notes">Notes</label>
        <textarea id="short_stay_notes" name="notes" class="admin-textarea" maxlength="1000">{{ old('notes') }}</textarea>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Add Short Stay</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
