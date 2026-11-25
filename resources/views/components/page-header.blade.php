@props(['title', 'subtitle' => null])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-6">
  <div>
    <h4 class="mb-1">{{ $title }}</h4>
    @if ($subtitle)
      <p class="mb-0 text-body-secondary">{{ $subtitle }}</p>
    @endif
  </div>
  @if ($slot->isNotEmpty())
    <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
  @endif
</div>
