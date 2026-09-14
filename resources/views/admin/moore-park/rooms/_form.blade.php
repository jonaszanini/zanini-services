@csrf

<div class="admin-form-grid-2">
    <div class="admin-form-group">
        <label for="floor">Floor</label>
        <select id="floor" name="floor" class="admin-select @error('floor') admin-input--error @enderror">
            @foreach (\App\Models\MoorePark\Room::FLOORS as $floor)
                <option value="{{ $floor }}" @selected(old('floor', $room->floor) === $floor)>
                    {{ \App\Models\MoorePark\Room::FLOOR_LABELS[$floor] }}
                </option>
            @endforeach
        </select>
        @error('floor')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label for="name">Room name</label>
        <input
            id="name"
            name="name"
            type="text"
            class="admin-input @error('name') admin-input--error @enderror"
            value="{{ old('name', $room->name) }}"
            maxlength="120"
            placeholder="e.g. Room 1"
            required
        >
        @error('name')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="admin-form-grid-2">
    <div class="admin-form-group">
        <label for="rent_amount">Monthly rent (CAD)</label>
        @include('admin.partials.currency-input', [
            'name' => 'rent_amount',
            'id' => 'rent_amount',
            'value' => old('rent_amount', $room->rent_amount),
            'required' => true,
        ])
        @error('rent_amount')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-group">
        <label>&nbsp;</label>
        <label class="admin-checkbox">
            <input type="hidden" name="has_ensuite" value="0">
            <input type="checkbox" name="has_ensuite" value="1" @checked(old('has_ensuite', $room->has_ensuite))>
            Ensuite bathroom
        </label>
    </div>
</div>

<div class="admin-form-group">
    <label class="admin-checkbox">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $room->is_active))>
        Active (visible in Rooms Manager for new assignments)
    </label>
</div>

<div class="admin-form-actions">
    <button type="submit" class="admin-btn admin-btn--primary">Save</button>
    <a href="{{ route('admin.moore-park.rooms.index') }}" class="admin-btn admin-btn--ghost">Cancel</a>
</div>
