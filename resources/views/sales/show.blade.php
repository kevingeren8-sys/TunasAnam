@extends('layouts.app')

@section('title', $sale->invoice_number)

@section('content')
  <x-page-header :title="'Struk '.$sale->invoice_number">
    <a href="{{ route('pos.index') }}" class="btn btn-primary">
      <i class="icon-base ti tabler-shopping-cart me-1"></i> Transaksi baru
    </a>
  </x-page-header>

  <div class="row g-6">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-body">
          <div class="text-center mb-6">
            <h5 class="mb-1">{{ config('app.name') }}</h5>
            <div class="text-body-secondary">{{ $sale->invoice_number }}</div>
            <div class="text-body-secondary">{{ $sale->created_at->format('d/m/Y H:i') }} · Kasir: {{ $sale->user->username }}</div>
            <div class="text-body-secondary">Pembeli: {{ $sale->customer?->name ?? 'Umum' }}</div>
            @if ($sale->isVoided())
              <span class="badge bg-label-danger mt-2">DIBATALKAN</span>
            @endif
          </div>

          <table class="table table-borderless table-sm">
            <tbody>
              @foreach ($sale->items as $item)
                <tr>
                  <td class="ps-0">
                    <div class="text-heading">{{ $item->product_name }}</div>
                    <small class="text-body-secondary">{{ $item->quantity }} × <x-rupiah :amount="$item->unit_price" /></small>
                  </td>
                  <td class="text-end pe-0 align-top"><x-rupiah :amount="$item->subtotal" /></td>
                </tr>
              @endforeach
            </tbody>
            <tfoot class="border-top">
              <tr>
                <th class="ps-0 pt-3">Total</th>
                <th class="text-end pe-0 pt-3"><x-rupiah :amount="$sale->total" /></th>
              </tr>
              <tr>
                <td class="ps-0">Dibayar</td>
                <td class="text-end pe-0"><x-rupiah :amount="$sale->paid" /></td>
              </tr>
              <tr>
                <td class="ps-0">Kembalian</td>
                <td class="text-end pe-0"><x-rupiah :amount="$sale->change" /></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    @if (auth()->user()->isAdmin())
      <div class="col-lg-5">
        <div class="card">
          <div class="card-body">
            @if ($sale->isVoided())
              <h6>Dibatalkan</h6>
              <p class="mb-0 text-body-secondary">
                {{ $sale->voided_at->format('d/m/Y H:i') }} oleh {{ $sale->voidedBy?->username }}.
                @if ($sale->void_reason)
                  <br />Alasan: {{ $sale->void_reason }}
                @endif
              </p>
            @else
              <h6>Batalkan penjualan (void)</h6>
              <p class="text-body-secondary">Stok semua barang di struk ini akan dikembalikan. Penjualan tetap tercatat dengan status dibatalkan.</p>
              <form method="POST" action="{{ route('sales.void', $sale) }}" data-confirm="Yakin batalkan penjualan ini?">
                @csrf
                <x-input name="void_reason" label="Alasan (opsional)" />
                <button type="submit" class="btn btn-danger">Void penjualan</button>
              </form>
            @endif
          </div>
        </div>
      </div>
    @endif
  </div>
@endsection
