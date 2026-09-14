@extends('admin.layouts.app')

@section('heading', 'Items')
@section('subtitle', 'Example CRUD resource - a template for future sub-apps.')

@section('content')
    <div class="admin-card">
        <form method="GET" action="{{ route('admin.items.index') }}" class="cp-filters">
            <div class="cp-filters__fields">
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="status" class="sr-only">Status</label>
                    <select id="status" name="status" class="admin-select">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\Item::STATUSES as $status)
                            <option value="{{ $status }}" @selected($statusFilter === $status)>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="cp-filters__actions">
                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Apply</button>
                <a href="{{ route('admin.items.index') }}" class="admin-btn admin-btn--ghost admin-btn--sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div style="display:flex; justify-content:flex-end; margin-bottom: 12px;">
            <a href="{{ route('admin.items.create') }}" class="admin-btn admin-btn--primary admin-btn--sm">
                + New Item
            </a>
        </div>

        <div class="admin-table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>{{ $item->name }}</td>
                            <td>
                                <span class="admin-badge admin-badge--{{ $item->status }}">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>
                            <td>{{ $item->created_at->format('M j, Y') }}</td>
                            <td>
                                <div class="admin-table__actions">
                                    <a href="{{ route('admin.items.edit', $item) }}" class="admin-btn admin-btn--ghost admin-btn--sm">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.items.destroy', $item) }}" onsubmit="return confirm('Delete this item?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="admin-table__empty">
                                No items yet. Create your first one to see this table in action.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $items->links('pagination.admin') }}
    </div>
@endsection
