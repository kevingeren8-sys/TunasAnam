@extends('layouts.app')

@section('title', 'Dashboard')

@php
  use App\Support\Rupiah;

  $labels = [
      'today' => 'Hari ini',
      'week' => 'Minggu ini',
      'month' => 'Bulan ini',
      'year' => 'Tahun ini',
  ];
  $monthLabel = $month->locale('id')->translatedFormat('F Y');
@endphp

@section('content')
  <x-page-header title="Dashboard" subtitle="Penjualan selesai (void tidak dihitung). Laba kotor = omzet tanpa PPN − modal." />

  <div class="row g-6 mb-6">
    @foreach ($labels as $key => $label)
      @php($p = $periods[$key])
      <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
          <div class="card-body">
            <p class="text-body-secondary mb-1">{{ $label }}</p>
            <h4 class="mb-0">{{ Rupiah::format($p->omzet) }}</h4>
            <small class="text-body-secondary">omzet termasuk PPN · {{ $p->transactions }} transaksi</small>
            <hr class="my-4" />
            <div class="d-flex justify-content-between align-items-baseline">
              <span class="text-body-secondary">Omzet tanpa PPN (DPP)</span>
              <span class="text-heading">{{ Rupiah::format($p->dpp) }}</span>
            </div>
            <div class="d-flex justify-content-between align-items-baseline">
              <span class="text-body-secondary">PPN keluaran</span>
              <span class="text-heading">{{ Rupiah::format($p->tax) }}</span>
            </div>
            <div class="d-flex justify-content-between align-items-baseline mb-2">
              <span class="text-body-secondary">Modal (HPP)</span>
              <span class="text-heading">{{ Rupiah::format($p->hpp) }}</span>
            </div>
            <div class="d-flex justify-content-between align-items-baseline">
              <span class="text-body-secondary">Laba kotor</span>
              <span class="fw-medium {{ $p->profit < 0 ? 'text-danger' : 'text-heading' }}">{{ Rupiah::format($p->profit) }}</span>
            </div>
            <div class="d-flex justify-content-between align-items-baseline">
              <span class="text-body-secondary">Margin</span>
              <span class="text-heading">{{ $p->margin !== null ? number_format($p->margin, 1, ',', '.').'%' : '-' }}</span>
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="row g-6">
    <div class="col-xl-8">
      <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h5 class="mb-1">Omzet & laba harian</h5>
            <p class="mb-0 text-body-secondary small">{{ $monthLabel }} · omzet {{ Rupiah::format($monthSummary->omzet) }} · laba {{ Rupiah::format($monthSummary->profit) }}</p>
          </div>
          <div class="btn-group" role="group" aria-label="Pilih bulan">
            <a href="{{ route('dashboard', ['month' => $previousMonth->format('Y-m')]) }}" class="btn btn-sm btn-label-secondary"
              aria-label="Bulan sebelumnya"><i class="icon-base ti tabler-chevron-left"></i></a>
            @if ($nextMonth)
              <a href="{{ route('dashboard', ['month' => $nextMonth->format('Y-m')]) }}" class="btn btn-sm btn-label-secondary"
                aria-label="Bulan berikutnya"><i class="icon-base ti tabler-chevron-right"></i></a>
            @else
              <button type="button" class="btn btn-sm btn-label-secondary" disabled aria-label="Bulan berikutnya">
                <i class="icon-base ti tabler-chevron-right"></i>
              </button>
            @endif
          </div>
        </div>
        <div class="card-body">
          <x-daily-chart :days="$daily" />

          <details class="mt-4">
            <summary class="text-body-secondary small">Lihat sebagai tabel</summary>
            <div class="table-responsive mt-2">
              <table class="table table-sm">
                <thead>
                  <tr>
                    <th>Tanggal</th>
                    <th class="text-end">Transaksi</th>
                    <th class="text-end">Omzet</th>
                    <th class="text-end">Laba kotor</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($daily->where('transactions', '>', 0) as $day)
                    <tr>
                      <td>{{ $day->date->locale('id')->translatedFormat('D, d M') }}</td>
                      <td class="text-end">{{ $day->transactions }}</td>
                      <td class="text-end">{{ Rupiah::format($day->omzet) }}</td>
                      <td class="text-end">{{ Rupiah::format($day->profit) }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </details>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card">
        <div class="card-header">
          <h5 class="mb-1">PPN {{ $monthLabel }}</h5>
          <p class="mb-0 text-body-secondary small">Tidak tampil di struk; hanya untuk catatan pajak.</p>
        </div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-7 fw-normal text-body-secondary">PPN keluaran (penjualan)</dt>
            <dd class="col-5 text-end">{{ Rupiah::format($vat->output) }}</dd>
            <dt class="col-7 fw-normal text-body-secondary">PPN masukan (barang masuk)</dt>
            <dd class="col-5 text-end">{{ Rupiah::format($vat->input) }}</dd>
          </dl>
          <hr />
          <div class="d-flex justify-content-between align-items-baseline">
            <span class="fw-medium">{{ $vat->net >= 0 ? 'PPN kurang bayar' : 'PPN lebih bayar' }}</span>
            <span class="h5 mb-0">{{ Rupiah::format(abs($vat->net)) }}</span>
          </div>
          <p class="small text-body-secondary mt-3 mb-0">
            Perkiraan dari data aplikasi (keluaran − masukan). Cocokkan dengan faktur pajak sebelum lapor SPT.
          </p>
          <a href="{{ route('reports.input-vat', ['year' => $month->year, 'month' => $month->month]) }}" class="btn btn-sm btn-label-primary mt-4">
            Rincian PPN masukan
          </a>
        </div>
      </div>
    </div>
  </div>
@endsection
