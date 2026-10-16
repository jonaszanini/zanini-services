{{--
  Partner distribution form (Dashboard modal).
  Expects $month and $redirect (dashboard|transactions).
--}}
@php
    $monthValue = $month instanceof \Carbon\Carbon ? $month->format('Y-m-d') : $month;
@endphp
<form method="POST" action="{{ route('admin.moore-park.dashboard.distributions.store') }}">
    @csrf
    <input type="hidden" name="_modal" value="distribution">
    <input type="hidden" name="month" value="{{ old('month', $monthValue) }}">
    <input type="hidden" name="redirect" value="{{ $redirect }}">

    <div class="admin-form-group">
        <div class="admin-label-row">
            <label for="draw_amount">{{ \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_MANAGER) }} received amount (CAD)</label>
            @include('admin.partials.info-tip', [
                'label' => 'How a partner draw is calculated',
                'text' => 'Enter the amount '. \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_MANAGER) .' actually received from '. \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_LANDLORD) .'. '. \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_LANDLORD) ."'s matching share is calculated automatically from the split percentage.",
            ])
        </div>
        @include('admin.partials.currency-input', [
            'name' => 'amount',
            'id' => 'draw_amount',
            'value' => old('amount'),
            'required' => true,
            'placeholder' => '0.00',
        ])
        @error('amount')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <div class="admin-label-row">
            <label for="draw_received_on">Date received</label>
            @include('admin.partials.info-tip', [
                'label' => 'About date received',
                'text' => 'The day the money actually arrived. The draw still belongs to this month, so a July share can be dated October 13. This date is required so a late payment is not saved as today.',
            ])
        </div>
        <input
            id="draw_received_on"
            name="received_on"
            type="date"
            class="admin-input @error('received_on') admin-input--error @enderror"
            value="{{ old('received_on') }}"
            required
        >
        @error('received_on')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="draw_notes">Notes (optional)</label>
        <input id="draw_notes" name="notes" type="text" class="admin-input" value="{{ old('notes') }}" maxlength="1000">
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Log Distribution</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
