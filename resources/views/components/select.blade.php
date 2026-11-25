@props(['name', 'label', 'options', 'value' => null, 'placeholder' => null])

{{-- $options: [value => label] --}}
<div class="mb-4">
  <label class="form-label" for="{{ $name }}">{{ $label }}</label>
  <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
    @if ($placeholder)
      <option value="">{{ $placeholder }}</option>
    @endif
    @foreach ($options as $optionValue => $optionLabel)
      <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
    @endforeach
  </select>
  @error($name)
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
</div>
