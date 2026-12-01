@extends('layouts.app')

@section('title', $sale->invoice_number)

@section('content')
  <x-page-header :title="'Struk '.$sale->invoice_number">
    <a href="{{ route('sales.print', $sale) }}" target="_blank" class="btn btn-label-primary">
      <i class="icon-base ti tabler-printer me-1"></i> Cetak struk
    </a>
    <a href="{{ route('sales.invoice', $sale) }}" target="_blank" class="btn btn-label-primary">
      <i class="icon-base ti tabler-file-invoice me-1"></i> Cetak invoice
    </a>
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
              @if ($sale->wasOnCredit())
                <tr>
                  <td class="ps-0">Sudah dibayar</td>
                  <td class="text-end pe-0"><x-rupiah :amount="$sale->amountReceived()" /></td>
                </tr>
              @else
                <tr>
                  <td class="ps-0">Dibayar</td>
                  <td class="text-end pe-0"><x-rupiah :amount="$sale->paid" /></td>
                </tr>
                <tr>
                  <td class="ps-0">Kembalian</td>
                  <td class="text-end pe-0"><x-rupiah :amount="$sale->change" /></td>
                </tr>
              @endif
              @if ($sale->isOutstanding())
                <tr>
                  <th class="ps-0 text-danger">Sisa tagihan</th>
                  <th class="text-end pe-0 text-danger"><x-rupiah :amount="$sale->balance" /></th>
                </tr>
              @endif
            </tfoot>
          </table>

          @if ($sale->wasOnCredit() || $sale->payments->count() > 1)
            <h6 class="mt-6 mb-2">Pembayaran</h6>
            <table class="table table-sm mb-0">
              <tbody>
                @forelse ($sale->payments as $payment)
                  <tr>
                    <td class="ps-0 text-nowrap">{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $payment->user->username }}{{ $payment->note ? ' · '.$payment->note : '' }}</td>
                    <td class="text-end pe-0"><x-rupiah :amount="$payment->amount" /></td>
                  </tr>
                @empty
                  <tr><td colspan="3" class="ps-0 text-body-secondary">Belum ada pembayaran.</td></tr>
                @endforelse
              </tbody>
            </table>
            @if ($sale->isOutstanding() && $sale->customer)
              <a href="{{ route('receivables.show', $sale->customer) }}" class="btn btn-sm btn-label-primary mt-3">Terima pembayaran</a>
            @endif
          @endif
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
              @if ($sale->amountReceived() > 0)
                <p class="mt-3 mb-0">Uang yang sudah diterima untuk struk ini: <x-rupiah :amount="$sale->amountReceived()" class="fw-medium" />. Kembalikan ke pembeli bila perlu.</p>
              @endif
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
