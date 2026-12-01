@extends('layouts.app')

@section('title', 'Faktur '.$purchase->invoice_number)

@section('content')
  <x-page-header :title="'Faktur '.$purchase->invoice_number" :subtitle="$purchase->supplier->name.($purchase->isCancelled() ? ' · DIBATALKAN' : '')">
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

      <div class="card mt-6">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0">Pembayaran ke supplier</h6>
            @if ($purchase->isOutstanding())
              <span class="badge bg-label-warning">Tempo</span>
            @elseif (! $purchase->isCancelled())
              <span class="badge bg-label-success">Lunas</span>
            @endif
          </div>
          @if ($purchase->due_date)
            <p class="mb-3 small">Jatuh tempo: @include('payables._due')</p>
          @endif
          <table class="table table-sm mb-3">
            <tbody>
              @forelse ($purchase->payments as $payment)
                <tr>
                  <td class="ps-0 text-nowrap">{{ $payment->paid_at->format('d/m/Y') }}</td>
                  <td>{{ $payment->note ?? $payment->user->username }}</td>
                  <td class="text-end pe-0"><x-rupiah :amount="$payment->amount" /></td>
                </tr>
              @empty
                <tr><td colspan="3" class="ps-0 text-body-secondary">Belum ada pembayaran.</td></tr>
              @endforelse
            </tbody>
          </table>
          @if ($purchase->isOutstanding())
            <div class="d-flex justify-content-between mb-3">
              <span class="fw-medium">Sisa utang</span>
              <x-rupiah :amount="$purchase->balance" class="fw-medium text-danger" />
            </div>
            <form method="POST" action="{{ route('purchases.payments.store', $purchase) }}" data-confirm="Catat pembayaran ini?">
              @csrf
              <x-input name="amount" label="Bayar (Rp)" inputmode="numeric" :value="$purchase->balance" required />
              <x-input name="note" label="Catatan (opsional)" />
              <button type="submit" class="btn btn-primary w-100">Catat pembayaran</button>
            </form>
          @elseif ($purchase->isCancelled() && $purchase->payments->sum('amount') > 0)
            <p class="mb-0 small">Faktur sudah dibatalkan tapi sudah dibayar <x-rupiah :amount="$purchase->payments->sum('amount')" class="fw-medium" />. Minta kembali ke supplier atau potong dari tagihan berikutnya.</p>
          @endif
        </div>
      </div>

      <div class="card mt-6">
        <div class="card-body">
          @if ($purchase->isCancelled())
            <h6>Dibatalkan</h6>
            <p class="mb-0 text-body-secondary">
              {{ $purchase->cancelled_at->format('d/m/Y H:i') }} oleh {{ $purchase->cancelledBy?->username }}.
              <br />Alasan: {{ $purchase->cancel_reason }}
            </p>
          @else
            <h6>Batalkan faktur</h6>
            <p class="text-body-secondary">Untuk faktur yang salah input. Stok dari faktur ini ditarik kembali dan PPN masukannya tidak dihitung lagi. Hanya bisa selama barangnya belum terjual atau dikurangi. Setelah itu input ulang faktur yang benar.</p>
            <form method="POST" action="{{ route('purchases.cancel', $purchase) }}" data-confirm="Yakin batalkan faktur ini?">
              @csrf
              <x-input name="cancel_reason" label="Alasan" required />
              <button type="submit" class="btn btn-danger">Batalkan faktur</button>
            </form>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
