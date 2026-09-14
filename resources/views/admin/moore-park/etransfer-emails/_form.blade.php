@csrf

<div class="admin-form-group">
    <label for="label">Label</label>
    <input id="label" name="label" type="text" class="admin-input @error('label') admin-input--error @enderror" value="{{ old('label', $etransferEmail->label) }}" maxlength="120" placeholder="e.g. Jonas - Main" required>
    @error('label')
        <div class="admin-form-error">{{ $message }}</div>
    @enderror
</div>

<div class="admin-form-group">
    <label for="email">Email</label>
    <input id="email" name="email" type="email" class="admin-input @error('email') admin-input--error @enderror" value="{{ old('email', $etransferEmail->email) }}" maxlength="190" required>
    @error('email')
        <div class="admin-form-error">{{ $message }}</div>
    @enderror
</div>

<div class="admin-form-group">
    <label class="admin-checkbox">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $etransferEmail->is_active))>
        Active (selectable when marking a payment as eTransfer)
    </label>
</div>

<div class="admin-form-actions">
    <button type="submit" class="admin-btn admin-btn--primary">Save</button>
    <a href="{{ route('admin.moore-park.settings.index') }}" class="admin-btn admin-btn--ghost">Cancel</a>
</div>
