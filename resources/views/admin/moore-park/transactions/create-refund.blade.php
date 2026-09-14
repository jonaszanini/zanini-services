@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Log a guest refund')

@section('content')
    <div class="admin-card admin-card--narrow">
        <form method="POST" action="{{ route('admin.moore-park.transactions.refunds.store') }}">
            @csrf

            <div class="admin-form-group">
                <label for="guest_id">Guest</label>
                <select id="guest_id" name="guest_id" class="admin-select @error('guest_id') admin-input--error @enderror">
                    <option value="">Select a guest&hellip;</option>
                    @foreach ($guests as $guest)
                        <option value="{{ $guest->id }}" @selected(old('guest_id') == $guest->id)>{{ $guest->name }}</option>
                    @endforeach
                </select>
                @error('guest_id')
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

            <div class="admin-form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" class="admin-textarea" maxlength="1000">{{ old('notes') }}</textarea>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Log Refund</button>
                <a href="{{ route('admin.moore-park.transactions.index', ['month' => $month]) }}" class="admin-btn admin-btn--ghost">Cancel</a>
            </div>
        </form>
    </div>
@endsection
