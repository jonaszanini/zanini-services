@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Financial Ledger')

@php
    $prevMonth = $month->copy()->subMonth()->format('Y-m-d');
    $nextMonth = $month->copy()->addMonth()->format('Y-m-d');

    $typeLabels = [
        \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME => 'Rent',
        \App\Models\MoorePark\Transaction::TYPE_UTILITY_EXPENSE => 'Utility',
        \App\Models\MoorePark\Transaction::TYPE_SUPPLY_EXPENSE => 'Supply expense',
        \App\Models\MoorePark\Transaction::TYPE_GUEST_REFUND => 'Guest refund',
        \App\Models\MoorePark\Transaction::TYPE_DISTRIBUTION => 'Distribution',
    ];
@endphp

@section('content')
    @include('admin.moore-park.partials.subnav')

    <div class="admin-month-nav">
        <a href="{{ route('admin.moore-park.transactions.index', ['month' => $prevMonth, 'type' => $typeFilter, 'status' => $statusFilter]) }}" class="admin-btn admin-btn--ghost admin-btn--sm">&larr; Prev</a>
        <div class="admin-month-nav__label">{{ $month->format('F Y') }}</div>
        <a href="{{ route('admin.moore-park.transactions.index', ['month' => $nextMonth, 'type' => $typeFilter, 'status' => $statusFilter]) }}" class="admin-btn admin-btn--ghost admin-btn--sm">Next &rarr;</a>
    </div>

    <div class="admin-card">
        <form method="GET" action="{{ route('admin.moore-park.transactions.index') }}" class="cp-filters">
            <input type="hidden" name="month" value="{{ $month->format('Y-m-d') }}">
            <div class="cp-filters__fields">
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="type" class="sr-only">Type</label>
                    <select id="type" name="type" class="admin-select">
                        <option value="">All types</option>
                        @foreach ($typeLabels as $value => $label)
                            <option value="{{ $value }}" @selected($typeFilter === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="status" class="sr-only">Status</label>
                    <select id="status" name="status" class="admin-select">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\MoorePark\Transaction::STATUSES as $status)
                            <option value="{{ $status }}" @selected($statusFilter === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="cp-filters__actions">
                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Apply</button>
                <a href="{{ route('admin.moore-park.transactions.index', ['month' => $month->format('Y-m-d')]) }}" class="admin-btn admin-btn--ghost admin-btn--sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div class="admin-table-scroll">
            <table class="admin-table mp-ledger-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Due</th>
                        <th>Paid</th>
                        <th>Diff</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        @php
                            $rowTone = match ($transaction->type) {
                                \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME => 'rent',
                                \App\Models\MoorePark\Transaction::TYPE_DISTRIBUTION => 'distribution',
                                default => 'expense',
                            };
                            $expectedAmount = $transaction->expectedAmount();
                            $paidAmount = $transaction->paidAmount();
                            $amountDiff = $transaction->amountDifference();
                        @endphp
                        <tr class="mp-ledger-row mp-ledger-row--{{ $rowTone }}">
                            <td>{{ $typeLabels[$transaction->type] ?? $transaction->type }}</td>
                            <td>
                                @if ($transaction->assignment)
                                    {{ $transaction->assignment->guest->name }} &middot; {{ $transaction->assignment->room->name }}
                                @elseif ($transaction->utility)
                                    {{ $transaction->utility->name }}
                                @elseif ($transaction->guest)
                                    {{ $transaction->guest->name }}
                                @else
                                    {{ $transaction->description }}
                                @endif
                                @if ($transaction->partner)
                                    <div class="admin-form-help">{{ \App\Models\MoorePark\Transaction::partnerLabel($transaction->partner) }}</div>
                                @endif
                                @if ($transaction->paid_by)
                                    <div class="admin-form-help">Paid by: {{ \App\Models\MoorePark\Transaction::partnerLabel($transaction->paid_by) }}</div>
                                @endif
                            </td>
                            <td>
                                @if (
                                    $expectedAmount <= 0
                                    && $transaction->status === \App\Models\MoorePark\Transaction::STATUS_PENDING
                                )
                                    <span class="admin-badge admin-badge--pending">Enter amount</span>
                                @else
                                    ${{ number_format($expectedAmount, 2) }}
                                @endif
                            </td>
                            <td>
                                @if ($paidAmount !== null)
                                    ${{ number_format($paidAmount, 2) }}
                                @else
                                    <span class="admin-form-help">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                @if ($amountDiff === null)
                                    <span class="admin-form-help">&mdash;</span>
                                @elseif ($amountDiff > 0)
                                    <span class="mp-ledger-diff mp-ledger-diff--over">+${{ number_format($amountDiff, 2) }}</span>
                                @else
                                    <span class="mp-ledger-diff mp-ledger-diff--under">-${{ number_format(abs($amountDiff), 2) }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="admin-badge admin-badge--{{ $transaction->status }}">{{ ucfirst($transaction->status) }}</span>
                                @if ($transaction->isPaid() && $transaction->payment_method)
                                    <div class="admin-form-help">
                                        {{ ucfirst($transaction->payment_method) }}
                                        @if ($transaction->paid_at)
                                            &middot; {{ $transaction->paid_at->format('M j, Y') }}
                                        @endif
                                        @if ($transaction->etransferEmail) &middot; {{ $transaction->etransferEmail->email }} @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($transaction->status === \App\Models\MoorePark\Transaction::STATUS_PENDING)
                                    <details>
                                        <summary class="mp-ledger-mark-paid">Mark Paid</summary>
                                        <form method="POST" action="{{ route('admin.moore-park.transactions.mark-paid', $transaction) }}" style="margin-top:8px; min-width: 220px;">
                                            @csrf
                                            <div class="admin-form-group">
                                                @if ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME)
                                                    <label for="amount_{{ $transaction->id }}">Amount actually paid (CAD)</label>
                                                    @include('admin.partials.currency-input', [
                                                        'name' => 'amount',
                                                        'id' => 'amount_'.$transaction->id,
                                                        'value' => (float) $transaction->amount > 0 ? $transaction->amount : null,
                                                        'required' => true,
                                                        'allowEmpty' => (float) $transaction->amount <= 0,
                                                    ])
                                                    <div class="admin-form-help">
                                                        Due: ${{ number_format($expectedAmount, 2) }}.
                                                        Enter less if they paid partially — the remainder stays pending.
                                                    </div>
                                                @else
                                                    <label for="amount_{{ $transaction->id }}">Amount (CAD)</label>
                                                    @include('admin.partials.currency-input', [
                                                        'name' => 'amount',
                                                        'id' => 'amount_'.$transaction->id,
                                                        'value' => (float) $transaction->amount > 0 ? $transaction->amount : null,
                                                        'required' => true,
                                                        'allowEmpty' => (float) $transaction->amount <= 0,
                                                    ])
                                                @endif
                                            </div>
                                            @if ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME)
                                                <div class="admin-form-group">
                                                    <label for="paid_date_{{ $transaction->id }}">Paid date</label>
                                                    <input
                                                        id="paid_date_{{ $transaction->id }}"
                                                        name="paid_date"
                                                        type="date"
                                                        class="admin-input"
                                                        value="{{ now()->format('Y-m-d') }}"
                                                        required
                                                    >
                                                </div>
                                            @endif
                                            <div class="admin-form-group">
                                                <label class="sr-only" for="payment_method_{{ $transaction->id }}">Method</label>
                                                <select id="payment_method_{{ $transaction->id }}" name="payment_method" class="admin-select">
                                                    <option value="{{ \App\Models\MoorePark\Transaction::METHOD_ETRANSFER }}" selected>eTransfer</option>
                                                    <option value="{{ \App\Models\MoorePark\Transaction::METHOD_CASH }}">Cash</option>
                                                </select>
                                            </div>
                                            <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm admin-btn--block">Confirm</button>
                                        </form>
                                    </details>
                                @elseif (
                                    $transaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME
                                    && $transaction->status === \App\Models\MoorePark\Transaction::STATUS_PAID
                                )
                                    <form
                                        method="POST"
                                        action="{{ route('admin.moore-park.transactions.revert-paid', $transaction) }}"
                                        onsubmit="return confirm('Revert this rent payment back to pending?');"
                                    >
                                        @csrf
                                        <button type="submit" class="admin-btn admin-btn--ghost admin-btn--sm">Revert</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="admin-table__empty">No transactions for {{ $month->format('F Y') }} yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $transactions->links('pagination.admin') }}
    </div>

    <div class="admin-fab-group">
        <a href="{{ route('admin.moore-park.transactions.expenses.create', ['month' => $month->format('Y-m-d')]) }}" class="admin-fab admin-fab--secondary">+ Expense</a>
        <a href="{{ route('admin.moore-park.transactions.refunds.create', ['month' => $month->format('Y-m-d')]) }}" class="admin-fab admin-fab--secondary">+ Refund</a>
        <a href="{{ route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')]) }}" class="admin-fab">+ Partner Draw</a>
    </div>
@endsection
