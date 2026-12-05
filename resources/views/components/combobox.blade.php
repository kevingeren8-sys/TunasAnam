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
  // Built from the name, so barang masuk rows cloned from the template ("__INDEX__") still get unique ids.
  $listId = str_replace(['[', ']'], ['-', ''], $name).'-list';
@endphp

<div {{ $attributes->except('id')->class(['mb-4' => $label]) }}>
  @if ($label)
    <label class="form-label" for="{{ $inputId }}">{{ $label }}</label>
  @endif
  <div class="position-relative" data-combobox data-url="{{ $url }}" @if ($autosubmit) data-autosubmit @endif>
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-combobox-value />
    <input type="text" @if ($inputId) id="{{ $inputId }}" @endif value="{{ $text }}" placeholder="{{ $placeholder }}" autocomplete="off"
      role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $listId }}" data-combobox-input
      @unless ($label) aria-label="{{ $placeholder }}" @endunless
      class="form-control @error($errorKey) is-invalid @enderror" />
    <ul class="dropdown-menu overflow-auto" style="max-height: 18rem" role="listbox" id="{{ $listId }}" data-combobox-list></ul>
    <span class="visually-hidden" role="status" data-combobox-status></span>
  </div>
  @error($errorKey)
    <div class="invalid-feedback d-block">{{ $message }}</div>
  @enderror
</div>
