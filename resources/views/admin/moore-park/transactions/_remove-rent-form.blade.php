{{--
  Confirm removal of an unpaid pending rent line. Expects $transaction.
--}}
<form method="POST" action="{{ route('admin.moore-park.transactions.destroy', $transaction) }}">
    @csrf
    @method('DELETE')
    <input type="hidden" name="_modal" value="remove-rent">

    <p class="admin-form-help">
        Remove the unpaid {{ $transaction->month->format('F Y') }} rent line of
        ${{ number_format((float) $transaction->amount, 2) }}? This cannot be undone.
    </p>

    <div class="admin-form-group">
        <div class="admin-label-row">
            <label for="remove_rent_reason">Reason (optional)</label>
            @include('admin.partials.info-tip', [
                'align' => 'end',
                'label' => 'About removing rent',
                'text' => 'Only unpaid pending rent can be removed. Lines with any payment stay on the ledger.',
            ])
        </div>
        <input id="remove_rent_reason" name="reason" type="text" class="admin-input" value="{{ old('reason') }}" maxlength="1000">
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--danger">Remove rent line</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
