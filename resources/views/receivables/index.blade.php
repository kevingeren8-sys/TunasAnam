@extends('layouts.app')

@section('title', 'Piutang')

@section('content')
  <x-page-header title="Piutang" subtitle="Customer yang masih punya tagihan, paling lama menunggu di atas" />

  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="text-body-secondary">{{ $customers->count() }} customer</span>
      <span>Total piutang <x-rupiah :amount="$total" class="fw-medium text-heading" /></span>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Customer</th>
            <th class="text-end">Faktur belum lunas</th>
            <th>Faktur tertua</th>
            <th class="text-end">Sisa tagihan</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($customers as $row)
            <tr>
              <td><a href="{{ route('receivables.show', $row->customer) }}" class="fw-medium">{{ $row->customer->name }}</a></td>
              <td class="text-end">{{ $row->invoices }}</td>
              <td class="text-nowrap">
                {{ $row->oldest_at->format('d/m/Y') }}
                <span @class(['badge ms-1', 'bg-label-danger' => $row->age_days > 60, 'bg-label-warning' => $row->age_days > 30 && $row->age_days <= 60, 'bg-label-secondary' => $row->age_days <= 30])>{{ $row->age_days }} hari</span>
              </td>
              <td class="text-end fw-medium"><x-rupiah :amount="$row->balance" /></td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center text-body-secondary py-6">Tidak ada piutang. Semua penjualan sudah lunas.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
