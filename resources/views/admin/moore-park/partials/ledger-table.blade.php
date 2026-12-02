{{--
  Month ledger table + type/status filters.
  Expects $month, $transactions, $typeFilter, $statusFilter, $categoryFilter, $canInitializeMonth.
--}}
@php
    $typeLabels = [
        \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME => 'Rent',
        \App\Models\MoorePark\Transaction::TYPE_CREDIT_RECEIVED => 'Credit Received',
        \App\Models\MoorePark\Transaction::TYPE_UTILITY_EXPENSE => 'Utility',
        \App\Models\MoorePark\Transaction::TYPE_SUPPLY_EXPENSE => 'Expense',
        \App\Models\MoorePark\Transaction::TYPE_GUEST_REFUND => 'Guest refund',
        \App\Models\MoorePark\Transaction::TYPE_DISTRIBUTION => 'Distribution',
    ];
@endphp

<div class="admin-card">
    <form method="GET" action="{{ route('admin.moore-park.dashboard') }}" class="cp-filters">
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
                        <option value="{{ $status }}" @selected($statusFilter === $status)>{{ \App\Models\MoorePark\Transaction::statusLabel($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin-form-group" style="margin-bottom: 0;">
                <label for="category" class="sr-only">Category</label>
                <select id="category" name="category" class="admin-select">
                    @include('admin.moore-park.partials.expense-category-options', [
                        'selected' => $categoryFilter ?? '',
                        'blankLabel' => 'All categories',
                    ])
                </select>
            </div>
        </div>
        <div class="cp-filters__actions">
            <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Apply</button>
            <a href="{{ route('admin.moore-park.dashboard', ['month' => $month->format('Y-m-d')]) }}" class="admin-btn admin-btn--ghost admin-btn--sm">Reset</a>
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
                                {{ $transaction->assignment->guest->displayName() }} &middot; {{ $transaction->assignment->room->name }}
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
                            @if ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_DISTRIBUTION && filled($transaction->notes))
                                @php
                                    $drawNotes = $transaction->notes;
                                    $drawNotesShort = \Illuminate\Support\Str::limit($drawNotes, 80);
                                @endphp
                                @if ($drawNotesShort !== $drawNotes)
                                    <details class="mp-ledger-note">
                                        <summary class="mp-ledger-note__summary" title="{{ $drawNotes }}">
                                            <span class="mp-ledger-note__short">{{ $drawNotesShort }}</span>
                                        </summary>
                                        <span class="mp-ledger-note__full">{{ $drawNotes }}</span>
                                    </details>
                                @else
                                    <div class="mp-ledger-note" title="{{ $drawNotes }}">{{ $drawNotes }}</div>
                                @endif
                            @endif
                            @if ($phrase = $transaction->partialPaymentPhrase())
                                <div class="mp-ledger-note">{{ $phrase }}</div>
                            @endif
                            @if ($transaction->category)
                                <div class="admin-form-help">{{ \App\Models\MoorePark\Transaction::categoryLabel($transaction->category) }}</div>
                            @endif
                            @if ($transaction->paid_by)
                                <div class="admin-form-help">Paid by: {{ \App\Models\MoorePark\Transaction::partnerLabel($transaction->paid_by) }}</div>
                            @endif
                            @if ($transaction->is_owner_cost)
                                <span class="admin-badge admin-badge--owner">Owner Cost</span>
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
                        <td class="mp-ledger-status">
                            @if ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_DISTRIBUTION && $transaction->paid_at)
                                <span class="mp-ledger-status__meta">Received {{ $transaction->paid_at->format('M j, Y') }}</span>
                            @elseif ($transaction->isPendingAcceptance())
                                <span class="mp-ledger-status__meta">
                                    eTransfer
                                    @if ($transaction->paid_at)
                                        &middot; Sent {{ $transaction->paid_at->format('M j, Y') }}
                                    @endif
                                    @if ($transaction->etransferEmail)
                                        &middot; <span title="E-transfer: {{ $transaction->etransferEmail->email }}">{{ $transaction->etransferEmail->label ?? $transaction->etransferEmail->email }}</span>
                                    @endif
                                </span>
                            @elseif ($transaction->isPaid() && $transaction->payment_method)
                                <span class="mp-ledger-status__meta">
                                    {{ \App\Models\MoorePark\Transaction::methodLabel($transaction->payment_method) }}
                                    @if ($transaction->paid_at)
                                        &middot; {{ $transaction->paid_at->format('M j, Y') }}
                                    @endif
                                    @if ($transaction->etransferEmail)
                                        &middot; <span title="E-transfer: {{ $transaction->etransferEmail->email }}">{{ $transaction->etransferEmail->label ?? $transaction->etransferEmail->email }}</span>
                                    @endif
                                </span>
                            @endif
                            <span class="{{ $transaction->statusBadgeClass() }}">{{ \App\Models\MoorePark\Transaction::statusLabel($transaction->status) }}</span>
                        </td>
                        <td>
                            @if ($transaction->status === \App\Models\MoorePark\Transaction::STATUS_PENDING)
                                @php
                                    $showRentPendingActions = $transaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME;
                                @endphp
                                @if ($showRentPendingActions)
                                    <div class="admin-table__actions">
                                @endif
                                <details>
                                    <summary class="mp-ledger-mark-paid">Mark Paid</summary>
                                    <form method="POST" action="{{ route('admin.moore-park.transactions.mark-paid', $transaction) }}" class="mp-ledger-pay-form">
                                        @csrf
                                        <div class="admin-form-group">
                                            @if ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME)
                                                <div class="admin-label-row">
                                                    <label for="amount_{{ $transaction->id }}">Amount actually paid (CAD)</label>
                                                    @include('admin.partials.info-tip', [
                                                        'align' => 'end',
                                                        'label' => 'About partial rent payments',
                                                        'text' => 'Due: $'.number_format($expectedAmount, 2).'. Enter less if they paid partially — the remainder stays pending.',
                                                    ])
                                                </div>
                                                @include('admin.partials.currency-input', [
                                                    'name' => 'amount',
                                                    'id' => 'amount_'.$transaction->id,
                                                    'value' => (float) $transaction->amount > 0 ? $transaction->amount : null,
                                                    'required' => true,
                                                    'allowEmpty' => (float) $transaction->amount <= 0,
                                                ])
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
                                        <div class="admin-form-group">
                                            <label class="sr-only" for="payment_method_{{ $transaction->id }}">Method</label>
                                            <select id="payment_method_{{ $transaction->id }}" name="payment_method" class="admin-select">
                                                @include('admin.moore-park.partials.payment-method-options', [
                                                    'selected' => \App\Models\MoorePark\Transaction::METHOD_ETRANSFER,
                                                    'type' => $transaction->type,
                                                ])
                                            </select>
                                        </div>
                                        @if (in_array($transaction->type, \App\Models\MoorePark\Transaction::EXPENSE_TYPES, true))
                                            <div class="admin-form-group">
                                                <div class="admin-label-row">
                                                    <label for="paid_by_{{ $transaction->id }}">Paid by (out of pocket)</label>
                                                    @include('admin.partials.info-tip', [
                                                        'align' => 'end',
                                                        'label' => 'About out-of-pocket payment',
                                                        'text' => 'If a partner fronted the money, select them — they are reimbursed before the profit split.',
                                                    ])
                                                </div>
                                                <select id="paid_by_{{ $transaction->id }}" name="paid_by" class="admin-select">
                                                    <option value="">Paid from house funds</option>
                                                    @foreach (\App\Models\MoorePark\Transaction::PARTNERS as $partner)
                                                        <option value="{{ $partner }}">{{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endif
                                        @if ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME && $transaction->assignment)
                                            <div class="admin-form-group">
                                                <div class="admin-label-row">
                                                    <label class="admin-checkbox">
                                                        <input type="checkbox" name="save_excess_as_credit" value="1">
                                                        Save any excess as tenant credit
                                                    </label>
                                                    @include('admin.partials.info-tip', [
                                                        'align' => 'end',
                                                        'label' => 'About tenant credit',
                                                        'text' => 'If they paid more than due, the excess becomes credit for future rent. This is not applied while an e-transfer is still awaiting acceptance.',
                                                    ])
                                                </div>
                                            </div>
                                        @endif
                                        <div class="admin-form-actions">
                                            @if ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME)
                                                <button type="submit" name="record_as" value="pending_acceptance" class="admin-btn admin-btn--ghost admin-btn--sm" data-pending-acceptance>Pending acceptance</button>
                                                @include('admin.partials.info-tip', [
                                                    'align' => 'end',
                                                    'label' => 'About pending acceptance',
                                                    'text' => 'Use this when the Interac e-transfer was sent but not accepted yet, such as an expiry reminder. The rent stays out of paid totals and the split until you confirm it was received.',
                                                ])
                                            @endif
                                            <button type="submit" name="record_as" value="paid" class="admin-btn admin-btn--primary admin-btn--sm">Confirm</button>
                                            <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm" data-details-close>Cancel</button>
                                        </div>
                                    </form>
                                </details>
                                @if ($showRentPendingActions)
                                        @if ($transaction->canEditRentAmount())
                                            <a href="{{ route('admin.moore-park.transactions.rent.edit', $transaction) }}" class="mp-ledger-mark-paid">Edit</a>
                                        @endif
                                        @if ($transaction->isUnpaidPendingRent())
                                            <a href="{{ route('admin.moore-park.transactions.rent.remove', $transaction) }}" class="mp-ledger-mark-paid mp-ledger-mark-paid--danger">Remove</a>
                                        @endif
                                    </div>
                                @endif
                            @elseif (
                                $transaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME
                                && $transaction->isPendingAcceptance()
                            )
                                <div class="admin-table__actions">
                                    @if ($transaction->canEditRentAmount())
                                        <a href="{{ route('admin.moore-park.transactions.rent.edit', $transaction) }}" class="mp-ledger-mark-paid">Edit</a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.moore-park.transactions.confirm-received', $transaction) }}">
                                        @csrf
                                        <button type="submit" class="mp-ledger-mark-paid">Confirm received</button>
                                    </form>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.moore-park.transactions.revert-paid', $transaction) }}"
                                        data-confirm="Revert this e-transfer back to pending?"
                                    >
                                        @csrf
                                        <button type="submit" class="mp-ledger-mark-paid">Revert</button>
                                    </form>
                                </div>
                            @elseif (
                                $transaction->type === \App\Models\MoorePark\Transaction::TYPE_RENT_INCOME
                                && $transaction->status === \App\Models\MoorePark\Transaction::STATUS_PAID
                            )
                                <div class="admin-table__actions">
                                    @if ($transaction->canEditRentAmount())
                                        <a href="{{ route('admin.moore-park.transactions.rent.edit', $transaction) }}" class="mp-ledger-mark-paid">Edit</a>
                                    @endif
                                    <form
                                        method="POST"
                                        action="{{ route('admin.moore-park.transactions.revert-paid', $transaction) }}"
                                        data-confirm="Revert this rent payment back to pending?"
                                    >
                                        @csrf
                                        <button type="submit" class="mp-ledger-mark-paid">Revert</button>
                                    </form>
                                </div>
                            @elseif (
                                $transaction->type === \App\Models\MoorePark\Transaction::TYPE_UTILITY_EXPENSE
                                && $transaction->status === \App\Models\MoorePark\Transaction::STATUS_PAID
                            )
                                <div class="admin-table__actions">
                                    <a href="{{ route('admin.moore-park.transactions.utilities.edit', $transaction) }}" class="mp-ledger-mark-paid">Edit</a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.moore-park.transactions.utilities.revert', $transaction) }}"
                                        data-confirm="Revert this utility payment back to pending?"
                                        style="display: inline;"
                                    >
                                        @csrf
                                        <button type="submit" class="mp-ledger-mark-paid">Revert</button>
                                    </form>
                                </div>
                            @elseif ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_SUPPLY_EXPENSE)
                                <div class="admin-table__actions">
                                    <a href="{{ route('admin.moore-park.transactions.expenses.edit', $transaction) }}" class="mp-ledger-mark-paid">Edit</a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.moore-park.transactions.destroy', $transaction) }}"
                                        data-confirm="Delete this expense? This cannot be undone."
                                        style="display: inline;"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mp-ledger-mark-paid mp-ledger-mark-paid--danger">Delete</button>
                                    </form>
                                </div>
                            @elseif ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_GUEST_REFUND)
                                <div class="admin-table__actions">
                                    <a href="{{ route('admin.moore-park.transactions.refunds.edit', $transaction) }}" class="mp-ledger-mark-paid">Edit</a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.moore-park.transactions.destroy', $transaction) }}"
                                        data-confirm="Delete this refund? This cannot be undone."
                                        style="display: inline;"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mp-ledger-mark-paid mp-ledger-mark-paid--danger">Delete</button>
                                    </form>
                                </div>
                            @elseif ($transaction->type === \App\Models\MoorePark\Transaction::TYPE_DISTRIBUTION)
                                <div class="admin-table__actions">
                                    <a href="{{ route('admin.moore-park.transactions.distributions.edit', $transaction) }}" class="mp-ledger-mark-paid">Edit</a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.moore-park.transactions.destroy', $transaction) }}"
                                        data-confirm="Delete this distribution? This cannot be undone."
                                        style="display: inline;"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mp-ledger-mark-paid mp-ledger-mark-paid--danger">Delete</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="admin-table__empty">
                            No transactions for {{ $month->format('F Y') }} yet.
                            @if ($canInitializeMonth)
                                Use Initialize {{ $month->format('F') }} above to create rent and utility lines.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $transactions->links('pagination.admin') }}
</div>
