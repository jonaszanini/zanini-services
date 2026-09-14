@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Log a single expense')

@section('content')
    <div class="admin-card admin-card--narrow">
        <form method="POST" action="{{ route('admin.moore-park.transactions.expenses.store') }}">
            @csrf

            <div class="admin-form-group">
                <label for="description">Description</label>
                <input id="description" name="description" type="text" class="admin-input @error('description') admin-input--error @enderror" value="{{ old('description') }}" maxlength="255" placeholder="e.g. Cleaning supplies" required>
                @error('description')
                    <div class="admin-form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="admin-form-grid-2">
                <div class="admin-form-group">
                    <label for="amount">Amount (CAD)</label>
                    @include('admin.partials.currency-input', [
                        'name' => 'amount',
                        'id' => 'amount',
                        'value' => old('amount'),
                        'required' => true,
                    ])
                    @error('amount')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="admin-form-group">
                    <label for="month">Month</label>
                    <input id="month" name="month" type="date" class="admin-input @error('month') admin-input--error @enderror" value="{{ old('month', $month) }}" required>
                    @error('month')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="admin-form-grid-2">
                <div class="admin-form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="admin-select">
                        <option value="{{ \App\Models\MoorePark\Transaction::STATUS_PAID }}" @selected(old('status', 'paid') === 'paid')>Already paid</option>
                        <option value="{{ \App\Models\MoorePark\Transaction::STATUS_PENDING }}" @selected(old('status') === 'pending')>Pending</option>
                    </select>
                </div>

                <div class="admin-form-group">
                    <label for="paid_by">Paid by (out of pocket)</label>
                    <select id="paid_by" name="paid_by" class="admin-select">
                        <option value="">Paid from house funds</option>
                        @foreach (\App\Models\MoorePark\Transaction::PARTNERS as $partner)
                            <option value="{{ $partner }}" @selected(old('paid_by') === $partner)>{{ \App\Models\MoorePark\Transaction::partnerLabel($partner) }}</option>
                        @endforeach
                    </select>
                    <div class="admin-form-help">If a partner fronted the cash, select them - they're reimbursed before the profit split.</div>
                </div>
            </div>

            <div class="admin-form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" class="admin-textarea" maxlength="1000">{{ old('notes') }}</textarea>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Log Expense</button>
                <a href="{{ route('admin.moore-park.transactions.index', ['month' => $month]) }}" class="admin-btn admin-btn--ghost">Cancel</a>
            </div>
        </form>
    </div>
@endsection
