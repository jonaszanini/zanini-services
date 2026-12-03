@if ($missingUtilities->isNotEmpty())
    <div class="admin-card">
        <div class="admin-card__title">
            <div class="admin-label-row">
                Missing recurring bills
                @include('admin.partials.info-tip', [
                    'align' => 'end',
                    'label' => 'About adding a missing bill line',
                    'text' => 'Pick one recurring bill that is not on this month yet. The line is created pending, with the same default amount as Initialize. Other lines are not changed.',
                ])
            </div>
        </div>
        <form method="POST" action="{{ route('admin.moore-park.transactions.missing-utility-lines.store') }}" class="cp-filters">
            @csrf
            <input type="hidden" name="month" value="{{ $month->format('Y-m-d') }}">
            <div class="cp-filters__fields">
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="missing_utility_id">Recurring bill</label>
                    <select id="missing_utility_id" name="utility_id" class="admin-select" required>
                        <option value="" disabled selected>Select a bill</option>
                        @foreach ($missingUtilities as $utility)
                            <option value="{{ $utility->id }}" @selected(old('utility_id') == $utility->id)>
                                {{ $utility->name }}
                                @if (! $utility->isVariableAmount())
                                    (${{ number_format($utility->monthlyChargeAmount(), 2) }})
                                @else
                                    (enter amount)
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('utility_id')
                        <div class="admin-form-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="cp-filters__actions">
                <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Add bill line</button>
            </div>
        </form>
    </div>
@endif