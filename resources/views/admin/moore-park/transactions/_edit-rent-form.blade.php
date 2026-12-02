{{--
  Edit billed rent amount. Expects $transaction (rent line).
--}}
@php
    $rentLedger = app(\App\Services\MoorePark\RentLedgerService::class);
    $paidSoFar = $transaction->assignment_id
        ? $rentLedger->recordedPaidForAssignmentMonth((int) $transaction->assignment_id, $transaction->month)
        : 0.0;
    $billed = $rentLedger->billedAmountForLine($transaction);
@endphp
<form method="POST" action="{{ route('admin.moore-park.transactions.rent.update', $transaction) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="_modal" value="edit-rent">

    <div class="admin-form-group">
        <div class="admin-label-row">
            <label for="edit_rent_amount">Billed amount (CAD)</label>
            @include('admin.partials.info-tip', [
                'align' => 'end',
                'label' => 'About editing rent',
                'text' => $paidSoFar >= 0.01
                    ? 'Already paid: $'.number_format($paidSoFar, 2).'. You cannot set the billed amount below that.'
                    : 'This updates the unpaid billed amount for this assignment and month.',
            ])
        </div>
        @include('admin.partials.currency-input', [
            'name' => 'amount',
            'id' => 'edit_rent_amount',
            'value' => old('amount', $billed),
            'required' => true,
        ])
        @error('amount')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_rent_reason">Reason (optional)</label>
        <input id="edit_rent_reason" name="reason" type="text" class="admin-input" value="{{ old('reason') }}" maxlength="1000">
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Save amount</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
