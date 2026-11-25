@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null])

<div class="mb-4">
  <label class="form-label" for="{{ $name }}">{{ $label }}</label>
  <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
    {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }} />
  @error($name)
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
  @if ($help)
    <div class="form-text">{{ $help }}</div>
  @endif
</div>
