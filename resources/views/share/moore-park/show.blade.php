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
        This page shows how the month is going. It updates when you open it.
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
                    Rent by room
                    @include('admin.partials.info-tip', [
                        'align' => 'end',
                        'label' => 'About rent by room',
                        'text' => 'We only show the room and first name. No contact details.',
                    ])
                </div>
            </div>
            <div class="share-card-list">
                @foreach ($report['tenant_rows'] as $row)
                    @php
                        $receivedClass = $row['received'] >= $row['billed']
                            ? 'admin-stat__value--positive'
                            : 'admin-stat__value--negative';
                    @endphp
                    <div class="share-detail-card">
                        <div class="share-detail-card__title">{{ $row['room_label'] }}</div>
                        @if ($row['tenant_first_name'])
                            <div class="share-detail-card__sub">{{ $row['tenant_first_name'] }}</div>
                        @else
                            <div class="share-detail-card__sub">Vacant</div>
                        @endif
                        <div class="share-rent-rows">
                            <div class="share-rent-row">
                                <span class="share-rent-row__label">Amount owed</span>
                                <span class="share-rent-row__value">{{ $fmt($row['billed']) }}</span>
                            </div>
                            <div class="share-rent-row">
                                <span class="share-rent-row__label">Received</span>
                                <span class="share-rent-row__value {{ $receivedClass }}">{{ $fmt($row['received']) }}</span>
                            </div>
                            <div class="share-rent-row">
                                <span class="share-rent-row__label">Still owed</span>
                                <span class="share-rent-row__value">{{ $fmt($row['unpaid']) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="admin-stat-grid share-stat-grid" style="margin-top: 16px;">
        <div class="admin-stat">
            <div class="admin-stat__label">Expected income</div>
            <div class="admin-stat__value">{{ $fmt($figures['estimated_income']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Money received</div>
            <div class="admin-stat__value admin-stat__value--positive">{{ $fmt($figures['real_income']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Expected bills</div>
            <div class="admin-stat__value">{{ $fmt($figures['estimated_expenses']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Bills paid</div>
            <div class="admin-stat__value admin-stat__value--negative">{{ $fmt($figures['real_expenses']) }}</div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card__title">Net Balance</div>
        <p style="margin-bottom: 8px;">
            <span class="admin-stat__value {{ $figures['net_balance'] >= 0 ? 'admin-stat__value--positive' : 'admin-stat__value--negative' }} share-net-balance__value">
                {{ $fmt($figures['net_balance']) }}
            </span>
        </p>
        <div class="admin-form-help share-plain-help">Money in minus money out for {{ $month->format('F Y') }}.</div>
    </div>

    @if (count($report['expense_rows']) > 0)
        <div class="admin-card">
            <div class="admin-card__title">Bills this month</div>
            <div class="share-card-list">
                @foreach ($report['expense_rows'] as $row)
                    <div class="share-detail-card">
                        <div class="share-detail-card__title">{{ $row['label'] }}</div>
                        <div class="share-detail-card__amount">{{ $fmt($row['amount']) }}</div>
                        <div class="share-detail-card__status {{ $row['paid'] ? 'admin-stat__value--positive' : 'admin-stat__value--negative' }}">
                            {{ $row['paid'] ? 'Paid' : 'Not paid' }}
                        </div>
                        @if ($row['is_owner_cost'])
                            <div class="share-detail-card__note">Owner cost</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="admin-form-grid-2 share-partner-grid">
        @foreach ($partnerConstants as $partner)
            @php
                $partnerName = \App\Models\MoorePark\Transaction::partnerLabel($partner);
                $splitPct = rtrim(rtrim(number_format($figures['split_percentages'][$partner], 2), '0'), '.');
                $reimbursement = (float) $figures['reimbursements'][$partner];
                $splitShare = (float) $figures['split_share'][$partner];
                $totalShare = (float) $figures['total_share'][$partner];
                $distributed = (float) $figures['distributed'][$partner];
                $remaining = (float) $figures['remaining_to_distribute'][$partner];
                $isLandlord = $partner === \App\Models\MoorePark\Transaction::PARTNER_LANDLORD;
                $remainingClear = $remaining < 0.01;
            @endphp
            <div class="admin-card share-partner-card">
                @if ($isLandlord)
                    <div class="admin-card__title">
                        <div class="admin-label-row">
                            Your share
                            @include('admin.partials.info-tip', [
                                'align' => 'end',
                                'label' => 'How your share is calculated',
                                'text' => 'Bills you pay out of pocket are paid back to you first. Any profit left after bills is split 55% to Whitney and 45% to Jonas.',
                            ])
                        </div>
                    </div>
                    <p class="share-partner-card__headline">You get {{ $fmt($totalShare) }} this month</p>
                @else
                    <div class="admin-card__title">{{ $partnerName }}'s share</div>
                    <p class="share-partner-card__headline">{{ $partnerName }} gets {{ $fmt($totalShare) }} this month</p>
                @endif

                @if ($reimbursement >= 0.01)
                    <p class="share-partner-card__line">
                        @if ($isLandlord)
                            Paid back for bills you paid: {{ $fmt($reimbursement) }}
                        @else
                            Paid back for bills {{ $partnerName }} paid: {{ $fmt($reimbursement) }}
                        @endif
                    </p>
                @endif

                <p class="share-partner-card__line">
                    @if ($isLandlord)
                        Your {{ $splitPct }}% of the profit: {{ $fmt($splitShare) }}
                    @else
                        {{ $partnerName }}'s {{ $splitPct }}% of the profit: {{ $fmt($splitShare) }}
                    @endif
                </p>

                <p class="share-partner-card__line">
                    @if ($isLandlord)
                        Already paid to you: {{ $fmt($distributed) }}
                    @else
                        Already paid to {{ $partnerName }}: {{ $fmt($distributed) }}
                    @endif
                </p>

                <p class="share-partner-card__remaining {{ $remainingClear ? 'share-partner-card__remaining--clear admin-stat__value--positive' : 'share-partner-card__remaining--due' }}">
                    @if ($isLandlord)
                        Still to be paid: {{ $fmt($remaining) }}
                    @else
                        Still to be paid to {{ $partnerName }}: {{ $fmt($remaining) }}
                    @endif
                </p>
            </div>
        @endforeach
    </div>

    @if (count($report['distribution_rows']) > 0)
        <div class="admin-card">
            <div class="admin-card__title">Payments sent this month</div>
            <div class="share-card-list">
                @foreach ($report['distribution_rows'] as $row)
                    <div class="share-detail-card">
                        <div class="share-detail-card__title">{{ $row['partner'] }}</div>
                        <div class="share-detail-card__amount">{{ $fmt($row['amount']) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection