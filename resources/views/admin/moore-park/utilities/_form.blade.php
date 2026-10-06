@csrf

<div class="admin-form-group">
    <label for="name">Utility name</label>
    <input id="name" name="name" type="text" class="admin-input @error('name') admin-input--error @enderror" value="{{ old('name', $utility->name) }}" maxlength="120" placeholder="e.g. Hydro" required>
    @error('name')
        <div class="admin-form-error">{{ $message }}</div>
    @enderror
</div>

<div class="admin-form-group">
    <label class="admin-checkbox">
        <input type="hidden" name="is_variable_amount" value="0">
        <input type="checkbox" name="is_variable_amount" value="1" id="is_variable_amount" data-variable-amount @checked(old('is_variable_amount', $utility->is_variable_amount))>
        Amount varies each month (enter manually on the Dashboard)
    </label>
    <div class="admin-form-help">A pending line is still created every month; you fill in the bill amount when you know it.</div>
</div>

<div class="admin-form-group" data-fixed-amount-group>
    <label for="amount">Monthly amount (CAD)</label>
    @include('admin.partials.currency-input', [
        'name' => 'amount',
        'id' => 'amount',
        'value' => old('amount', $utility->is_variable_amount ? null : $utility->amount),
        'allowEmpty' => true,
    ])
    @error('amount')
        <div class="admin-form-error">{{ $message }}</div>
    @enderror
</div>

<div class="admin-form-group">
    <label class="admin-checkbox">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $utility->is_active))>
        Active (a pending expense is generated for this utility each month)
    </label>
</div>

<div class="admin-form-actions">
    <button type="submit" class="admin-btn admin-btn--primary">Save</button>
    <a href="{{ route('admin.moore-park.settings.index') }}" class="admin-btn admin-btn--ghost">Cancel</a>
</div>

@once
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function () {
    var checkbox = document.querySelector('[data-variable-amount]');
    var group = document.querySelector('[data-fixed-amount-group]');
    if (!checkbox || !group) return;

    function refresh() {
        group.hidden = checkbox.checked;
    }

    checkbox.addEventListener('change', refresh);
    refresh();
})();
</script>
@endpush
@endonce
