@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Room rentals, payments, and partner profit splits.')

@php
    $fmt = fn ($n) => '$'.number_format((float) $n, 2);
    $prevMonth = $month->copy()->subMonth()->format('Y-m-d');
    $nextMonth = $month->copy()->addMonth()->format('Y-m-d');
    $monthNavQuery = array_filter([
        'type' => $typeFilter ?: null,
        'status' => $statusFilter ?: null,
    ]);
@endphp

@section('content')
    @include('admin.moore-park.partials.subnav')

    <div class="admin-month-nav">
        <a href="{{ route('admin.moore-park.dashboard', array_merge(['month' => $prevMonth], $monthNavQuery)) }}" class="admin-btn admin-btn--ghost admin-btn--sm admin-month-nav__btn">&larr; Prev</a>
        <div class="admin-month-nav__label">{{ $month->format('F Y') }}</div>
        <a href="{{ route('admin.moore-park.dashboard', array_merge(['month' => $nextMonth], $monthNavQuery)) }}" class="admin-btn admin-btn--ghost admin-btn--sm admin-month-nav__btn">Next &rarr;</a>
        @if ($canInitializeMonth)
            <div class="admin-month-nav__init">
                @include('admin.moore-park.partials.initialize-month-button', ['month' => $month, 'redirect' => 'dashboard'])
            </div>
        @elseif ($canSyncUtilities)
            <div class="admin-month-nav__init">
                <form method="POST" action="{{ route('admin.moore-park.transactions.sync-utilities') }}" class="mp-initialize-month">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month->format('Y-m-d') }}">
                    <button type="submit" class="admin-btn admin-btn--sm" title="Add any new recurring utilities that were created after this month was initialized">
                        Sync Recurring Bills
                    </button>
                </form>
            </div>
        @endif
    </div>

    @include('admin.moore-park.partials.ledger-table')

    <div class="mp-dashboard-figures">
        <div class="admin-stat-grid">
            <div class="admin-stat">
                <div class="admin-stat__label">Estimated Income</div>
                <div class="admin-stat__value">{{ $fmt($figures['estimated_income']) }}</div>
                <div class="admin-stat__sub">All rent expected this month</div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat__label">Real Income</div>
                <div class="admin-stat__value admin-stat__value--positive">{{ $fmt($figures['real_income']) }}</div>
                <div class="admin-stat__sub">Rent actually marked paid</div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat__label">Estimated Expenses</div>
                <div class="admin-stat__value">{{ $fmt($figures['estimated_expenses']) }}</div>
                <div class="admin-stat__sub">Utilities + logged expenses</div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat__label">Real Expenses</div>
                <div class="admin-stat__value admin-stat__value--negative">{{ $fmt($figures['real_expenses']) }}</div>
                <div class="admin-stat__sub">Expenses actually marked paid</div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__title">Net Balance</div>
            <p style="margin-bottom: 4px;">
                <span class="admin-stat__value {{ $figures['net_balance'] >= 0 ? 'admin-stat__value--positive' : 'admin-stat__value--negative' }}" style="font-size: 28px;">
                    {{ $fmt($figures['net_balance']) }}
                </span>
            </p>
            <div class="admin-form-help">Real income minus real expenses for {{ $month->format('F Y') }}.</div>
        </div>

        <div class="admin-form-grid-2">
            @foreach ($partnerConstants as $key => $partner)
                <div class="admin-card">
                    <div class="admin-card__title">{{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }}'s Share</div>
                    <div class="admin-form-help">Split: {{ rtrim(rtrim(number_format($figures['split_percentages'][$partner], 2), '0'), '.') }}%</div>

                    <table style="width: 100%; margin-top: 12px; font-size: 14px;">
                        <tr>
                            <td style="color: var(--admin-muted); padding: 4px 0;">Reimbursement (out-of-pocket)</td>
                            <td style="text-align: right; padding: 4px 0;">{{ $fmt($figures['reimbursements'][$partner]) }}</td>
                        </tr>
                        <tr>
                            <td style="color: var(--admin-muted); padding: 4px 0;">Percentage split of net balance</td>
                            <td style="text-align: right; padding: 4px 0;">{{ $fmt($figures['split_share'][$partner]) }}</td>
                        </tr>
                        <tr style="border-top: 1px solid var(--admin-border); font-weight: 700;">
                            <td style="padding: 8px 0 4px;">Total share this month</td>
                            <td style="text-align: right; padding: 8px 0 4px;">{{ $fmt($figures['total_share'][$partner]) }}</td>
                        </tr>
                        <tr>
                            <td style="color: var(--admin-muted); padding: 4px 0;">Already distributed</td>
                            <td style="text-align: right; padding: 4px 0;">{{ $fmt($figures['distributed'][$partner]) }}</td>
                        </tr>
                        <tr style="font-weight: 700;">
                            <td style="padding: 4px 0;">Remaining to distribute</td>
                            <td style="text-align: right; padding: 4px 0;" class="{{ $figures['remaining_to_distribute'][$partner] >= 0 ? '' : 'admin-form-error' }}">
                                {{ $fmt($figures['remaining_to_distribute'][$partner]) }}
                            </td>
                        </tr>
                    </table>
                </div>
            @endforeach
        </div>

        {{-- Short Stays Section --}}
        <div class="admin-card">
            <div class="admin-section-header">
                <h3 class="admin-section-header__title">Short Stays</h3>
                <a href="{{ route('admin.moore-park.assignments.create') }}" class="admin-btn admin-btn--sm">+ Add Short Stay</a>
            </div>
            @if ($shortStays->isEmpty())
                <div class="admin-empty-state">
                    <div class="admin-empty-state__title">No short stays this month</div>
                    Short-term rentals and Airbnb bookings for {{ $month->format('F Y') }} will appear here.
                </div>
            @else
                <div class="admin-table-scroll">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Guest</th>
                                <th>Room</th>
                                <th>Dates</th>
                                <th>Rate</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shortStays as $stay)
                                <tr>
                                    <td>
                                        {{ $stay->guest->displayName() }}
                                        @if ($stay->guest->isAirbnb())
                                            <span class="admin-badge admin-badge--pending">Airbnb</span>
                                        @endif
                                    </td>
                                    <td>{{ $stay->room->name }}</td>
                                    <td>
                                        {{ $stay->start_date->format('M j') }}
                                        @if ($stay->end_date)
                                            &ndash; {{ $stay->end_date->format('M j, Y') }}
                                        @endif
                                    </td>
                                    <td>{{ $stay->rentLabel() }}</td>
                                    <td>
                                        <div class="admin-table__actions">
                                            <a href="{{ route('admin.moore-park.assignments.edit', $stay) }}" class="admin-btn admin-btn--ghost admin-btn--sm">
                                                Manage
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Owner Costs Section --}}
        <div class="admin-card">
            <div class="admin-section-header">
                <h3 class="admin-section-header__title">Owner Costs</h3>
            </div>
            @if ($ownerCosts->isEmpty())
                <div class="admin-empty-state">
                    <div class="admin-empty-state__title">No owner costs this month</div>
                    Expenses paid out-of-pocket by {{ \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_LANDLORD) }} for {{ $month->format('F Y') }} will appear here.
                </div>
            @else
                <div class="admin-table-scroll">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Date Paid</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ownerCosts as $cost)
                                <tr>
                                    <td>
                                        @if ($cost->utility)
                                            {{ $cost->utility->name }}
                                        @else
                                            {{ $cost->description }}
                                        @endif
                                    </td>
                                    <td>{{ $fmt($cost->amount) }}</td>
                                    <td>{{ $cost->paid_at ? $cost->paid_at->format('M j, Y') : '—' }}</td>
                                    <td>
                                        <span class="admin-badge admin-badge--{{ $cost->status }}">{{ ucfirst($cost->status) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="admin-fab-group">
        <button type="button" class="admin-fab admin-fab--secondary" data-modal-open="expense-modal">+ Expense</button>
        <button type="button" class="admin-fab admin-fab--secondary" data-modal-open="refund-modal">+ Refund</button>
        <button type="button" class="admin-fab" data-modal-open="distribution-modal">+ Partner Draw</button>
    </div>

    <x-admin-modal id="expense-modal" title="Log an expense" :open="($openModal ?? '') === 'expense'">
        @include('admin.moore-park.transactions._expense-form', ['month' => $month])
    </x-admin-modal>

    <x-admin-modal id="refund-modal" title="Log a guest refund" :open="($openModal ?? '') === 'refund'">
        @include('admin.moore-park.transactions._refund-form', ['month' => $month, 'guests' => $guests])
    </x-admin-modal>

    <x-admin-modal id="distribution-modal" title="Log a Partner Distribution" :open="($openModal ?? '') === 'distribution'">
        @include('admin.moore-park.partials.distribution-form', ['month' => $month, 'redirect' => 'dashboard'])
    </x-admin-modal>

    @if ($editTransaction && $editTransaction->type === \App\Models\MoorePark\Transaction::TYPE_SUPPLY_EXPENSE)
        <x-admin-modal id="edit-expense-modal" title="Edit expense" :open="($openModal ?? '') === 'edit-expense'">
            @include('admin.moore-park.transactions._edit-expense-form', ['transaction' => $editTransaction, 'month' => $month])
        </x-admin-modal>
    @endif

    @if ($editTransaction && $editTransaction->type === \App\Models\MoorePark\Transaction::TYPE_GUEST_REFUND)
        <x-admin-modal id="edit-refund-modal" title="Edit refund" :open="($openModal ?? '') === 'edit-refund'">
            @include('admin.moore-park.transactions._edit-refund-form', ['transaction' => $editTransaction, 'month' => $month, 'guests' => $guests])
        </x-admin-modal>
    @endif

    @if ($editTransaction && $editTransaction->type === \App\Models\MoorePark\Transaction::TYPE_DISTRIBUTION)
        <x-admin-modal id="edit-distribution-modal" title="Edit distribution" :open="($openModal ?? '') === 'edit-distribution'">
            @include('admin.moore-park.transactions._edit-distribution-form', ['transaction' => $editTransaction, 'month' => $month])
        </x-admin-modal>
    @endif

    @if ($editTransaction && $editTransaction->type === \App\Models\MoorePark\Transaction::TYPE_UTILITY_EXPENSE && $editTransaction->status === \App\Models\MoorePark\Transaction::STATUS_PAID)
        <x-admin-modal id="edit-utility-modal" title="Edit utility payment" :open="($openModal ?? '') === 'edit-utility'">
            @include('admin.moore-park.transactions._edit-utility-form', ['transaction' => $editTransaction, 'month' => $month])
        </x-admin-modal>
    @endif
@endsection
