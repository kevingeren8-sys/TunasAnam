@extends('layouts.app')

@section('title', 'Penjualan')

@section('content')
  <x-page-header :title="auth()->user()->isAdmin() ? 'Penjualan' : 'Penjualan Saya'">
    <a href="{{ route('receivables.index') }}" class="btn btn-label-primary">
      <i class="icon-base ti tabler-file-dollar me-1"></i> Piutang
    </a>
  </x-page-header>

  <div class="card">
    @if ($filteredCustomer)
      <div class="card-header pb-0">
        <span class="badge bg-label-primary">
          Pembeli: {{ $filteredCustomer->name }}
          <a href="{{ route('sales.index', request()->except('customer_id')) }}" class="ms-1" aria-label="Hapus filter pembeli">×</a>
        </span>
      </div>
    @endif
    <div class="card-header">
      <form method="GET" class="row g-2">
        <div class="col-12 col-xl-4">
          <input type="search" name="q" value="{{ request('q') }}" class="form-control"
            placeholder="No. struk atau nama pembeli…" aria-label="Cari penjualan" />
          @if ($filteredCustomer)
            <input type="hidden" name="customer_id" value="{{ $filteredCustomer->id }}" />
          @endif
        </div>
        <div class="col-sm-6 col-md-4 col-xl-2">
          <input type="date" name="date" value="{{ request('date') }}" class="form-control" aria-label="Tanggal" />
        </div>
        <div class="col-sm-6 col-md-4 col-xl-2">
          <select name="status" class="form-select" aria-label="Status">
            <option value="">Semua status</option>
            @foreach ($statuses as $status)
              <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12 col-md-4 col-xl-4 d-flex flex-wrap gap-2 align-items-center">
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="unpaid" value="1" id="unpaid" @checked(request()->boolean('unpaid')) />
            <label class="form-check-label" for="unpaid">Belum lunas</label>
          </div>
          <button type="submit" class="btn btn-label-primary">Filter</button>
          <a href="{{ route('sales.index') }}" class="btn btn-label-secondary">Reset</a>
        </div>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table tf-stack-md">
        <thead>
          <tr>
            <th>No. struk</th>
            <th>Waktu</th>
            <th>Pembeli</th>
            @if (auth()->user()->isAdmin())
              <th>Kasir</th>
            @endif
            <th class="text-end">Item</th>
            <th class="text-end">Total</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($sales as $sale)
            <tr>
              <td class="tf-stack-full tf-stack-early" data-label="No. struk">
                <a href="{{ route('sales.show', $sale) }}" class="fw-medium text-nowrap">{{ $sale->invoice_number }}</a>
              </td>
              <td class="text-nowrap" data-label="Waktu">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
              <td data-label="Pembeli">{{ $sale->customer?->name ?? 'Umum' }}</td>
              @if (auth()->user()->isAdmin())
                <td data-label="Kasir">{{ $sale->user->username }}</td>
              @endif
              <td class="text-end" data-label="Item">{{ $sale->items_count }}</td>
              <td class="text-end tf-stack-early fw-medium text-heading" data-label="Total"><x-rupiah :amount="$sale->total" /></td>
              <td class="text-md-nowrap tf-stack-early" data-label="Status">
                <span class="badge bg-label-{{ $sale->status->badgeColor() }}">{{ $sale->status->label() }}</span>
                @if ($sale->isOutstanding())
                  <span class="badge bg-label-warning">Sisa <x-rupiah :amount="$sale->balance" /></span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-body-secondary py-6 tf-stack-full">Belum ada penjualan.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($sales->hasPages())
      <div class="card-footer">{{ $sales->links() }}</div>
    @endif
  </div>
@endsection
