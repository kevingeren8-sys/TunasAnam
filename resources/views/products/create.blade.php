@extends('layouts.app')

@section('title', 'Tambah produk')

@section('content')
  <x-page-header title="Tambah produk" subtitle="Cukup SKU dan nama. Stok, modal dan HET diisi lewat Barang Masuk (faktur supplier)." />

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <form method="POST" action="{{ route('products.store') }}">
            @csrf
            <x-input name="sku" label="SKU / kode barang" required help="Boleh diawali angka 0, disimpan sebagai teks." />
            <x-input name="name" label="Nama produk" required />
            <x-select name="category_id" label="Kategori" :value="$categories->first()?->id"
              :options="$categories->pluck('name', 'id')" />
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary">Simpan</button>
              <a href="{{ route('products.index') }}" class="btn btn-label-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
