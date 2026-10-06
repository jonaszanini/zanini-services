{{--
  Reusable CAD currency field (calculator-style digit entry).

  Required:
    - name

  Optional:
    - id (defaults to name)
    - value (decimal or empty)
    - required (bool)
    - placeholder (default 0.00)
    - allowEmpty (bool) — optional fields may submit blank when untouched
    - dataAttribute (string) — data attribute name (e.g. 'monthly-rent' becomes data-monthly-rent)
--}}
@php
    $id = $id ?? $name;
    $value = old($name, $value ?? null);
    $required = (bool) ($required ?? false);
    $allowEmpty = (bool) ($allowEmpty ?? false);
    $placeholder = $placeholder ?? '0.00';
    $dataAttribute = $dataAttribute ?? null;
    $displayValue = ($value === null || $value === '')
        ? ''
        : number_format((float) $value, 2, '.', '');
@endphp
<div class="admin-currency-input">
    <span class="admin-currency-input__prefix" aria-hidden="true">$</span>
    <input
        type="text"
        inputmode="numeric"
        autocomplete="off"
        id="{{ $id }}"
        name="{{ $name }}"
        class="admin-input admin-currency-input__field @error($name) admin-input--error @enderror"
        value="{{ $displayValue }}"
        placeholder="{{ $placeholder }}"
        data-currency-mask
        @if ($allowEmpty) data-currency-allow-empty="1" @endif
        @if ($required) required @endif
        @if ($dataAttribute) data-{{ e($dataAttribute) }} @endif
    >
</div>
