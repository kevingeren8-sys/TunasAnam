@extends('layouts.app')

@section('title', 'Utang supplier')

@section('content')
  <x-page-header title="Utang supplier" subtitle="Faktur Barang Masuk yang belum lunas, jatuh tempo terdekat di atas" />

  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="text-body-secondary">{{ $suppliers->count() }} supplier</span>
      <span>Total utang <x-rupiah :amount="$total" class="fw-medium text-heading" /></span>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Supplier</th>
            <th class="text-end">Faktur belum lunas</th>
            <th>Jatuh tempo terdekat</th>
            <th class="text-end">Sisa utang</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($suppliers as $row)
            <tr>
              <td><a href="{{ route('payables.show', $row->supplier) }}" class="fw-medium">{{ $row->supplier->name }}</a></td>
              <td class="text-end">{{ $row->invoices }}</td>
              <td class="text-nowrap">
                @if ($row->next_due)
                  {{ $row->next_due->format('d/m/Y') }}
                @else
                  <span class="text-body-secondary">-</span>
                @endif
                @if ($row->overdue > 0)
                  <span class="badge bg-label-danger ms-1">{{ $row->overdue }} lewat jatuh tempo</span>
                @endif
              </td>
              <td class="text-end fw-medium"><x-rupiah :amount="$row->balance" /></td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center text-body-secondary py-6">Tidak ada utang ke supplier. Semua faktur sudah lunas.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
