{{--
  Edit paid utility form for the Dashboard modal.
  Expects $transaction (the paid utility being edited) and $month.
--}}
@php
    $utilityName = $transaction->utility ? $transaction->utility->name : 'Utility';
@endphp
<form method="POST" action="{{ route('admin.moore-park.transactions.utilities.update', $transaction) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="_modal" value="edit-utility">

    <p class="admin-form-help" style="margin-top: 0;">
        Editing payment details for: <strong>{{ $utilityName }}</strong>
    </p>

    <div class="admin-form-group">
        <label for="edit_utility_amount">Amount (CAD)</label>
        @include('admin.partials.currency-input', [
            'name' => 'amount',
            'id' => 'edit_utility_amount',
            'value' => old('amount', $transaction->amount),
            'required' => true,
        ])
        @error('amount')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_utility_paid_date">Paid date</label>
        <input
            id="edit_utility_paid_date"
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
        <label for="edit_utility_payment_method">Paid with</label>
        <select id="edit_utility_payment_method" name="payment_method" class="admin-select">
            <option value="{{ \App\Models\MoorePark\Transaction::METHOD_ETRANSFER }}" @selected(old('payment_method', $transaction->payment_method) === \App\Models\MoorePark\Transaction::METHOD_ETRANSFER)>eTransfer</option>
            <option value="{{ \App\Models\MoorePark\Transaction::METHOD_CASH }}" @selected(old('payment_method', $transaction->payment_method) === \App\Models\MoorePark\Transaction::METHOD_CASH)>Cash</option>
        </select>
        @error('payment_method')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_utility_paid_by">Paid by (out of pocket)</label>
        <select id="edit_utility_paid_by" name="paid_by" class="admin-select">
            <option value="">Paid from house funds</option>
            @foreach (\App\Models\MoorePark\Transaction::PARTNERS as $partner)
                <option value="{{ $partner }}" @selected(old('paid_by', $transaction->paid_by) === $partner)>{{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }}</option>
            @endforeach
        </select>
        <div class="admin-form-help">If a partner fronted the money, select them — they're reimbursed before the profit split.</div>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Update Payment</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
