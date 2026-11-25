@extends('layouts.app')

@section('title', 'Faktur '.$purchase->invoice_number)

@section('content')
  <x-page-header :title="'Faktur '.$purchase->invoice_number" :subtitle="$purchase->supplier->name">
    <a href="{{ route('purchases.create') }}" class="btn btn-label-primary">
      <i class="icon-base ti tabler-plus me-1"></i> Input barang masuk lagi
    </a>
  </x-page-header>

  <div class="row g-6">
    <div class="col-lg-8">
      <div class="card">
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>Barang</th>
                <th class="text-end">Qty</th>
                <th class="text-end">HET − diskon</th>
                <th class="text-end">Harga faktur</th>
                <th class="text-end">Modal/unit (DPP)</th>
                <th class="text-end">DPP</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($purchase->items as $item)
                <tr>
                  <td>
                    <div class="fw-medium text-heading">{{ $item->product->name }}</div>
                    <small class="text-body-secondary">{{ $item->product->sku }}</small>
                  </td>
                  <td class="text-end">{{ $item->quantity }}</td>
                  <td class="text-end text-nowrap">
                    @if ($item->het !== null && $item->supplier_discount_bp !== null)
                      <x-rupiah :amount="$item->het" /> − {{ \App\Support\Percent::format($item->supplier_discount_bp) }}
                    @else
                      <span class="text-body-secondary">-</span>
                    @endif
                  </td>
                  <td class="text-end"><x-rupiah :amount="$item->unit_price" /></td>
                  <td class="text-end"><x-rupiah :amount="$item->unit_cost" /></td>
                  <td class="text-end"><x-rupiah :amount="$item->subtotal" /></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-6 fw-normal text-body-secondary">Tanggal faktur</dt>
            <dd class="col-6 text-end">{{ $purchase->invoice_date->format('d/m/Y') }}</dd>
            <dt class="col-6 fw-normal text-body-secondary">No. faktur pajak</dt>
            <dd class="col-6 text-end">{{ $purchase->tax_invoice_number ?? '-' }}</dd>
            <dt class="col-6 fw-normal text-body-secondary">Mode PPN</dt>
            <dd class="col-6 text-end">{{ $purchase->tax_mode->label() }}</dd>
            <dt class="col-6 fw-normal text-body-secondary">Diinput oleh</dt>
            <dd class="col-6 text-end">{{ $purchase->user->username }}</dd>
          </dl>
          <hr />
          <dl class="row mb-0">
            <dt class="col-6 fw-normal">DPP</dt>
            <dd class="col-6 text-end"><x-rupiah :amount="$purchase->subtotal" /></dd>
            <dt class="col-6 fw-normal">PPN masukan</dt>
            <dd class="col-6 text-end"><x-rupiah :amount="$purchase->tax_amount" /></dd>
            <dt class="col-6">Total faktur</dt>
            <dd class="col-6 text-end fw-medium"><x-rupiah :amount="$purchase->total" /></dd>
          </dl>
          @if ($purchase->notes)
            <hr />
            <p class="mb-0 text-body-secondary">{{ $purchase->notes }}</p>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
