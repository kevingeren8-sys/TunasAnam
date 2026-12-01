@extends('layouts.app')

@section('title', 'Barang Masuk')

@section('content')
  <x-page-header title="Barang Masuk" subtitle="Faktur pembelian dari supplier">
    <a href="{{ route('purchases.create') }}" class="btn btn-primary">
      <i class="icon-base ti tabler-plus me-1"></i> Input barang masuk
    </a>
  </x-page-header>

  <div class="card">
    <div class="card-header">
      <form method="GET" class="d-flex gap-2">
        <select name="supplier_id" class="form-select" aria-label="Supplier">
          <option value="">Semua supplier</option>
          @foreach ($suppliers as $supplier)
            <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-label-primary">Filter</button>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>No. faktur</th>
            <th>Supplier</th>
            <th class="text-end">Item</th>
            <th class="text-end">DPP</th>
            <th class="text-end">PPN</th>
            <th class="text-end">Total</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($purchases as $purchase)
            <tr>
              <td class="text-nowrap">{{ $purchase->invoice_date->format('d/m/Y') }}</td>
              <td><a href="{{ route('purchases.show', $purchase) }}" class="fw-medium">{{ $purchase->invoice_number }}</a>
                @if ($purchase->isCancelled())
                  <span class="badge bg-label-danger ms-1">Dibatalkan</span>
                @elseif ($purchase->isOverdue())
                  <span class="badge bg-label-danger ms-1">Lewat jatuh tempo</span>
                @elseif ($purchase->isOutstanding())
                  <span class="badge bg-label-warning ms-1">Tempo</span>
                @endif
              </td>
              <td>{{ $purchase->supplier->name }}</td>
              <td class="text-end">{{ $purchase->items_count }}</td>
              <td class="text-end"><x-rupiah :amount="$purchase->subtotal" /></td>
              <td class="text-end"><x-rupiah :amount="$purchase->tax_amount" /></td>
              <td class="text-end fw-medium"><x-rupiah :amount="$purchase->total" /></td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-body-secondary py-6">Belum ada barang masuk.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($purchases->hasPages())
      <div class="card-footer">{{ $purchases->links() }}</div>
    @endif
  </div>
@endsection
