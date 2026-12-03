@extends('share.layouts.app')

@section('title', 'Moore Park, '.$month->format('F Y'))

@php
    $figures = $report['figures'];
    $fmt = fn ($n) => '$'.number_format((float) $n, 2);
    $partnerConstants = [
        \App\Models\MoorePark\Transaction::PARTNER_LANDLORD,
        \App\Models\MoorePark\Transaction::PARTNER_MANAGER,
    ];
@endphp

@section('content')
    <p class="admin-form-help share-page__intro">
        Visão somente leitura dos números do mês selecionado, atualizados em tempo real.
    </p>

    <div class="admin-card share-no-print" style="margin-bottom: 16px;">
        <form method="GET" action="{{ route('share.moore-park.show', $shareToken) }}" class="cp-filters">
            <div class="cp-filters__fields">
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="share-month">Mês</label>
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
                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Aplicar</button>
            </div>
        </form>
        <div class="admin-month-nav" style="margin-top: 12px;">
            <a href="{{ route('share.moore-park.show', ['token' => $shareToken, 'month' => $prevMonth]) }}" class="admin-btn admin-btn--ghost admin-btn--sm admin-month-nav__btn">&larr; Mês anterior</a>
            <div class="admin-month-nav__label">{{ $month->format('F Y') }}</div>
            <a href="{{ route('share.moore-park.show', ['token' => $shareToken, 'month' => $nextMonth]) }}" class="admin-btn admin-btn--ghost admin-btn--sm admin-month-nav__btn">Próximo mês &rarr;</a>
        </div>
        <div class="admin-form-actions" style="margin-top: 12px;">
            <button type="button" class="admin-btn admin-btn--ghost" data-share-print>Imprimir / Salvar PDF</button>
        </div>
    </div>

    @if (count($report['tenant_rows']) > 0)
        <div class="admin-card">
            <div class="admin-card__title">
                <div class="admin-label-row">
                    Aluguel por inquilino
                    @include('admin.partials.info-tip', [
                        'align' => 'end',
                        'label' => 'Sobre aluguel por inquilino',
                        'text' => 'Mostramos apenas o quarto ou o primeiro nome, sem dados de contato.',
                    ])
                </div>
            </div>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Inquilino</th>
                            <th>Faturado</th>
                            <th>Recebido</th>
                            <th>Em aberto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['tenant_rows'] as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td>{{ $fmt($row['billed']) }}</td>
                                <td>{{ $fmt($row['received']) }}</td>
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
            <div class="admin-stat__label">Renda real</div>
            <div class="admin-stat__value admin-stat__value--positive">{{ $fmt($figures['real_income']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Despesas reais</div>
            <div class="admin-stat__value admin-stat__value--negative">{{ $fmt($figures['real_expenses']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Despesas estimadas</div>
            <div class="admin-stat__value">{{ $fmt($figures['estimated_expenses']) }}</div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat__label">Renda estimada</div>
            <div class="admin-stat__value">{{ $fmt($figures['estimated_income']) }}</div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card__title">Saldo líquido</div>
        <p style="margin-bottom: 4px;">
            <span class="admin-stat__value {{ $figures['net_balance'] >= 0 ? 'admin-stat__value--positive' : 'admin-stat__value--negative' }}" style="font-size: 28px;">
                {{ $fmt($figures['net_balance']) }}
            </span>
        </p>
        <div class="admin-form-help">Renda real menos despesas reais do mês.</div>
    </div>

    @if (count($report['expense_rows']) > 0)
        <div class="admin-card">
            <div class="admin-card__title">Despesas do mês</div>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Descrição</th>
                            <th>Valor</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['expense_rows'] as $row)
                            <tr>
                                <td>
                                    {{ $row['label'] }}
                                    @if ($row['is_owner_cost'])
                                        <span class="admin-badge admin-badge--archived">Custo do proprietário</span>
                                    @endif
                                </td>
                                <td>{{ $fmt($row['amount']) }}</td>
                                <td>{{ $row['paid'] ? 'Pago' : 'Pendente' }}</td>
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
                <div class="admin-card__title">Parte de {{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }}</div>
                <div class="admin-form-help">Percentual: {{ rtrim(rtrim(number_format($figures['split_percentages'][$partner], 2), '0'), '.') }}%</div>

                <table class="share-partner-table">
                    <tr>
                        <td>Reembolso (pago do próprio bolso)</td>
                        <td>{{ $fmt($figures['reimbursements'][$partner]) }}</td>
                    </tr>
                    <tr>
                        <td>Divisão do saldo líquido</td>
                        <td>{{ $fmt($figures['split_share'][$partner]) }}</td>
                    </tr>
                    <tr class="share-partner-table__total">
                        <td>Total do mês</td>
                        <td>{{ $fmt($figures['total_share'][$partner]) }}</td>
                    </tr>
                    <tr>
                        <td>Já distribuído</td>
                        <td>{{ $fmt($figures['distributed'][$partner]) }}</td>
                    </tr>
                    <tr>
                        <td>Falta distribuir</td>
                        <td>{{ $fmt($figures['remaining_to_distribute'][$partner]) }}</td>
                    </tr>
                </table>
            </div>
        @endforeach
    </div>

    @if (count($report['distribution_rows']) > 0)
        <div class="admin-card">
            <div class="admin-card__title">Retiradas dos parceiros</div>
            <div class="admin-table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Parceiro</th>
                            <th>Valor</th>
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