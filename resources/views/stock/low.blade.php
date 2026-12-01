@extends('layouts.app')

@section('title', 'Stok menipis')

@section('content')
  <x-page-header title="Stok menipis" subtitle="Produk dengan stok di bawah atau sama dengan stok minimumnya. Setiap produk punya batas sendiri.">
    <a href="{{ route('stock.minimum') }}" class="btn btn-primary">
      <i class="icon-base ti tabler-adjustments me-1"></i> Atur stok minimum
    </a>
  </x-page-header>

  <div class="card">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Produk</th>
            <th class="text-end">Stok</th>
            <th class="text-end">Minimum</th>
            <th class="text-end">Kurang</th>
            <th>Barang masuk terakhir</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($products as $product)
            <tr>
              <td>
                <a href="{{ route('products.show', $product) }}" class="fw-medium">{{ $product->name }}</a>
                <div class="small text-body-secondary">{{ $product->sku }} · {{ $product->category->name }}</div>
              </td>
              <td class="text-end">
                <span @class(['badge', 'bg-label-danger' => $product->stock === 0, 'bg-label-warning' => $product->stock > 0])>{{ $product->stock }}</span>
              </td>
              <td class="text-end">{{ $product->min_stock }}</td>
              <td class="text-end fw-medium">{{ $product->min_stock - $product->stock }}</td>
              <td>
                @if ($product->lastPurchaseItem)
                  {{ $product->lastPurchaseItem->purchase->supplier->name }}
                  <div class="small text-body-secondary">{{ $product->lastPurchaseItem->purchase->invoice_date->format('d/m/Y') }}</div>
                @else
                  <span class="text-body-secondary">-</span>
                @endif
              </td>
              <td class="text-end">
                <a href="{{ route('purchases.create', ['product_id' => $product->id]) }}" class="btn btn-sm btn-label-primary text-nowrap">
                  <i class="icon-base ti tabler-truck-delivery me-1"></i> Barang masuk
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-body-secondary py-6">
                Tidak ada stok yang menipis.
                <div class="small mt-1">Produk hanya dipantau kalau stok minimumnya diisi. <a href="{{ route('stock.minimum') }}">Atur stok minimum</a></div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
