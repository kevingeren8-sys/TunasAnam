@extends('layouts.app')

@section('title', 'Ubah produk')

@section('content')
  <x-page-header :title="'Ubah produk: '.$product->name" subtitle="Stok diubah lewat Barang Masuk atau Penyesuaian stok, bukan di sini." />

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <form method="POST" action="{{ route('products.update', $product) }}">
            @csrf
            @method('PUT')
            <x-input name="sku" label="SKU / kode barang" :value="$product->sku" required />
            <x-input name="name" label="Nama produk" :value="$product->name" required />
            <x-select name="category_id" label="Kategori" :value="$product->category_id"
              :options="$categories->pluck('name', 'id')" />
            <x-input name="het" :label="$product->category->isNet() ? 'Harga jual nett (Rp)' : 'HET / harga pricelist (Rp)'" :value="$product->het" inputmode="numeric" :required="$product->het !== null"
              :help="$product->het === null ? 'Belum diisi. Biasanya terisi otomatis dari Barang Masuk pertama.' : 'Perubahan HET tidak mengubah transaksi lama. Harga terakhir customer ikut menyesuaikan HET baru.'" />
            <x-input name="min_stock" label="Stok minimum (opsional)" :value="$product->min_stock" type="number" min="0"
              help="Kalau stok sampai di angka ini atau kurang, produk muncul di daftar Stok menipis. Kosongkan kalau tidak perlu dipantau." />
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary">Simpan</button>
              <a href="{{ route('products.show', $product) }}" class="btn btn-label-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
