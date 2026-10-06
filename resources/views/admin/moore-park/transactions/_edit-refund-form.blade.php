{{--
  Edit guest refund form for the Dashboard modal.
  Expects $transaction (the refund being edited), $month, and $guests.
--}}
@php
    $monthValue = $transaction->month->format('Y-m-d');
@endphp
<form method="POST" action="{{ route('admin.moore-park.transactions.refunds.update', $transaction) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="_modal" value="edit-refund">

    <div class="admin-form-group">
        <label for="edit_refund_guest_id">Guest</label>
        <select id="edit_refund_guest_id" name="guest_id" class="admin-select @error('guest_id') admin-input--error @enderror">
            <option value="">Select a guest&hellip;</option>
            @foreach ($guests as $guest)
                <option value="{{ $guest->id }}" @selected(old('guest_id', $transaction->guest_id) == $guest->id)>{{ $guest->displayName() }}</option>
            @endforeach
        </select>
        @error('guest_id')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_refund_amount">Amount (CAD)</label>
        @include('admin.partials.currency-input', [
            'name' => 'amount',
            'id' => 'edit_refund_amount',
            'value' => old('amount', $transaction->amount),
            'required' => true,
        ])
        @error('amount')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_refund_month">Month</label>
        <input
            id="edit_refund_month"
            name="month"
            type="date"
            class="admin-input @error('month') admin-input--error @enderror"
            value="{{ old('month', $monthValue) }}"
            required
        >
        @error('month')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_refund_paid_date">Paid date</label>
        <input
            id="edit_refund_paid_date"
            name="paid_date"
            type="date"
            class="admin-input @error('paid_date') admin-input--error @enderror"
            value="{{ old('paid_date', $transaction->paid_at ? $transaction->paid_at->format('Y-m-d') : now()->format('Y-m-d')) }}"
        >
        @error('paid_date')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_refund_notes">Notes</label>
        <textarea id="edit_refund_notes" name="notes" class="admin-textarea" maxlength="1000">{{ old('notes', $transaction->notes) }}</textarea>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Update Refund</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
