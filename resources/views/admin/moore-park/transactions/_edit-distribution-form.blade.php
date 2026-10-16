{{--
  Edit distribution form for the Dashboard modal.
  Expects $transaction (the distribution being edited) and $month.
--}}
@php
    $monthValue = $transaction->month->format('Y-m-d');
    $partnerName = \App\Models\MoorePark\Transaction::partnerLabel($transaction->partner);
@endphp
<form method="POST" action="{{ route('admin.moore-park.transactions.distributions.update', $transaction) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="_modal" value="edit-distribution">

    <div class="admin-form-group">
        <div class="admin-label-row">
            <label for="edit_distribution_amount">Amount (CAD)</label>
            @include('admin.partials.info-tip', [
                'label' => 'About editing one distribution',
                'text' => 'Editing '.$partnerName."'s distribution. Changing one partner's distribution does not automatically update the other.",
            ])
        </div>
        @include('admin.partials.currency-input', [
            'name' => 'amount',
            'id' => 'edit_distribution_amount',
            'value' => old('amount', $transaction->amount),
            'required' => true,
        ])
        @error('amount')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_distribution_month">Month</label>
        <input
            id="edit_distribution_month"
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
        <div class="admin-label-row">
            <label for="edit_distribution_paid_date">Date received</label>
            @include('admin.partials.info-tip', [
                'label' => 'About date received',
                'text' => 'The day the money actually arrived. Required, and it is not filled in for you.',
            ])
        </div>
        <input
            id="edit_distribution_paid_date"
            name="paid_date"
            type="date"
            class="admin-input @error('paid_date') admin-input--error @enderror"
            value="{{ old('paid_date', $transaction->paid_at ? $transaction->paid_at->format('Y-m-d') : '') }}"
            required
        >
        @error('paid_date')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_distribution_notes">Notes</label>
        <textarea id="edit_distribution_notes" name="notes" class="admin-textarea" maxlength="1000">{{ old('notes', $transaction->notes) }}</textarea>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Update Distribution</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
