@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
  <x-page-header title="Kategori" subtitle="Setiap kategori punya cara menentukan harga sendiri">
    <a href="{{ route('categories.create') }}" class="btn btn-primary">
      <i class="icon-base ti tabler-plus me-1"></i> Tambah kategori
    </a>
  </x-page-header>

  <div class="card">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Jenis harga</th>
            <th>Pilihan diskon customer</th>
            <th class="text-end">Saran untung</th>
            <th class="text-end">Produk</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($categories as $category)
            <tr>
              <td class="fw-medium text-heading">{{ $category->name }}</td>
              <td><span @class(['badge', 'bg-label-info' => $category->isNet(), 'bg-label-primary' => ! $category->isNet()])>{{ $category->pricing->label() }}</span></td>
              <td>{{ collect($category->customerDiscountOptions())->map(fn ($bp) => \App\Support\Percent::format($bp))->implode(' / ') ?: '-' }}</td>
              <td class="text-end">{{ $category->suggested_markup_pct ? $category->suggested_markup_pct.'%' : '-' }}</td>
              <td class="text-end">
                <a href="{{ route('products.index', ['category_id' => $category->id]) }}">{{ $category->products_count }}</a>
              </td>
              <td class="text-end"><a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-label-secondary">Ubah</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endsection
