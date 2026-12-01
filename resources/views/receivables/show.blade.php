@extends('layouts.app')

@section('title', 'Piutang '.$customer->name)

@section('content')
  <x-page-header :title="'Piutang '.$customer->name" :subtitle="$customer->phone">
    <a href="{{ route('receivables.index') }}" class="btn btn-label-secondary">
      <i class="icon-base ti tabler-arrow-left me-1"></i> Semua piutang
    </a>
  </x-page-header>

  <div class="row g-6">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Faktur belum lunas</h5>
          <span>Sisa <x-rupiah :amount="$balance" class="fw-medium text-heading" /></span>
        </div>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>No. struk</th>
                <th>Tanggal</th>
                <th class="text-end">Umur</th>
                <th class="text-end">Total</th>
                <th class="text-end">Sisa</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($sales as $sale)
                @php($age = \App\Services\ReceivableService::ageInDays($sale->created_at))
                <tr>
                  <td>
                    @can('view', $sale)
                      <a href="{{ route('sales.show', $sale) }}" class="fw-medium">{{ $sale->invoice_number }}</a>
                    @else
                      <span class="fw-medium">{{ $sale->invoice_number }}</span>
                    @endcan
                  </td>
                  <td class="text-nowrap">{{ $sale->created_at->format('d/m/Y') }}</td>
                  <td class="text-end text-nowrap">{{ $age }} hari</td>
                  <td class="text-end"><x-rupiah :amount="$sale->total" /></td>
                  <td class="text-end fw-medium"><x-rupiah :amount="$sale->balance" /></td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-body-secondary py-6">Semua faktur customer ini sudah lunas.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      @if ($recentPayments->isNotEmpty())
        <div class="card mt-6">
          <div class="card-header"><h5 class="mb-0">Pembayaran terakhir</h5></div>
          <div class="table-responsive">
            <table class="table">
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>No. struk</th>
                  <th>Diterima oleh</th>
                  <th>Catatan</th>
                  <th class="text-end">Jumlah</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($recentPayments as $payment)
                  <tr>
                    <td class="text-nowrap">{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $payment->sale->invoice_number }}</td>
                    <td>{{ $payment->user->username }}</td>
                    <td>{{ $payment->note ?? '-' }}</td>
                    <td class="text-end"><x-rupiah :amount="$payment->amount" /></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <h5>Terima pembayaran</h5>
          @if ($balance > 0)
            <p class="text-body-secondary">Pembayaran melunasi faktur paling lama lebih dulu.</p>
            <form method="POST" action="{{ route('receivables.payments.store', $customer) }}">
              @csrf
              <x-input name="amount" label="Jumlah dibayar (Rp)" inputmode="numeric" required :placeholder="$balance" />
              <x-input name="note" label="Catatan (opsional)" />
              <button type="submit" class="btn btn-primary w-100">Simpan pembayaran</button>
            </form>
          @else
            <p class="mb-0 text-body-secondary">Tidak ada tagihan yang perlu dibayar.</p>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
