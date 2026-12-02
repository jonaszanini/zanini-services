{{--
  Add a one-off rent line for an assignment and month.
  Expects $month and $assignments.
--}}
<form method="POST" action="{{ route('admin.moore-park.transactions.rent.store') }}">
    @csrf
    <input type="hidden" name="_modal" value="add-rent">

    <div class="admin-form-group">
        <div class="admin-label-row">
            <label for="add_rent_assignment_id">Assignment</label>
            @include('admin.partials.info-tip', [
                'align' => 'end',
                'label' => 'About adding a rent line',
                'text' => 'Use this for a past month that never received a rent line, so a leftover payment can be applied.',
            ])
        </div>
        <select id="add_rent_assignment_id" name="assignment_id" class="admin-select @error('assignment_id') admin-input--error @enderror" required>
            <option value="">Select an assignment</option>
            @foreach ($assignments as $assignment)
                <option value="{{ $assignment->id }}" @selected((string) old('assignment_id') === (string) $assignment->id)>
                    {{ $assignment->guest->displayName() }} · {{ $assignment->room->name }}
                </option>
            @endforeach
        </select>
        @error('assignment_id')
            <div class="admin-form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="admin-form-grid-2">
        <div class="admin-form-group">
            <label for="add_rent_month">Month</label>
            <input id="add_rent_month" name="month" type="date" class="admin-input @error('month') admin-input--error @enderror" value="{{ old('month', $month->format('Y-m-d')) }}" required>
            @error('month')
                <div class="admin-form-error">{{ $message }}</div>
            @enderror
        </div>
        <div class="admin-form-group">
            <label for="add_rent_amount">Amount (CAD)</label>
            @include('admin.partials.currency-input', [
                'name' => 'amount',
                'id' => 'add_rent_amount',
                'value' => old('amount'),
                'required' => true,
                'allowEmpty' => true,
            ])
            @error('amount')
                <div class="admin-form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="admin-form-group">
        <label for="add_rent_reason">Note (optional)</label>
        <input id="add_rent_reason" name="reason" type="text" class="admin-input" value="{{ old('reason') }}" maxlength="1000">
    </div>

    <div class="admin-form-group">
        <div class="admin-label-row">
            <label class="admin-checkbox">
                <input type="checkbox" name="confirm_duplicate" value="1" @checked(old('confirm_duplicate'))>
                Add anyway if this assignment already has a line for that month
            </label>
            @include('admin.partials.info-tip', [
                'align' => 'end',
                'label' => 'About duplicate rent lines',
                'text' => 'Leave this unchecked to block a second line for the same assignment and month. Check it only when you mean to add another.',
            ])
        </div>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-btn admin-btn--primary">Add rent line</button>
        <button type="button" class="admin-btn admin-btn--ghost" data-modal-close>Cancel</button>
    </div>
</form>
