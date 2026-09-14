@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Room rentals, payments, and partner profit splits.')

@php
    $fmt = fn ($n) => '$'.number_format((float) $n, 2);
    $prevMonth = $month->copy()->subMonth()->format('Y-m-d');
    $nextMonth = $month->copy()->addMonth()->format('Y-m-d');
@endphp

@section('content')
    @include('admin.moore-park.partials.subnav')

    <div class="admin-month-nav">
        <a href="{{ route('admin.moore-park.dashboard', ['month' => $prevMonth]) }}" class="admin-btn admin-btn--ghost admin-btn--sm">&larr; Prev</a>
        <div class="admin-month-nav__label">{{ $month->format('F Y') }}</div>
        <a href="{{ route('admin.moore-park.dashboard', ['month' => $nextMonth]) }}" class="admin-btn admin-btn--ghost admin-btn--sm">Next &rarr;</a>
        <div class="admin-month-nav__init">
            @include('admin.moore-park.partials.initialize-month-button', ['month' => $month, 'redirect' => 'dashboard'])
        </div>
    </div>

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
                        <td style="color: var(--admin-muted); padding: 4px 0;">Percentage split of remaining pool</td>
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

    <div class="admin-card admin-card--narrow">
        <div class="admin-card__title">Log a Partner Distribution</div>
        <p class="admin-form-help">
            Enter the amount <strong>{{ \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_MANAGER) }}</strong> actually received from {{ \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_LANDLORD) }}.
            {{ \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_LANDLORD) }}'s matching share is calculated automatically from the split percentage.
        </p>

        <form method="POST" action="{{ route('admin.moore-park.dashboard.distributions.store') }}">
            @csrf
            <input type="hidden" name="month" value="{{ $month->format('Y-m-d') }}">

            <div class="admin-form-group">
                <label for="amount">{{ \App\Models\MoorePark\Transaction::partnerLabel(\App\Models\MoorePark\Transaction::PARTNER_MANAGER) }} received amount (CAD)</label>
                @include('admin.partials.currency-input', [
                    'name' => 'amount',
                    'id' => 'amount',
                    'value' => old('amount'),
                    'required' => true,
                    'placeholder' => '0.00',
                ])
                @error('amount')
                    <div class="admin-form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="admin-form-group">
                <label for="notes">Notes (optional)</label>
                <input id="notes" name="notes" type="text" class="admin-input" value="{{ old('notes') }}" maxlength="1000">
            </div>

            <button type="submit" class="admin-btn admin-btn--primary admin-btn--block">
                Log Distribution
            </button>
        </form>
    </div>
@endsection
