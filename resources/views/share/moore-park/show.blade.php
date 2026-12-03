@extends('share.layouts.app')

@section('title', 'Moore Park, '.$month->format('F Y'))

@php
    $figures = $report['figures'];
    $fmt = fn ($n) => '$'.number_format((float) $n, 2);
    $partnerConstants = [
        \App\Models\MoorePark\Transaction::PARTNER_LANDLORD,
        \App\Models\MoorePark\Transaction::PARTNER_MANAGER,
    ];
    $prevNavMonth = \Carbon\Carbon::createFromFormat('Y-m-d', $prevMonth);
    $nextNavMonth = \Carbon\Carbon::createFromFormat('Y-m-d', $nextMonth);
@endphp

@section('content')
    <p class="admin-form-help share-page__intro">
        Read-only view of the selected month, always up to date.
    </p>

    <div class="admin-card share-no-print" style="margin-bottom: 16px;">
        <form method="GET" action="{{ route('share.moore-park.show', $shareToken) }}" class="cp-filters">
            <div class="cp-filters__fields">
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="share-month">Month</label>
                    <input
                        id="share-month"
                        name="month"
                        type="month"
                        class="admin-input"
                        value="{{ $month->format('Y-m') }}"
                        required
                    >
                </div>
            </div>
            <div class="cp-filters__actions">
                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Apply</button>
            </div>
        </form>
        <nav class="share-month-nav" style="margin-top: 12px;" aria-label="Month navigation">
            <div class="share-month-nav__label">{{ $month->format('F Y') }}</div>
            <div class="share-month-nav__arrows">
                <a
                    href="{{ route('share.moore-park.show', ['token' => $shareToken, 'month' => $prevMonth]) }}"
                    class="admin-btn admin-btn--ghost share-month-nav__btn"
                    aria-label="Previous month, {{ $prevNavMonth->format('F Y') }}"
                >
                    <svg class="share-month-nav__icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path fill="currentColor" d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/>
                    </svg>
                    <span class="share-month-nav__abbrev">{{ $prevNavMonth->format('M') }}</span>
                </a>
                <a
                    href="{{ route('share.moore-park.show', ['token' => $shareToken, 'month' => $nextMonth]) }}"
                    class="admin-btn admin-btn--ghost share-month-nav__btn"
                    aria-label="Next month, {{ $nextNavMonth->format('F Y') }}"
                >
                    <span class="share-month-nav__abbrev">{{ $nextNavMonth->format('M') }}</span>
                    <svg class="share-month-nav__icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path fill="currentColor" d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
                    </svg>
                </a>
            </div>
        </nav>
        <div class="admin-form-actions" style="margin-top: 12px;">
            <button type="button" class="admin-btn admin-btn--ghost" data-share-print>Print / Save PDF</button>
        </div>
    </div>

    @if (count($report['tenant_rows']) > 0)
        <div class="admin-card">
            <div class="admin-card__title">
                <div class="admin-label-row">
                    Rent by tenant
                    @include('admin.partials.info-tip', [
                        'align' => 'end',
                        'label' => 'About rent by tenant',
                        'text' => 'We only show the room or first name, no contact details.',
                    ])
                </div>
            </div>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Tenant</th>
                            <th>Billed</th>
                            <th>Received</th>
                            <th>Unpaid</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['tenant_rows'] as $row)
                            @php
                                $receivedClass = $row['received'] >= $row['billed']
                                    ? 'admin-stat__value--positive'
                                    : 'admin-stat__value--negative';
                            @endphp
                            <tr>
                                <td>
                                    <div>{{ $row['room_label'] }}</div>
                                    @if ($row['tenant_first_name'])
                                        <div class="admin-stat__sub">{{ $row['tenant_first_name'] }}</div>
                                    @else
                                        <div class="admin-stat__sub">Vacant</div>
                                    @endif
                                </td>
                                <td>{{ $fmt($row['billed']) }}</td>
                                <td><span class="{{ $receivedClass }}">{{ $fmt($row['received']) }}</span></td>
                                <td>{{ $fmt($row['unpaid']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="admin-stat-grid" style="margin-top: 16px;">
        <div class="admin-stat">
            <div class="admin-stat__label">Estimated Income</div>
            <div class="admin-stat__value">{{ $fmt($figures['estimated_income']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Real Income</div>
            <div class="admin-stat__value admin-stat__value--positive">{{ $fmt($figures['real_income']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Estimated Expenses</div>
            <div class="admin-stat__value">{{ $fmt($figures['estimated_expenses']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Real Expenses</div>
            <div class="admin-stat__value admin-stat__value--negative">{{ $fmt($figures['real_expenses']) }}</div>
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

    @if (count($report['expense_rows']) > 0)
        <div class="admin-card">
            <div class="admin-card__title">Expenses this month</div>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['expense_rows'] as $row)
                            <tr>
                                <td>
                                    {{ $row['label'] }}
                                    @if ($row['is_owner_cost'])
                                        <span class="admin-badge admin-badge--archived">Owner cost</span>
                                    @endif
                                </td>
                                <td>{{ $fmt($row['amount']) }}</td>
                                <td>{{ $row['paid'] ? 'Paid' : 'Pending' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="admin-form-grid-2">
        @foreach ($partnerConstants as $partner)
            <div class="admin-card">
                <div class="admin-card__title">{{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }}'s Share</div>
                <div class="admin-form-help">Split: {{ rtrim(rtrim(number_format($figures['split_percentages'][$partner], 2), '0'), '.') }}%</div>

                <table class="share-partner-table">
                    <tr>
                        <td>Reimbursement (out-of-pocket)</td>
                        <td>{{ $fmt($figures['reimbursements'][$partner]) }}</td>
                    </tr>
                    <tr>
                        <td>Percentage split of net balance</td>
                        <td>{{ $fmt($figures['split_share'][$partner]) }}</td>
                    </tr>
                    <tr class="share-partner-table__total">
                        <td>Total share this month</td>
                        <td>{{ $fmt($figures['total_share'][$partner]) }}</td>
                    </tr>
                    <tr>
                        <td>Already distributed</td>
                        <td>{{ $fmt($figures['distributed'][$partner]) }}</td>
                    </tr>
                    <tr>
                        <td>Remaining to distribute</td>
                        <td>{{ $fmt($figures['remaining_to_distribute'][$partner]) }}</td>
                    </tr>
                </table>
            </div>
        @endforeach
    </div>

    @if (count($report['distribution_rows']) > 0)
        <div class="admin-card">
            <div class="admin-card__title">Partner draws</div>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Partner</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['distribution_rows'] as $row)
                            <tr>
                                <td>{{ $row['partner'] }}</td>
                                <td>{{ $fmt($row['amount']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection