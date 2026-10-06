@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Rooms Manager')

@section('content')
    @include('admin.moore-park.partials.subnav')

    <div class="admin-card">
        <form method="GET" action="{{ route('admin.moore-park.rooms.index') }}" class="cp-filters">
            <div class="cp-filters__fields">
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="status" class="sr-only">Status</label>
                    <select id="status" name="status" class="admin-select">
                        <option value="active" @selected($status === 'active')>Active rooms</option>
                        <option value="archived" @selected($status === 'archived')>Archived rooms</option>
                        <option value="all" @selected($status === 'all')>All rooms</option>
                    </select>
                </div>
            </div>
            <div class="cp-filters__actions">
                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Apply</button>
                <a href="{{ route('admin.moore-park.rooms.index') }}" class="admin-btn admin-btn--ghost admin-btn--sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div style="display:flex; justify-content:flex-end; margin-bottom: 12px;">
            <a href="{{ route('admin.moore-park.rooms.create') }}" class="admin-btn admin-btn--primary admin-btn--sm">
                + New Room
            </a>
        </div>

        @forelse ($floors as $floor)
            <div style="margin-bottom: 24px;">
                <h3 style="font-size: 14px; text-transform: uppercase; letter-spacing: .03em; color: var(--admin-muted); margin-bottom: 8px;">
                    {{ $floorLabels[$floor] }}
                </h3>

                <div class="admin-table-scroll">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Rent</th>
                                <th>Occupancy</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($roomsByFloor->get($floor, collect()) as $room)
                                @php $activeAssignments = $room->assignments; @endphp
                                <tr>
                                    <td>
                                        {{ $room->name }}
                                        @if ($room->has_ensuite)
                                            <div class="admin-form-help">Ensuite</div>
                                        @endif
                                        @unless ($room->is_active)
                                            <span class="admin-badge admin-badge--archived">Inactive</span>
                                        @endunless
                                    </td>
                                    <td>${{ number_format($room->rent_amount, 2) }}</td>
                                    <td>
                                        @if ($activeAssignments->isNotEmpty())
                                            <span class="admin-badge admin-badge--occupied">
                                                Occupied
                                                @if ($activeAssignments->count() > 1)
                                                    ({{ $activeAssignments->count() }})
                                                @endif
                                            </span>
                                            @foreach ($activeAssignments as $assignment)
                                                <div class="admin-form-help">
                                                    {{ $assignment->guest->displayName() }}
                                                    &middot; {{ $assignment->rentLabel() }}
                                                    &middot;
                                                    <a href="{{ route('admin.moore-park.assignments.edit', $assignment) }}">Manage</a>
                                                </div>
                                            @endforeach
                                        @else
                                            <span class="admin-badge admin-badge--vacant">Vacant</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="admin-table__actions">
                                            @unless ($room->isArchived())
                                                <a href="{{ route('admin.moore-park.assignments.create', ['room_id' => $room->id]) }}" class="admin-btn admin-btn--primary admin-btn--sm">
                                                    {{ $activeAssignments->isNotEmpty() ? 'Add Roommate' : 'Assign Guest' }}
                                                </a>
                                            @endunless
                                            <a href="{{ route('admin.moore-park.rooms.edit', $room) }}" class="admin-btn admin-btn--ghost admin-btn--sm">
                                                Edit
                                            </a>
                                            @if ($room->isArchived())
                                                <form method="POST" action="{{ route('admin.moore-park.rooms.unarchive', $room) }}">
                                                    @csrf
                                                    <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">
                                                        Unarchive
                                                    </button>
                                                </form>
                                            @else
                                                @if ($room->hasPaymentHistory())
                                                    <form method="POST" action="{{ route('admin.moore-park.rooms.archive', $room) }}" onsubmit="return confirm('Archive this room? It has payment history.');">
                                                        @csrf
                                                        <button type="submit" class="admin-btn admin-btn--ghost admin-btn--sm">
                                                            Archive
                                                        </button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('admin.moore-park.rooms.destroy', $room) }}" onsubmit="return confirm('Delete this room?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="admin-table__empty">No rooms on this floor yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
@endsection
