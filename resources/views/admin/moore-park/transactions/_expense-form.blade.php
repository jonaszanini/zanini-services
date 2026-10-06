{{--
  Expense form for the Dashboard modal.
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
            <select id="expense_status" name="status" class="admin-select" onchange="toggleExpensePaidFields()">
                <option value="{{ \App\Models\MoorePark\Transaction::STATUS_PAID }}" @selected(old('status', 'paid') === 'paid')>Already paid</option>
                <option value="{{ \App\Models\MoorePark\Transaction::STATUS_PENDING }}" @selected(old('status') === 'pending')>Pending</option>
            </select>
        </div>

        <div class="admin-form-group" id="expense_payment_method_group">
            <label for="expense_payment_method">Paid with</label>
            <select id="expense_payment_method" name="payment_method" class="admin-select">
                <option value="{{ \App\Models\MoorePark\Transaction::METHOD_ETRANSFER }}" @selected(old('payment_method', \App\Models\MoorePark\Transaction::METHOD_ETRANSFER) === \App\Models\MoorePark\Transaction::METHOD_ETRANSFER)>eTransfer</option>
                <option value="{{ \App\Models\MoorePark\Transaction::METHOD_CASH }}" @selected(old('payment_method') === \App\Models\MoorePark\Transaction::METHOD_CASH)>Cash</option>
            </select>
            @error('payment_method')
                <div class="admin-form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="admin-form-group" id="expense_paid_date_group" @if(old('status', 'paid') === 'pending') style="display:none;" @endif>
        <label for="expense_paid_date">Paid date</label>
        <input
            id="expense_paid_date"
            name="paid_date"
            type="date"
            class="admin-input @error('paid_date') admin-input--error @enderror"
            value="{{ old('paid_date', now()->format('Y-m-d')) }}"
        >
        @error('paid_date')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <script>
    function toggleExpensePaidFields() {
        var status = document.getElementById('expense_status').value;
        var paidDateGroup = document.getElementById('expense_paid_date_group');
        var paymentMethodGroup = document.getElementById('expense_payment_method_group');
        if (status === 'paid') {
            paidDateGroup.style.display = '';
            paymentMethodGroup.style.display = '';
        } else {
            paidDateGroup.style.display = 'none';
            paymentMethodGroup.style.display = 'none';
        }
    }
    </script>

    <div class="admin-form-group">
        <label for="expense_paid_by">Paid by (out of pocket)</label>
        <select id="expense_paid_by" name="paid_by" class="admin-select">
            <option value="">Paid from house funds</option>
            @foreach (\App\Models\MoorePark\Transaction::PARTNERS as $partner)
                <option value="{{ $partner }}" @selected(old('paid_by') === $partner)>{{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }}</option>
            @endforeach
        </select>
        <div class="admin-form-help">If a partner fronted the money, select them — they're reimbursed before the profit split.</div>
    </div>

    <div class="admin-form-group">
        <label>
            <input type="checkbox" name="is_owner_cost" value="1" id="expense_is_owner_cost" @checked(old('is_owner_cost')) onchange="toggleOwnerCostFields()">
            This is an owner cost (e.g. AC repair, major appliance)
        </label>
        <div class="admin-form-help">Owner costs are tracked separately and excluded from the partnership expense pool.</div>
    </div>

    <div class="admin-form-group" id="expense_owner_contribution_group" @if(!old('is_owner_cost')) style="display:none;" @endif>
        <label for="expense_owner_contribution">Owner contribution (if any)</label>
        @include('admin.partials.currency-input', [
            'name' => 'owner_contribution',
            'id' => 'expense_owner_contribution',
            'value' => old('owner_contribution'),
            'required' => false,
        ])
        <div class="admin-form-help">Amount the owner has already contributed toward this cost.</div>
    </div>

    <script>
    function toggleOwnerCostFields() {
        var isOwnerCost = document.getElementById('expense_is_owner_cost').checked;
        var ownerContributionGroup = document.getElementById('expense_owner_contribution_group');
        ownerContributionGroup.style.display = isOwnerCost ? '' : 'none';
    }
    </script>

    <div class="admin-form-group">
        <label for="expense_notes">Notes</label>
        <textarea id="expense_notes" name="notes" class="admin-textarea" maxlength="1000">{{ old('notes') }}</textarea>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Log Expense</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
