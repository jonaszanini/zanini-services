@csrf

<div class="admin-form-grid-2">
    <div class="admin-form-group">
        <label for="name">Full name</label>
        <input
            id="name"
            name="name"
            type="text"
            class="admin-input @error('name') admin-input--error @enderror"
            value="{{ old('name', $guest->name) }}"
            maxlength="190"
            required
        >
        @error('name')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="phone">Phone</label>
        <input
            id="phone"
            name="phone"
            type="tel"
            class="admin-input @error('phone') admin-input--error @enderror"
            value="{{ old('phone', $guest->phone) }}"
            maxlength="40"
        >
        @error('phone')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="admin-form-group">
    <label for="email">Email</label>
    <input
        id="email"
        name="email"
        type="email"
        class="admin-input @error('email') admin-input--error @enderror"
        value="{{ old('email', $guest->email) }}"
        maxlength="190"
    >
    @error('email')
        <div class="admin-form-error">{{ $message }}</div>
    @enderror
</div>

<div class="admin-form-group">
    <label for="photo_id">Photo ID</label>
    @if ($guest->photo_id_path)
        <div style="margin-bottom: 8px;">
            <a href="{{ asset('storage/'.$guest->photo_id_path) }}" target="_blank" rel="noopener">
                <img src="{{ asset('storage/'.$guest->photo_id_path) }}" alt="Current Photo ID" style="max-width: 160px; border-radius: 8px; border: 1px solid var(--admin-border); display:block;">
            </a>
        </div>
    @endif
    <input
        id="photo_id"
        name="photo_id"
        type="file"
        accept="image/*"
        class="admin-input @error('photo_id') admin-input--error @enderror"
    >
    <div class="admin-form-help">{{ $guest->photo_id_path ? 'Upload a new file to replace the current Photo ID.' : 'JPG or PNG, up to 8MB.' }}</div>
    @error('photo_id')
        <div class="admin-form-error">{{ $message }}</div>
    @enderror
</div>

<div class="admin-form-group">
    <label for="notes">Notes</label>
    <textarea
        id="notes"
        name="notes"
        class="admin-textarea @error('notes') admin-textarea--error @enderror"
        maxlength="5000"
    >{{ old('notes', $guest->notes) }}</textarea>
    @error('notes')
        <div class="admin-form-error">{{ $message }}</div>
    @enderror
</div>

<div class="admin-form-actions">
    <button type="submit" class="admin-btn admin-btn--primary">Save</button>
    <a href="{{ route('admin.moore-park.guests.index') }}" class="admin-btn admin-btn--ghost">Cancel</a>
</div>
