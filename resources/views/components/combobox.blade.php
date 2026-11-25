@props([
    'name',
    'url',
    'value' => null,
    'text' => '',
    'label' => null,
    'placeholder' => 'Ketik untuk mencari…',
    'autosubmit' => false,
])

{{--
  Type-to-search select. Sends {name} = the chosen id. Results come from $url?q=... as
  {"results": [{"id", "label", "detail"?, ...}]}; the chosen item is also dispatched as a
  "combobox:select" event (detail = the result object) for pages that need extra fields.
--}}
@php
  $errorKey = str_replace(['[', ']'], ['.', ''], $name);
  $inputId = $label ? $attributes->get('id', str_replace(['[', ']'], ['-', ''], $name)) : null;
@endphp

<div {{ $attributes->except('id')->class(['mb-4' => $label]) }}>
  @if ($label)
    <label class="form-label" for="{{ $inputId }}">{{ $label }}</label>
  @endif
  <div class="position-relative" data-combobox data-url="{{ $url }}" @if ($autosubmit) data-autosubmit @endif>
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-combobox-value />
    <input type="text" @if ($inputId) id="{{ $inputId }}" @endif value="{{ $text }}" placeholder="{{ $placeholder }}" autocomplete="off"
      role="combobox" aria-autocomplete="list" aria-expanded="false" data-combobox-input
      class="form-control @error($errorKey) is-invalid @enderror" />
    <ul class="dropdown-menu overflow-auto" style="max-height: 18rem" role="listbox" data-combobox-list></ul>
  </div>
  @error($errorKey)
    <div class="invalid-feedback d-block">{{ $message }}</div>
  @enderror
</div>
