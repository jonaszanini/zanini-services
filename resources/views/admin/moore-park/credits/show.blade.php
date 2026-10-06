@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', $guest->displayName() . ' — Credit Ledger')

@php
    $fmt = fn ($n) => '$'.number_format(abs((float) $n), 2);
@endphp

@section('content')
    @include('admin.moore-park.partials.subnav')

    <div class="admin-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div>
                <div class="admin-stat__label">Available Credit</div>
                <div class="admin-stat__value {{ $creditBalance >= 0 ? 'admin-stat__value--positive' : 'admin-stat__value--negative' }}" style="font-size: 32px;">
                    {{ $fmt($creditBalance) }}
                </div>
            </div>
            <div>
                <a href="{{ route('admin.moore-park.guests.index') }}" class="admin-btn admin-btn--ghost admin-btn--sm">&larr; Back to Guests</a>
            </div>
        </div>
    </div>

    <div class="admin-form-grid-2">
        {{-- Record Deposit/Advance --}}
        <div class="admin-card">
            <div class="admin-card__title">Record Deposit or Advance</div>
            <form method="POST" action="{{ route('admin.moore-park.credits.store') }}">
                @csrf
                <input type="hidden" name="guest_id" value="{{ $guest->id }}">

                <div class="admin-form-group">
                    <label for="deposit_amount">Amount (CAD)</label>
                    @include('admin.partials.currency-input', [
                        'name' => 'amount',
                        'id' => 'deposit_amount',
                        'value' => old('amount'),
                        'required' => true,
                    ])
                    @error('amount')<div class="admin-form-error">{{ $message }}</div>@enderror
                </div>

                <div class="admin-form-group">
                    <label for="deposit_type">Type</label>
                    <select id="deposit_type" name="type" class="admin-select" required>
                        <option value="{{ \App\Models\MoorePark\TenantCredit::TYPE_DEPOSIT }}" @selected(old('type') === \App\Models\MoorePark\TenantCredit::TYPE_DEPOSIT)>Deposit (e.g. last month's rent)</option>
                        <option value="{{ \App\Models\MoorePark\TenantCredit::TYPE_ADVANCE }}" @selected(old('type') === \App\Models\MoorePark\TenantCredit::TYPE_ADVANCE)>Advance Payment</option>
                    </select>
                </div>

                <div class="admin-form-group">
                    <label for="deposit_description">Description (optional)</label>
                    <input type="text" id="deposit_description" name="description" class="admin-input" value="{{ old('description') }}" placeholder="e.g. Last month's rent deposit">
                </div>

                <div class="admin-form-group">
                    <label for="deposit_notes">Notes (optional)</label>
                    <textarea id="deposit_notes" name="notes" class="admin-textarea" rows="2">{{ old('notes') }}</textarea>
                </div>

                <div class="admin-form-actions">
                    <button type="submit" class="admin-btn admin-btn--primary">Record Credit</button>
                </div>
            </form>
        </div>

        {{-- Apply Credit to Rent --}}
        <div class="admin-card">
            <div class="admin-card__title">Apply Credit to Rent</div>
            @if ($pendingRents->isNotEmpty() && $creditBalance > 0)
                <form method="POST" action="{{ route('admin.moore-park.credits.apply', $guest) }}">
                    @csrf

                    <div class="admin-form-group">
                        <label for="apply_transaction">Select Pending Rent</label>
                        <select id="apply_transaction" name="transaction_id" class="admin-select" required>
                            @foreach ($pendingRents as $rent)
                                <option value="{{ $rent->id }}">
                                    {{ $rent->month->format('F Y') }} — {{ $rent->assignment->room->name }} — ${{ number_format($rent->amount, 2) }} due
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="admin-form-group">
                        <label for="apply_amount">Amount to Apply (CAD)</label>
                        @include('admin.partials.currency-input', [
                            'name' => 'amount',
                            'id' => 'apply_amount',
                            'value' => old('amount', $creditBalance),
                            'required' => true,
                        ])
                        <div class="admin-form-help">Max available: {{ $fmt($creditBalance) }}</div>
                        @error('amount')<div class="admin-form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="admin-form-actions">
                        <button type="submit" class="admin-btn admin-btn--primary">Apply Credit</button>
                    </div>
                </form>
            @elseif ($creditBalance <= 0)
                <p class="admin-form-help">No credit available to apply.</p>
            @else
                <p class="admin-form-help">No pending rent for this tenant.</p>
            @endif
        </div>
    </div>

    {{-- Credit Ledger --}}
    <div class="admin-card">
        <div class="admin-card__title">Credit Ledger</div>

        <div class="admin-table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($creditEntries as $entry)
                        <tr>
                            <td>{{ $entry->recorded_at->format('M j, Y') }}</td>
                            <td>{{ $entry->typeLabel() }}</td>
                            <td>
                                {{ $entry->description }}
                                @if ($entry->notes)
                                    <div class="admin-form-help">{{ $entry->notes }}</div>
                                @endif
                            </td>
                            <td class="{{ $entry->isCredit() ? 'admin-stat__value--positive' : 'admin-stat__value--negative' }}">
                                {{ $entry->isCredit() ? '+' : '' }}{{ $fmt($entry->amount) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="admin-table__empty">No credit entries yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Adjustment & Refund --}}
    @if ($creditBalance > 0)
        <div class="admin-form-grid-2">
            <div class="admin-card">
                <div class="admin-card__title">Refund Credit</div>
                <form method="POST" action="{{ route('admin.moore-park.credits.refund', $guest) }}">
                    @csrf
                    <div class="admin-form-group">
                        <label for="refund_amount">Amount (CAD)</label>
                        @include('admin.partials.currency-input', [
                            'name' => 'amount',
                            'id' => 'refund_amount',
                            'value' => old('refund_amount'),
                            'required' => true,
                        ])
                        <div class="admin-form-help">Max: {{ $fmt($creditBalance) }}</div>
                    </div>
                    <div class="admin-form-group">
                        <label for="refund_notes">Notes (optional)</label>
                        <textarea id="refund_notes" name="notes" class="admin-textarea" rows="2"></textarea>
                    </div>
                    <div class="admin-form-actions">
                        <button type="submit" class="admin-btn admin-btn--danger">Refund to Tenant</button>
                    </div>
                </form>
            </div>

            <div class="admin-card">
                <div class="admin-card__title">Manual Adjustment</div>
                <form method="POST" action="{{ route('admin.moore-park.credits.adjust', $guest) }}">
                    @csrf
                    <div class="admin-form-group">
                        <label for="adjust_amount">Amount (+ to add, - to remove)</label>
                        <input type="number" id="adjust_amount" name="amount" class="admin-input" step="0.01" required value="{{ old('adjust_amount') }}">
                    </div>
                    <div class="admin-form-group">
                        <label for="adjust_reason">Reason</label>
                        <input type="text" id="adjust_reason" name="reason" class="admin-input" required value="{{ old('adjust_reason') }}" placeholder="e.g. Correction for duplicate entry">
                    </div>
                    <div class="admin-form-actions">
                        <button type="submit" class="admin-btn admin-btn--ghost">Apply Adjustment</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
