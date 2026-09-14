{{--
  Expense form for the Ledger modal.
  Expects $month (Carbon or Y-m-d string).
--}}
@php
    $monthValue = $month instanceof \Carbon\Carbon ? $month->format('Y-m-d') : $month;
@endphp
<form method="POST" action="{{ route('admin.moore-park.transactions.expenses.store') }}">
    @csrf
    <input type="hidden" name="_modal" value="expense">
    <input type="hidden" name="month" value="{{ old('month', $monthValue) }}">

    <div class="admin-form-group">
        <label for="expense_description">Description</label>
        <input id="expense_description" name="description" type="text" class="admin-input @error('description') admin-input--error @enderror" value="{{ old('description') }}" maxlength="255" placeholder="e.g. Cleaning supplies" required>
        @error('description')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="expense_amount">Amount (CAD)</label>
        @include('admin.partials.currency-input', [
            'name' => 'amount',
            'id' => 'expense_amount',
            'value' => old('amount'),
            'required' => true,
        ])
        @error('amount')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-grid-2">
        <div class="admin-form-group">
            <label for="expense_status">Status</label>
            <select id="expense_status" name="status" class="admin-select">
                <option value="{{ \App\Models\MoorePark\Transaction::STATUS_PAID }}" @selected(old('status', 'paid') === 'paid')>Already paid</option>
                <option value="{{ \App\Models\MoorePark\Transaction::STATUS_PENDING }}" @selected(old('status') === 'pending')>Pending</option>
            </select>
        </div>

        <div class="admin-form-group">
            <label for="expense_paid_by">Paid by (out of pocket)</label>
            <select id="expense_paid_by" name="paid_by" class="admin-select">
                <option value="">Paid from house funds</option>
                @foreach (\App\Models\MoorePark\Transaction::PARTNERS as $partner)
                    <option value="{{ $partner }}" @selected(old('paid_by') === $partner)>{{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }}</option>
                @endforeach
            </select>
            <div class="admin-form-help">If a partner fronted the cash, select them — they're reimbursed before the profit split.</div>
        </div>
    </div>

    <div class="admin-form-group">
        <label for="expense_notes">Notes</label>
        <textarea id="expense_notes" name="notes" class="admin-textarea" maxlength="1000">{{ old('notes') }}</textarea>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Log Expense</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
