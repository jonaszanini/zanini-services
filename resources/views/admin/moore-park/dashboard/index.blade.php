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
        'category' => ($categoryFilter ?? '') ?: null,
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

    @include('admin.moore-park.partials.missing-utility-line-form', [
        'month' => $month,
        'missingUtilities' => $missingUtilities,
    ])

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
                <div class="admin-stat__sub">
                    Rent paid
                    @if (($figures['short_stay_income'] ?? 0) > 0)
                        + {{ $fmt($figures['short_stay_income']) }} short stays
                    @endif
                </div>
                @if (($figures['partial_rent_remaining'] ?? 0) >= 0.01)
                    <div class="admin-stat__sub">Paid {{ $fmt($figures['partial_rent_paid']) }} of {{ $fmt($figures['partial_rent_expected']) }}, {{ $fmt($figures['partial_rent_remaining']) }} remaining</div>
                @endif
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

        {{-- Owner Costs Section (always shown) --}}
        <div class="admin-card">
            <div class="admin-section-header">
                <h3 class="admin-section-header__title">Owner Costs</h3>
            </div>
            @if (($figures['owner_costs']['total'] ?? 0) > 0)
                <div class="admin-form-help" style="margin-bottom: 12px;">Expenses to be covered by the property owner (not part of partnership split).</div>
                <table style="width: 100%; font-size: 14px;">
                    <tr>
                        <td style="color: var(--admin-muted); padding: 4px 0;">Total owner costs</td>
                        <td style="text-align: right; padding: 4px 0;">{{ $fmt($figures['owner_costs']['total']) }}</td>
                    </tr>
                    <tr>
                        <td style="color: var(--admin-muted); padding: 4px 0;">Owner contribution received</td>
                        <td style="text-align: right; padding: 4px 0;">{{ $fmt($figures['owner_costs']['owner_contribution']) }}</td>
                    </tr>
                    <tr style="border-top: 1px solid var(--admin-border); font-weight: 700;">
                        <td style="padding: 8px 0 4px;">Still owed by owner</td>
                        <td style="text-align: right; padding: 8px 0 4px;">{{ $fmt($figures['owner_costs']['owed_by_owner']) }}</td>
                    </tr>
                    @foreach ($partnerConstants as $key => $partner)
                        @if ($figures['owner_costs']['reimbursements'][$partner] > 0)
                            <tr>
                                <td style="color: var(--admin-muted); padding: 4px 0;">{{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }} owed by owner</td>
                                <td style="text-align: right; padding: 4px 0;">{{ $fmt($figures['owner_costs']['reimbursements'][$partner]) }}</td>
                            </tr>
                        @endif
                    @endforeach
                </table>
            @else
                <div class="admin-empty-state">
                    <div class="admin-empty-state__title">No owner costs this month</div>
                    Expenses paid out-of-pocket by {{ \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_LANDLORD) }} for {{ $month->format('F Y') }} will appear here.
                </div>
            @endif
        </div>
    </div>

    {{-- Short Stays Section (always shown) --}}
    <div class="admin-card">
        <div class="admin-section-header">
            <h3 class="admin-section-header__title">Short-Term Stays</h3>
        </div>
        @if ($shortStays->isNotEmpty())
        <div class="admin-card">
            <div class="admin-card__title">Short-Term Stays</div>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Platform</th>
                            <th>Guest</th>
                            <th>Room</th>
                            <th>Dates</th>
                            <th>Amount</th>
                            <th>Payout</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($shortStays as $stay)
                            <tr>
                                <td>{{ $stay->platformLabel() }}</td>
                                <td>{{ $stay->guest_name }}</td>
                                <td>{{ $stay->room->name }}</td>
                                <td>
                                    {{ $stay->check_in->format('M j') }}–{{ $stay->check_out->format('M j') }}
                                    <div class="admin-form-help">{{ $stay->nightsCount() }} {{ $stay->nightsCount() === 1 ? 'night' : 'nights' }}</div>
                                </td>
                                <td>${{ number_format($stay->totalAmount(), 2) }}</td>
                                <td>
                                    @if ($stay->is_paid)
                                        <span class="admin-badge admin-badge--paid">Received</span>
                                        @if ($stay->payout_date)
                                            <div class="admin-form-help">{{ $stay->payout_date->format('M j, Y') }}</div>
                                        @endif
                                    @else
                                        <span class="admin-badge admin-badge--pending">Pending</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="admin-table__actions">
                                        @unless ($stay->is_paid)
                                            <details style="position: relative;">
                                                <summary class="mp-ledger-mark-paid">Mark Received</summary>
                                                <form method="POST" action="{{ route('admin.moore-park.short-stays.mark-paid', $stay) }}" style="position: absolute; right: 0; top: 100%; background: var(--admin-bg); border: 1px solid var(--admin-border); border-radius: 8px; padding: 12px; z-index: 10; min-width: 200px;">
                                                    @csrf
                                                    <div class="admin-form-group" style="margin-bottom: 8px;">
                                                        <label for="payout_date_{{ $stay->id }}">Payout Date</label>
                                                        <input id="payout_date_{{ $stay->id }}" name="payout_date" type="date" class="admin-input" value="{{ now()->format('Y-m-d') }}" required>
                                                    </div>
                                                    <div class="admin-form-actions">
                                                        <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Confirm</button>
                                                    </div>
                                                </form>
                                            </details>
                                        @endunless
                                        <form method="POST" action="{{ route('admin.moore-park.short-stays.destroy', $stay) }}" data-confirm="Delete this short stay?" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="mp-ledger-mark-paid mp-ledger-mark-paid--danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="admin-empty-state">
                <div class="admin-empty-state__title">No short stays this month</div>
                Short-term rentals and Airbnb bookings for {{ $month->format('F Y') }} will appear here.
            </div>
        @endif
    </div>

    <div class="admin-fab-group">
        <button type="button" class="admin-fab admin-fab--secondary" data-modal-open="add-rent-modal">+ Rent line</button>
        <button type="button" class="admin-fab admin-fab--secondary" data-modal-open="short-stay-modal">+ Short Stay</button>
        <button type="button" class="admin-fab admin-fab--secondary" data-modal-open="expense-modal">+ Expense</button>
        <button type="button" class="admin-fab admin-fab--secondary" data-modal-open="refund-modal">+ Refund</button>
        <button type="button" class="admin-fab" data-modal-open="distribution-modal">+ Partner Draw</button>
    </div>

    <x-admin-modal id="add-rent-modal" title="Add rent line" :open="($openModal ?? '') === 'add-rent'">
        @include('admin.moore-park.transactions._add-rent-form', ['month' => $month, 'assignments' => $assignments])
    </x-admin-modal>

    <x-admin-modal id="short-stay-modal" title="Add Short-Term Stay" :open="($openModal ?? '') === 'short-stay'">
        @include('admin.moore-park.transactions._short-stay-form', ['month' => $month, 'rooms' => $rooms])
    </x-admin-modal>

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

    @if ($editTransaction && $editTransaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME && ($openModal ?? '') === 'edit-rent')
        <x-admin-modal id="edit-rent-modal" title="Edit rent amount" :open="true">
            @include('admin.moore-park.transactions._edit-rent-form', ['transaction' => $editTransaction])
        </x-admin-modal>
    @endif

    @if ($editTransaction && $editTransaction->isUnpaidPendingRent() && ($openModal ?? '') === 'remove-rent')
        <x-admin-modal id="remove-rent-modal" title="Remove unpaid rent" :open="true">
            @include('admin.moore-park.transactions._remove-rent-form', ['transaction' => $editTransaction])
        </x-admin-modal>
    @endif
@endsection
