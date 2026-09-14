@csrf

<div class="admin-form-grid-2">
    <div class="admin-form-group">
        <label for="name">Name</label>
        <input
            id="name"
            name="name"
            type="text"
            class="admin-input @error('name') admin-input--error @enderror"
            value="{{ old('name', $item->name) }}"
            maxlength="190"
            required
        >
        @error('name')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="status">Status</label>
        <select id="status" name="status" class="admin-select @error('status') admin-input--error @enderror">
            @foreach (\App\Models\Item::STATUSES as $status)
                <option value="{{ $status }}" @selected(old('status', $item->status) === $status)>
                    {{ ucfirst($status) }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="admin-form-group">
    <label for="description">Description</label>
    <textarea
        id="description"
        name="description"
        class="admin-textarea @error('description') admin-textarea--error @enderror"
        maxlength="5000"
    >{{ old('description', $item->description) }}</textarea>
    <div class="admin-form-help">Optional. Up to 5000 characters.</div>
    @error('description')
        <div class="admin-form-error">{{ $message }}</div>
    @enderror
</div>

<div class="admin-form-actions">
    <button type="submit" class="admin-btn admin-btn--primary">Save</button>
    <a href="{{ route('admin.items.index') }}" class="admin-btn admin-btn--ghost">Cancel</a>
</div>
