@extends('layouts.app')

@section('title', 'Utang ke '.$supplier->name)

@section('content')
  <x-page-header :title="'Utang ke '.$supplier->name" :subtitle="$supplier->phone">
    <a href="{{ route('payables.index') }}" class="btn btn-label-secondary">
      <i class="icon-base ti tabler-arrow-left me-1"></i> Semua utang
    </a>
  </x-page-header>

  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h5 class="mb-0">Faktur belum lunas</h5>
        <small class="text-body-secondary">Pilih faktur yang mau dibayar. Boleh dibayar sebagian.</small>
      </div>
      <span>Sisa <x-rupiah :amount="$balance" class="fw-medium text-heading" /></span>
    </div>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>No. faktur</th>
            <th>Tgl faktur</th>
            <th>Jatuh tempo</th>
            <th class="text-end">Total</th>
            <th class="text-end">Sisa</th>
            <th style="min-width: 22rem">Bayar</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($purchases as $purchase)
            <tr>
              <td><a href="{{ route('purchases.show', $purchase) }}" class="fw-medium">{{ $purchase->invoice_number }}</a></td>
              <td class="text-nowrap">{{ $purchase->invoice_date->format('d/m/Y') }}</td>
              <td>@include('payables._due')</td>
              <td class="text-end"><x-rupiah :amount="$purchase->total" /></td>
              <td class="text-end fw-medium"><x-rupiah :amount="$purchase->balance" /></td>
              <td>
                <form method="POST" action="{{ route('purchases.payments.store', $purchase) }}" class="d-flex gap-2"
                  data-confirm="Catat pembayaran untuk faktur {{ $purchase->invoice_number }}?">
                  @csrf
                  <input type="text" name="amount" inputmode="numeric" class="form-control form-control-sm" value="{{ $purchase->balance }}"
                    aria-label="Jumlah dibayar untuk {{ $purchase->invoice_number }}" required />
                  <input type="text" name="note" class="form-control form-control-sm" placeholder="Catatan" aria-label="Catatan" />
                  <button type="submit" class="btn btn-sm btn-primary">Bayar</button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-body-secondary py-6">Semua faktur supplier ini sudah lunas.</td>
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
              <th>No. faktur</th>
              <th>Dicatat oleh</th>
              <th>Catatan</th>
              <th class="text-end">Jumlah</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($recentPayments as $payment)
              <tr>
                <td class="text-nowrap">{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                <td>{{ $payment->purchase->invoice_number }}</td>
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
@endsection
