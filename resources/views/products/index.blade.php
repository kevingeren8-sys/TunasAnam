@extends('layouts.app')

@section('title', 'Produk')

@section('content')
  <x-page-header title="Produk" :subtitle="auth()->user()->isAdmin() ? 'Kelola produk dan stok' : 'Daftar harga dan stok'">
    @if (auth()->user()->isAdmin())
      <a href="{{ route('products.create') }}" class="btn btn-primary">
        <i class="icon-base ti tabler-plus me-1"></i> Tambah produk
      </a>
    @endif
  </x-page-header>

  <div class="card">
    <div class="card-header">
      <form method="GET" class="d-flex flex-wrap gap-2" role="search">
        <input type="search" name="q" value="{{ $search }}" class="form-control flex-grow-1 w-auto" placeholder="Cari nama atau SKU…" />
        <select name="category_id" class="form-select w-auto" aria-label="Kategori" onchange="this.form.requestSubmit()">
          <option value="">Semua kategori</option>
          @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(request()->integer('category_id') === $category->id)>{{ $category->name }}</option>
          @endforeach
        </select>
        <button class="btn btn-label-primary" type="submit">Cari</button>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Nama</th>
            <th>Kategori</th>
            <th class="text-end">HET / nett</th>
            <th class="text-end">Aturan umum</th>
            <th class="text-end">Harga umum</th>
            <th class="text-end">Stok</th>
            @if (auth()->user()->isAdmin())
              <th class="text-end">Aksi</th>
            @endif
          </tr>
        </thead>
        <tbody>
          @forelse ($products as $product)
            <tr>
              <td><code>{{ $product->sku }}</code></td>
              <td class="fw-medium text-heading">{{ $product->name }}</td>
              <td><span class="badge bg-label-secondary">{{ $product->category->name }}</span></td>
              @if ($product->het === null)
                <td class="text-end" colspan="3"><span class="badge bg-label-warning">HET belum diisi</span></td>
              @else
                <td class="text-end text-body-secondary"><x-rupiah :amount="$product->het" /></td>
                <td class="text-end">{{ $product->generalPriceRule() }}</td>
                <td class="text-end fw-medium"><x-rupiah :amount="$product->generalPrice()" /></td>
              @endif
              <td class="text-end">
                <span class="badge {{ $product->stock > 0 ? 'bg-label-success' : 'bg-label-danger' }}">{{ $product->stock }}</span>
              </td>
              @if (auth()->user()->isAdmin())
                <td class="text-end text-nowrap">
                  <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-label-secondary">Detail</a>
                  <a href="{{ route('purchases.create', ['product_id' => $product->id]) }}" class="btn btn-sm btn-label-primary">Barang masuk</a>
                </td>
              @endif
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-body-secondary py-6">Belum ada produk.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($products->hasPages())
      <div class="card-footer">{{ $products->links() }}</div>
    @endif
  </div>
@endsection
