@extends('layouts.app')

@section('title', 'Analisis barang')

@php
  use App\Services\ProductAnalysisService;
@endphp

@section('content')
  <x-page-header title="Analisis barang" subtitle="Mana yang cepat laku, mana yang menumpuk modal. Penjualan yang di-void tidak dihitung." />

  <div class="card mb-6">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <h5 class="mb-1">Barang laris</h5>
        <p class="mb-0 small text-body-secondary">Paling banyak terjual dalam {{ $days }} hari terakhir. Untung = omzet − modal (harga beli di faktur supplier).</p>
      </div>
      <div class="btn-group" role="group" aria-label="Periode barang laris">
        @foreach (ProductAnalysisService::PERIODS as $option)
          <a href="{{ route('reports.products', ['days' => $option, 'dead' => $deadAfter]) }}"
            @class(['btn btn-sm', 'btn-primary' => $option === $days, 'btn-label-secondary' => $option !== $days])>{{ $option }} hari</a>
        @endforeach
      </div>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Produk</th>
            <th class="text-end">Terjual</th>
            <th class="text-end">Omzet</th>
            <th class="text-end">Modal</th>
            <th class="text-end">Untung</th>
            <th class="text-end">% dari omzet</th>
            <th class="text-end">Stok</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($fastMovers as $row)
            <tr>
              <td class="text-body-secondary">{{ $loop->iteration }}</td>
              <td>
                <a href="{{ route('products.show', $row->product) }}" class="fw-medium">{{ $row->product->name }}</a>
                <div class="small text-body-secondary">{{ $row->product->sku }} · {{ $row->product->category->name }}</div>
              </td>
              <td class="text-end fw-medium">{{ number_format($row->quantity, 0, ',', '.') }}</td>
              <td class="text-end"><x-rupiah :amount="$row->omzet" /></td>
              <td class="text-end"><x-rupiah :amount="$row->modal" /></td>
              <td @class(['text-end', 'text-danger' => $row->untung < 0])><x-rupiah :amount="$row->untung" /></td>
              <td class="text-end">{{ $row->margin === null ? '-' : number_format($row->margin, 1, ',', '.').'%' }}</td>
              <td class="text-end">
                <span @class(['badge', 'bg-label-danger' => $row->product->isLowOnStock() || $row->stock === 0, 'bg-label-secondary' => ! $row->product->isLowOnStock() && $row->stock > 0])>{{ $row->stock }}</span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-body-secondary py-6">Belum ada penjualan dalam {{ $days }} hari terakhir.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <h5 class="mb-1">Barang mati</h5>
        <p class="mb-0 small text-body-secondary">
          Ada stoknya tapi tidak terjual dalam {{ $deadAfter }} hari. Barang yang baru masuk dalam {{ $deadAfter }} hari belum dihitung.
          Modal tertahan = sisa stok × modal FIFO.
        </p>
      </div>
      <div class="btn-group" role="group" aria-label="Batas barang mati">
        @foreach (ProductAnalysisService::DEAD_AFTER as $option)
          <a href="{{ route('reports.products', ['days' => $days, 'dead' => $option]) }}"
            @class(['btn btn-sm', 'btn-primary' => $option === $deadAfter, 'btn-label-secondary' => $option !== $deadAfter])>{{ $option }} hari</a>
        @endforeach
      </div>
    </div>
    <div class="card-body pt-0 pb-3">
      <span class="text-body-secondary">{{ $deadStock->count() }} produk · modal tertahan</span>
      <x-rupiah :amount="$deadCapital" class="fw-medium text-heading" />
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Produk</th>
            <th class="text-end">Stok</th>
            <th class="text-end">Modal tertahan</th>
            <th>Terakhir terjual</th>
            <th>Stok tertua masuk</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($deadStock as $row)
            <tr>
              <td>
                <a href="{{ route('products.show', $row->product) }}" class="fw-medium">{{ $row->product->name }}</a>
                <div class="small text-body-secondary">{{ $row->product->sku }} · {{ $row->product->category->name }}</div>
              </td>
              <td class="text-end">{{ number_format($row->stock, 0, ',', '.') }}</td>
              <td class="text-end fw-medium"><x-rupiah :amount="$row->capital" /></td>
              <td class="text-nowrap">
                @if ($row->last_sold_at)
                  {{ $row->last_sold_at->format('d/m/Y') }}
                  <span class="small text-body-secondary">({{ (int) $row->last_sold_at->startOfDay()->diffInDays(today()) }} hari lalu)</span>
                @else
                  <span class="badge bg-label-secondary">Belum pernah</span>
                @endif
              </td>
              <td class="text-nowrap">{{ $row->received_at->format('d/m/Y') }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-body-secondary py-6">Tidak ada barang mati. Semua stok terjual dalam {{ $deadAfter }} hari terakhir.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
