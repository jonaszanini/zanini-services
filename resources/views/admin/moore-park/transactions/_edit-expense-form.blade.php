{{--
  Edit expense form for the Dashboard modal.
  Expects $transaction (the expense being edited) and $month.
--}}
@php
    $monthValue = $transaction->month->format('Y-m-d');
@endphp
<form method="POST" action="{{ route('admin.moore-park.transactions.expenses.update', $transaction) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="_modal" value="edit-expense">

    <div class="admin-form-group">
        <label for="edit_expense_description">Description</label>
        <input id="edit_expense_description" name="description" type="text" class="admin-input @error('description') admin-input--error @enderror" value="{{ old('description', $transaction->description) }}" maxlength="255" placeholder="e.g. Cleaning supplies" required>
        @error('description')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_expense_amount">Amount (CAD)</label>
        @include('admin.partials.currency-input', [
            'name' => 'amount',
            'id' => 'edit_expense_amount',
            'value' => old('amount', $transaction->amount),
            'required' => true,
        ])
        @error('amount')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="edit_expense_month">Month</label>
        <input
            id="edit_expense_month"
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

    <div class="admin-form-grid-2">
        <div class="admin-form-group">
            <label for="edit_expense_status">Status</label>
            <select id="edit_expense_status" name="status" class="admin-select" onchange="toggleEditExpensePaidFields()">
                <option value="{{ \App\Models\MoorePark\Transaction::STATUS_PAID }}" @selected(old('status', $transaction->status) === 'paid')>Already paid</option>
                <option value="{{ \App\Models\MoorePark\Transaction::STATUS_PENDING }}" @selected(old('status', $transaction->status) === 'pending')>Pending</option>
            </select>
        </div>

        <div class="admin-form-group" id="edit_expense_payment_method_group" @if(old('status', $transaction->status) === 'pending') style="display:none;" @endif>
            <label for="edit_expense_payment_method">Paid with</label>
            <select id="edit_expense_payment_method" name="payment_method" class="admin-select">
                <option value="{{ \App\Models\MoorePark\Transaction::METHOD_ETRANSFER }}" @selected(old('payment_method', $transaction->payment_method) === \App\Models\MoorePark\Transaction::METHOD_ETRANSFER)>eTransfer</option>
                <option value="{{ \App\Models\MoorePark\Transaction::METHOD_CASH }}" @selected(old('payment_method', $transaction->payment_method) === \App\Models\MoorePark\Transaction::METHOD_CASH)>Cash</option>
            </select>
            @error('payment_method')
                <div class="admin-form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="admin-form-group" id="edit_expense_paid_date_group" @if(old('status', $transaction->status) === 'pending') style="display:none;" @endif>
        <label for="edit_expense_paid_date">Paid date</label>
        <input
            id="edit_expense_paid_date"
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
        <label for="edit_expense_paid_by">Paid by (out of pocket)</label>
        <select id="edit_expense_paid_by" name="paid_by" class="admin-select">
            <option value="">Paid from house funds</option>
            @foreach (\App\Models\MoorePark\Transaction::PARTNERS as $partner)
                <option value="{{ $partner }}" @selected(old('paid_by', $transaction->paid_by) === $partner)>{{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }}</option>
            @endforeach
        </select>
        <div class="admin-form-help">If a partner fronted the money, select them — they're reimbursed before the profit split.</div>
    </div>

    <div class="admin-form-group">
        <label>
            <input type="checkbox" name="is_owner_cost" value="1" id="edit_expense_is_owner_cost" @checked(old('is_owner_cost', $transaction->is_owner_cost)) onchange="toggleEditOwnerCostFields()">
            This is an owner cost (e.g. AC repair, major appliance)
        </label>
        <div class="admin-form-help">Owner costs are tracked separately and excluded from the partnership expense pool.</div>
    </div>

    <div class="admin-form-group" id="edit_expense_owner_contribution_group" @if(!old('is_owner_cost', $transaction->is_owner_cost)) style="display:none;" @endif>
        <label for="edit_expense_owner_contribution">Owner contribution (if any)</label>
        @include('admin.partials.currency-input', [
            'name' => 'owner_contribution',
            'id' => 'edit_expense_owner_contribution',
            'value' => old('owner_contribution', $transaction->owner_contribution),
            'required' => false,
        ])
        <div class="admin-form-help">Amount the owner has already contributed toward this cost.</div>
    </div>

    <div class="admin-form-group">
        <label for="edit_expense_notes">Notes</label>
        <textarea id="edit_expense_notes" name="notes" class="admin-textarea" maxlength="1000">{{ old('notes', $transaction->notes) }}</textarea>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Update Expense</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>

    <script>
    function toggleEditExpensePaidFields() {
        var status = document.getElementById('edit_expense_status').value;
        var paidDateGroup = document.getElementById('edit_expense_paid_date_group');
        var paymentMethodGroup = document.getElementById('edit_expense_payment_method_group');
        if (status === 'paid') {
            paidDateGroup.style.display = '';
            paymentMethodGroup.style.display = '';
        } else {
            paidDateGroup.style.display = 'none';
            paymentMethodGroup.style.display = 'none';
        }
    }
    function toggleEditOwnerCostFields() {
        var isOwnerCost = document.getElementById('edit_expense_is_owner_cost').checked;
        var ownerContributionGroup = document.getElementById('edit_expense_owner_contribution_group');
        ownerContributionGroup.style.display = isOwnerCost ? '' : 'none';
    }
    </script>
</form>
