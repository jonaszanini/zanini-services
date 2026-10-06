{{--
  Guest refund form for the Dashboard modal.
  Expects $month and $guests.
--}}
@php
    $monthValue = $month instanceof \Carbon\Carbon ? $month->format('Y-m-d') : $month;
@endphp
<form method="POST" action="{{ route('admin.moore-park.transactions.refunds.store') }}">
    @csrf
    <input type="hidden" name="_modal" value="refund">
    <input type="hidden" name="month" value="{{ old('month', $monthValue) }}">

    <div class="admin-form-group">
        <label for="refund_guest_id">Guest</label>
        <select id="refund_guest_id" name="guest_id" class="admin-select @error('guest_id') admin-input--error @enderror">
            <option value="">Select a guest&hellip;</option>
            @foreach ($guests as $guest)
                <option value="{{ $guest->id }}" @selected(old('guest_id') == $guest->id)>{{ $guest->displayName() }}</option>
            @endforeach
        </select>
        @error('guest_id')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="refund_amount">Amount (CAD)</label>
        @include('admin.partials.currency-input', [
            'name' => 'amount',
            'id' => 'refund_amount',
            'value' => old('amount'),
            'required' => true,
        ])
        @error('amount')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="refund_notes">Notes</label>
        <textarea id="refund_notes" name="notes" class="admin-textarea" maxlength="1000">{{ old('notes') }}</textarea>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Log Refund</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
