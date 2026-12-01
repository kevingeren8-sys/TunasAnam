@props([
    'name',
    'options',
    'value' => null,
    'label' => null,
    'automatic' => false,
    'emptyLabel' => 'Otomatis',
    'small' => false,
    'autosubmit' => false,
])

{{--
  Discount dropdown (values in basis points) with "Isi sendiri…" for any other percentage.
  Sends {name} = basis points | "" (automatic) | "custom", plus {name}_custom = typed percentage.
--}}
@php
  use App\Support\Percent;

  $current = old($name, $value);
  $isCustom = $current === 'custom' || ($current !== null && $current !== '' && ! in_array((int) $current, $options, true));
  $customText = old($name.'_custom', $isCustom && is_numeric($current) ? Percent::number((int) $current) : '');
  $size = $small ? 'form-select-sm' : '';
@endphp

<div {{ $attributes->class(['mb-4' => $label]) }} data-discount-select @if ($autosubmit) data-autosubmit @endif>
  @if ($label)
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
  @endif
  <div class="d-flex gap-2">
    <select id="{{ $name }}" name="{{ $name }}" class="form-select {{ $size }} @error($name) is-invalid @enderror"
      aria-label="{{ $label ?? 'Diskon' }}" style="min-width: 8.5rem">
      @if ($automatic)
        <option value="" @selected($current === null || $current === '')>{{ $emptyLabel }}</option>
      @endif
      @foreach ($options as $option)
        <option value="{{ $option }}" @selected(! $isCustom && $current !== null && $current !== '' && (int) $current === $option)>
          Diskon {{ Percent::format($option) }}
        </option>
      @endforeach
      <option value="custom" @selected($isCustom)>Isi sendiri…</option>
    </select>
    <div class="input-group {{ $small ? 'input-group-sm' : '' }} {{ $isCustom ? '' : 'd-none' }}" style="max-width: 7rem" data-discount-custom>
      <input type="text" inputmode="decimal" name="{{ $name }}_custom" value="{{ $customText }}" class="form-control"
        placeholder="37,5" aria-label="Diskon isi sendiri (%)" />
      <span class="input-group-text">%</span>
    </div>
  </div>
  @error($name)
    <div class="invalid-feedback d-block">{{ $message }}</div>
  @enderror
</div>
