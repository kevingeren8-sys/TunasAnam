@if ($purchase->due_date)
  <span class="text-nowrap">{{ $purchase->due_date->format('d/m/Y') }}</span>
  @if ($purchase->isOverdue())
    <span class="badge bg-label-danger ms-1">Lewat {{ (int) $purchase->due_date->diffInDays(today()) }} hari</span>
  @elseif ($purchase->isOutstanding() && today()->diffInDays($purchase->due_date) <= 7)
    <span class="badge bg-label-warning ms-1">Segera</span>
  @endif
@else
  <span class="text-body-secondary">-</span>
@endif
