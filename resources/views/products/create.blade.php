@extends('layouts.app')

@section('title', 'Tambah produk')

@section('content')
  <x-page-header title="Tambah produk" />

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <form method="POST" action="{{ route('products.store') }}">
            @csrf
            <x-input name="sku" label="SKU / kode barang" required help="Boleh diawali angka 0, disimpan sebagai teks." />
            <x-input name="name" label="Nama produk" required />
            <x-input name="het" label="HET / harga pricelist (Rp)" inputmode="numeric" required placeholder="76000"
              help="Kalau barang tidak punya HET, isi dengan harga jual normalnya. Diskon jual diatur nanti di halaman produk (awalnya dijual seharga HET)." />
            <x-input name="initial_stock" label="Stok awal (opsional)" type="number" min="0" value="0"
              help="Untuk stok yang sudah ada di toko. Barang dari supplier sebaiknya lewat Barang Masuk." />
            <x-input name="initial_cost" label="Modal per unit untuk stok awal (Rp)" inputmode="numeric"
              help="Wajib jika stok awal diisi. Dipakai untuk menghitung laba (FIFO)." />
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
