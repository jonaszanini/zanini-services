@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Guest Directory')

@section('content')
    @include('admin.moore-park.partials.subnav')

    <div class="admin-card">
        <form method="GET" action="{{ route('admin.moore-park.guests.index') }}" class="cp-filters">
            <div class="cp-filters__fields">
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="search" class="sr-only">Search</label>
                    <input id="search" name="search" type="text" class="admin-input" value="{{ $search }}" placeholder="Search name, email, or phone">
                </div>
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="status" class="sr-only">Status</label>
                    <select id="status" name="status" class="admin-select">
                        <option value="active" @selected($status === 'active')>Active guests</option>
                        <option value="archived" @selected($status === 'archived')>Archived guests</option>
                        <option value="all" @selected($status === 'all')>All guests</option>
                    </select>
                </div>
            </div>
            <div class="cp-filters__actions">
                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Apply</button>
                <a href="{{ route('admin.moore-park.guests.index') }}" class="admin-btn admin-btn--ghost admin-btn--sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div style="display:flex; justify-content:flex-end; margin-bottom: 12px;">
            <a href="{{ route('admin.moore-park.guests.create') }}" class="admin-btn admin-btn--primary admin-btn--sm">
                + New Guest
            </a>
        </div>

        <div class="admin-table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Photo ID</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Current Room</th>
                        <th>Credit</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($guests as $guest)
                        @php $assignment = $guest->assignments->first(); @endphp
                        <tr>
                            <td>
                                @if ($guest->photo_id_path)
                                    <a href="{{ asset('storage/'.$guest->photo_id_path) }}" target="_blank" rel="noopener">
                                        <img src="{{ asset('storage/'.$guest->photo_id_path) }}" alt="Photo ID for {{ $guest->name }}" style="width: 44px; height: 44px; object-fit: cover; border-radius: 8px; border: 1px solid var(--admin-border);">
                                    </a>
                                @else
                                    <span class="admin-form-help">None</span>
                                @endif
                            </td>
                            <td>
                                {{ $guest->displayName() }}
                                @if ($guest->isArchived())
                                    <span class="admin-badge admin-badge--archived">Archived</span>
                                @endif
                            </td>
                            <td>
                                @if ($guest->email)<div>{{ $guest->email }}</div>@endif
                                @if ($guest->phone)<div class="admin-form-help">{{ $guest->phone }}</div>@endif
                            </td>
                            <td>
                                @if ($assignment)
                                    {{ $assignment->room->name }}
                                @else
                                    <span class="admin-form-help">Not assigned</span>
                                @endif
                            </td>
                            <td>
                                @php $balance = $guest->creditBalance(); @endphp
                                @if ($balance > 0)
                                    <a href="{{ route('admin.moore-park.credits.show', $guest) }}" class="admin-badge admin-badge--positive">
                                        ${{ number_format($balance, 2) }}
                                    </a>
                                @else
                                    <a href="{{ route('admin.moore-park.credits.show', $guest) }}" class="admin-form-help">$0.00</a>
                                @endif
                            </td>
                            <td>
                                <div class="admin-table__actions">
                                    <a href="{{ route('admin.moore-park.guests.edit', $guest) }}" class="admin-btn admin-btn--ghost admin-btn--sm">
                                        Edit
                                    </a>
                                    @if ($guest->isArchived())
                                        <form method="POST" action="{{ route('admin.moore-park.guests.unarchive', $guest) }}">
                                            @csrf
                                            <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">
                                                Unarchive
                                            </button>
                                        </form>
                                    @else
                                        @if ($guest->hasPaymentHistory())
                                            <form method="POST" action="{{ route('admin.moore-park.guests.archive', $guest) }}" onsubmit="return confirm('Archive this guest? They have payment history.');">
                                                @csrf
                                                <button type="submit" class="admin-btn admin-btn--ghost admin-btn--sm">
                                                    Archive
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.moore-park.guests.destroy', $guest) }}" onsubmit="return confirm('Delete this guest?');">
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
                            <td colspan="6" class="admin-table__empty">No guests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $guests->links('pagination.admin') }}
    </div>
@endsection
