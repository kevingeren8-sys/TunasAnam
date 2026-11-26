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
      <div class="col-md-6 col-xxl-3">
        <div class="card h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="text-body-secondary">{{ $label }}</span>
              <span class="badge bg-label-secondary">{{ $p->transactions }} transaksi</span>
            </div>
            <h4 class="mb-0 text-nowrap">{{ Rupiah::format($p->omzet) }}</h4>
            <small class="text-body-secondary">omzet termasuk PPN</small>

            <dl class="dashboard-figures small mt-4 mb-0">
              <dt>Omzet tanpa PPN (DPP)</dt>
              <dd>{{ Rupiah::format($p->dpp) }}</dd>
              <dt>PPN keluaran</dt>
              <dd>{{ Rupiah::format($p->tax) }}</dd>
              <dt>Modal (HPP)</dt>
              <dd>{{ Rupiah::format($p->hpp) }}</dd>
            </dl>

            <hr class="my-3" />
            <div class="d-flex justify-content-between align-items-center gap-2">
              <div>
                <div class="text-body-secondary small">Laba kotor</div>
                <div class="h5 mb-0 text-nowrap {{ $p->profit < 0 ? 'text-danger' : 'text-heading' }}">{{ Rupiah::format($p->profit) }}</div>
              </div>
              @if ($p->margin !== null)
                <span class="badge {{ $p->profit < 0 ? 'bg-label-danger' : 'bg-label-success' }}">margin {{ number_format($p->margin, 1, ',', '.') }}%</span>
              @endif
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
            <dd class="col-5 text-end text-nowrap">{{ Rupiah::format($vat->output) }}</dd>
            <dt class="col-7 fw-normal text-body-secondary">PPN masukan (barang masuk)</dt>
            <dd class="col-5 text-end text-nowrap">{{ Rupiah::format($vat->input) }}</dd>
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

  <div class="card mt-6">
    <div class="card-header">
      <h5 class="mb-1">Omzet per asal barang · {{ $monthLabel }}</h5>
      <p class="mb-0 text-body-secondary small">
        Dipisah menurut faktur Barang Masuk dari barang yang terjual (FIFO). Hanya untuk analisis:
        PPN keluaran tetap dihitung dari semua penjualan.
      </p>
    </div>
    @if ($monthSummary->transactions === 0)
      <div class="card-body pt-0">
        <p class="text-body-secondary mb-0">Belum ada penjualan di bulan ini.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Asal barang</th>
              <th class="text-end">Omzet (termasuk PPN)</th>
              <th class="text-end">Tanpa PPN (DPP)</th>
              <th class="text-end">PPN keluaran</th>
              <th class="text-end">Modal (HPP)</th>
              <th class="text-end">Laba kotor</th>
              <th class="text-end">Margin</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($bySource as $key => $group)
              @continue($key === 'other' && $group->omzet === 0 && $group->hpp === 0)
              <tr>
                <td class="text-heading">{{ $group->label }}</td>
                <td class="text-end text-nowrap">{{ Rupiah::format($group->omzet) }}</td>
                <td class="text-end text-nowrap">{{ Rupiah::format($group->dpp) }}</td>
                <td class="text-end text-nowrap">{{ Rupiah::format($group->tax) }}</td>
                <td class="text-end text-nowrap">{{ Rupiah::format($group->hpp) }}</td>
                <td class="text-end text-nowrap fw-medium {{ $group->profit < 0 ? 'text-danger' : 'text-heading' }}">{{ Rupiah::format($group->profit) }}</td>
                <td class="text-end text-nowrap">{{ $group->margin !== null ? number_format($group->margin, 1, ',', '.').'%' : '-' }}</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr class="fw-medium">
              <td>Total</td>
              <td class="text-end text-nowrap">{{ Rupiah::format($monthSummary->omzet) }}</td>
              <td class="text-end text-nowrap">{{ Rupiah::format($monthSummary->dpp) }}</td>
              <td class="text-end text-nowrap">{{ Rupiah::format($monthSummary->tax) }}</td>
              <td class="text-end text-nowrap">{{ Rupiah::format($monthSummary->hpp) }}</td>
              <td class="text-end text-nowrap">{{ Rupiah::format($monthSummary->profit) }}</td>
              <td class="text-end text-nowrap">{{ $monthSummary->margin !== null ? number_format($monthSummary->margin, 1, ',', '.').'%' : '-' }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    @endif
  </div>
@endsection

@push('styles')
  <style>
    .dashboard-figures {
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 0.35rem 1rem;
    }
    .dashboard-figures dt {
      font-weight: 400;
      color: var(--bs-secondary-color);
    }
    .dashboard-figures dd {
      margin: 0;
      text-align: end;
      white-space: nowrap;
      color: var(--bs-heading-color);
    }
  </style>
@endpush
