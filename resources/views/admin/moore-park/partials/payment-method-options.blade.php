{{--
  Payment method <option>s.
  Expects optional $selected, $type, and $includeBlank.
  Blank is for older expenses that were saved without a method.
--}}
@php
    $selectedMethod = $selected ?? '';
    $includeBlank = $includeBlank ?? false;
    $methods = \App\Models\MoorePark\Transaction::selectablePaymentMethods($type ?? \App\Models\MoorePark\Transaction::TYPE_SUPPLY_EXPENSE);
@endphp
@if ($includeBlank)
    <option value="" @selected($selectedMethod === '' || $selectedMethod === null)>Not recorded</option>
@endif
@foreach ($methods as $method)
    <option value="{{ $method }}" @selected($selectedMethod === $method)>{{ \App\Models\MoorePark\Transaction::methodLabel($method) }}</option>
@endforeach
