{{--
  Expense category <option>s.
  Expects optional $selected and $blankLabel.
--}}
@php
    $selectedCategory = $selected ?? '';
@endphp
<option value="" @selected($selectedCategory === '' || $selectedCategory === null)>{{ $blankLabel ?? 'No category' }}</option>
@foreach (\App\Models\MoorePark\Transaction::EXPENSE_CATEGORIES as $category)
    <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ \App\Models\MoorePark\Transaction::categoryLabel($category) }}</option>
@endforeach
