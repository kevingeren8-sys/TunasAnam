@extends('layouts.app')

@section('title', 'Atur stok minimum')

@section('content')
  <x-page-header title="Atur stok minimum"
    subtitle="Isi batas per produk dalam satuan stok (pcs/botol). Contoh: oli 24 (1 dus), sparepart 3. Kosongkan kalau tidak perlu dipantau.">
    <a href="{{ route('stock.low') }}" class="btn btn-label-secondary">
      <i class="icon-base ti tabler-arrow-left me-1"></i> Stok menipis
    </a>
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

    <form method="POST" action="{{ route('stock.minimum.update') }}">
      @csrf
      @method('PUT')
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>Produk</th>
              <th>Kategori</th>
              <th class="text-end">Stok sekarang</th>
              <th style="width: 11rem">Stok minimum</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($products as $product)
              <tr>
                <td>
                  <div class="fw-medium text-heading">{{ $product->name }}</div>
                  <small class="text-body-secondary">{{ $product->sku }}</small>
                </td>
                <td><span class="badge bg-label-secondary">{{ $product->category->name }}</span></td>
                <td class="text-end">
                  {{ $product->stock }}
                  @if ($product->isLowOnStock())
                    <span class="badge bg-label-danger ms-1">Menipis</span>
                  @endif
                </td>
                <td>
                  <input type="number" min="0" inputmode="numeric" name="min_stock[{{ $product->id }}]"
                    value="{{ old('min_stock.'.$product->id, $product->min_stock) }}" placeholder="tidak dipantau"
                    class="form-control form-control-sm @error('min_stock.'.$product->id) is-invalid @enderror"
                    aria-label="Stok minimum {{ $product->name }}" />
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="text-center text-body-secondary py-6">Produk tidak ditemukan.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($products->isNotEmpty())
        <div class="card-body border-top d-flex flex-wrap justify-content-between align-items-center gap-3">
          <small class="text-body-secondary">Yang disimpan hanya produk di halaman ini. Simpan dulu sebelum pindah halaman.</small>
          <button type="submit" class="btn btn-primary">Simpan stok minimum</button>
        </div>
      @endif
    </form>

    @if ($products->hasPages())
      <div class="card-footer">{{ $products->links() }}</div>
    @endif
  </div>
@endsection
