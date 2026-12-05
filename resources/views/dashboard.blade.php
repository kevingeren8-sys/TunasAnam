@extends('layouts.app')

@section('title', 'Dashboard')

@php
  use App\Support\Rupiah;

  $labels = [
      'today' => 'Hari ini',
      'month' => 'Bulan ini',
      'year' => 'Tahun ini',
  ];
  $monthLabel = $month->locale('id')->translatedFormat('F Y');
@endphp

@section('content')
  <x-page-header title="Dashboard"/>

  <div class="row g-6 mb-6">
    @foreach ($labels as $key => $label)
      @php
        $p = $periods[$key];
        $hero = $key === 'today';
      @endphp
      <div class="col-md-4">
        <div @class(['card h-100', 'card-hero' => $hero])>
          <div class="card-body period-card">
            <small @class(['hero-muted' => $hero, 'text-body-secondary' => ! $hero])>Total Penjualan</small>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span @class(['fw-medium', 'hero-label' => $hero, 'text-body-secondary' => ! $hero])>{{ $label }}</span>
              <span @class(['badge', 'badge-mint' => $hero, 'bg-label-secondary' => ! $hero])>{{ $p->transactions }} transaksi</span>
            </div>
            <div @class(['figure-lg period-figure text-nowrap mb-0 h4', 'hero-figure' => $hero, 'text-heading' => ! $hero])>{{ Rupiah::format($p->omzet) }}</div>
            @if ($hero)
              <div class="hero-rule mt-3"></div>
            @endif

            <dl class="dashboard-figures small mt-4 mb-0">
              <dt>Modal</dt>
              <dd>{{ Rupiah::format($p->modal) }}</dd>
            </dl>

            <hr class="my-3" />
            <div class="d-flex justify-content-between align-items-center gap-2">
              <div>
                <div @class(['small', 'hero-label' => $hero, 'text-body-secondary' => ! $hero])>Keuntungan</div>
                <div @class(['h5 mb-0 text-nowrap figure-lg', 'text-danger' => $p->untung < 0 && ! $hero, 'text-heading' => $p->untung >= 0 && ! $hero, 'hero-figure' => $hero])>{{ Rupiah::format($p->untung) }}</div>
              </div>
              @if ($p->untung_margin !== null)
                <span class="badge {{ $p->untung < 0 ? 'bg-label-danger' : ($hero ? 'badge-mint' : 'bg-label-success') }}">{{ number_format($p->untung_margin, 1, ',', '.') }}% dari omzet</span>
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
            <h5 class="mb-1">Omzet & untung harian</h5>
            <p class="mb-0 text-body-secondary small">{{ $monthLabel }} · omzet {{ Rupiah::format($monthSummary->omzet) }} · untung {{ Rupiah::format($monthSummary->untung) }}</p>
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
                    <th class="text-end">Untung</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($daily->where('transactions', '>', 0) as $day)
                    <tr>
                      <td>{{ $day->date->locale('id')->translatedFormat('D, d M') }}</td>
                      <td class="text-end">{{ $day->transactions }}</td>
                      <td class="text-end">{{ Rupiah::format($day->omzet) }}</td>
                      <td class="text-end">{{ Rupiah::format($day->untung) }}</td>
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
      <div class="card mb-6">
        <div class="list-group list-group-flush">
          <a href="{{ route('receivables.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3 py-3">
            <div>
              <div class="text-body-secondary small">Total piutang (belum dibayar customer)</div>
              <div class="h5 mb-0 text-heading text-nowrap figure-lg">{{ Rupiah::format($receivables) }}</div>
            </div>
            <i class="icon-base ti tabler-chevron-right text-body-secondary"></i>
          </a>
          <a href="{{ route('payables.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3 py-3">
            <div>
              <div class="text-body-secondary small">Utang supplier</div>
              <div class="h5 mb-0 text-heading text-nowrap figure-lg">{{ Rupiah::format($payables) }}</div>
              @if ($overduePayables > 0)
                <span class="badge bg-label-danger mt-1">{{ $overduePayables }} faktur lewat jatuh tempo</span>
              @endif
            </div>
            <i class="icon-base ti tabler-chevron-right text-body-secondary"></i>
          </a>
          <a href="{{ route('stock.low') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3 py-3">
            <div>
              <div class="text-body-secondary small">Stok menipis</div>
              <div class="h5 mb-0 text-heading">{{ $lowStock }} produk</div>
            </div>
            <i class="icon-base ti tabler-chevron-right text-body-secondary"></i>
          </a>
          <a href="{{ route('reports.products') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3 py-3">
            <div>
              <div class="text-body-secondary small">Modal di barang mati (tidak laku 90 hari)</div>
              <div class="h5 mb-0 text-heading text-nowrap figure-lg">{{ Rupiah::format($deadCapital) }}</div>
            </div>
            <i class="icon-base ti tabler-chevron-right text-body-secondary"></i>
          </a>
        </div>
      </div>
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
      <h5 class="mb-1">Pajak per asal barang · {{ $monthLabel }}</h5>
      <p class="mb-0 text-body-secondary small">
        Angka pajak, dipisah menurut faktur Barang Masuk dari barang yang terjual (FIFO). DPP = harga tanpa PPN.
        Laba setelah PPN = DPP − modal tanpa PPN (untung di atas dikurangi PPN yang disetor). PPN keluaran tetap dihitung dari semua penjualan.
      </p>
    </div>
    @if ($monthSummary->transactions === 0)
      <div class="card-body pt-0">
        <p class="text-body-secondary mb-0">Belum ada penjualan di bulan ini.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table tf-stack-md">
          <thead>
            <tr>
              <th>Asal barang</th>
              <th class="text-end">Omzet (termasuk PPN)</th>
              <th class="text-end">Tanpa PPN (DPP)</th>
              <th class="text-end">PPN keluaran</th>
              <th class="text-end">Modal tanpa PPN</th>
              <th class="text-end">Laba setelah PPN</th>
              <th class="text-end">Margin</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($bySource as $key => $group)
              @continue($key === 'other' && $group->omzet === 0 && $group->hpp === 0)
              <tr>
                <td class="text-heading tf-stack-full" data-label="Asal barang">{{ $group->label }}</td>
                <td class="text-end text-nowrap" data-label="Omzet (termasuk PPN)">{{ Rupiah::format($group->omzet) }}</td>
                <td class="text-end text-nowrap" data-label="Tanpa PPN (DPP)">{{ Rupiah::format($group->dpp) }}</td>
                <td class="text-end text-nowrap" data-label="PPN keluaran">{{ Rupiah::format($group->tax) }}</td>
                <td class="text-end text-nowrap" data-label="Modal tanpa PPN">{{ Rupiah::format($group->hpp) }}</td>
                <td class="text-end text-nowrap fw-medium {{ $group->profit < 0 ? 'text-danger' : 'text-heading' }}" data-label="Laba setelah PPN">{{ Rupiah::format($group->profit) }}</td>
                <td class="text-end text-nowrap" data-label="Margin">{{ $group->margin !== null ? number_format($group->margin, 1, ',', '.').'%' : '-' }}</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr class="fw-medium">
              <td class="tf-stack-full" data-label="Asal barang">Total</td>
              <td class="text-end text-nowrap" data-label="Omzet (termasuk PPN)">{{ Rupiah::format($monthSummary->omzet) }}</td>
              <td class="text-end text-nowrap" data-label="Tanpa PPN (DPP)">{{ Rupiah::format($monthSummary->dpp) }}</td>
              <td class="text-end text-nowrap" data-label="PPN keluaran">{{ Rupiah::format($monthSummary->tax) }}</td>
              <td class="text-end text-nowrap" data-label="Modal tanpa PPN">{{ Rupiah::format($monthSummary->hpp) }}</td>
              <td class="text-end text-nowrap" data-label="Laba setelah PPN">{{ Rupiah::format($monthSummary->profit) }}</td>
              <td class="text-end text-nowrap" data-label="Margin">{{ $monthSummary->margin !== null ? number_format($monthSummary->margin, 1, ',', '.').'%' : '-' }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    @endif
  </div>

  <div class="card mt-6">
    <div class="card-header">
      <h5 class="mb-1">Omzet per kategori · {{ $monthLabel }}</h5>
      <p class="mb-0 text-body-secondary small">Menurut kategori produk saat ini. Untung = omzet − modal (harga beli di faktur supplier).</p>
    </div>
    @if ($byCategory->isEmpty())
      <div class="card-body pt-0">
        <p class="text-body-secondary mb-0">Belum ada penjualan di bulan ini.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Kategori</th>
              <th class="text-end">Omzet</th>
              <th class="text-end">Modal (harga beli)</th>
              <th class="text-end">Untung</th>
              <th class="text-end">% dari omzet</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($byCategory as $group)
              <tr>
                <td class="text-heading">{{ $group->label }}</td>
                <td class="text-end text-nowrap">{{ Rupiah::format($group->omzet) }}</td>
                <td class="text-end text-nowrap">{{ Rupiah::format($group->modal) }}</td>
                <td class="text-end text-nowrap fw-medium {{ $group->untung < 0 ? 'text-danger' : 'text-heading' }}">{{ Rupiah::format($group->untung) }}</td>
                <td class="text-end text-nowrap">{{ $group->margin !== null ? number_format($group->margin, 1, ',', '.').'%' : '-' }}</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr class="fw-medium">
              <td>Total</td>
              <td class="text-end text-nowrap">{{ Rupiah::format($monthSummary->omzet) }}</td>
              <td class="text-end text-nowrap">{{ Rupiah::format($monthSummary->modal) }}</td>
              <td class="text-end text-nowrap">{{ Rupiah::format($monthSummary->untung) }}</td>
              <td class="text-end text-nowrap">{{ $monthSummary->untung_margin !== null ? number_format($monthSummary->untung_margin, 1, ',', '.').'%' : '-' }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    @endif
  </div>
@endsection

@push('styles')
  <style>
    /* Period totals shrink with their card, so amounts up to billions stay inside it. */
    .period-card {
      container-type: inline-size;
    }
    .period-figure {
      font-size: min(1.5rem, 8.5cqi);
    }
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
