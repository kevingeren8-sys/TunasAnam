@extends('layouts.app')

@section('title', 'Penyesuaian stok')

@section('content')
  <x-page-header :title="'Penyesuaian stok: '.$product->name" :subtitle="'Stok sekarang: '.$product->stock" />

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <form method="POST" action="{{ route('products.adjust.store', $product) }}">
            @csrf
            <x-input name="quantity" label="Perubahan stok" type="number" required autofocus
              help="Pakai angka minus untuk mengurangi (mis. -2), plus untuk menambah." />
            <x-select name="reason" label="Alasan" placeholder="Pilih alasan…" required
              :options="collect($reasons)->mapWithKeys(fn ($reason) => [$reason->value => $reason->label()])" />
            <x-input name="note" label="Catatan (opsional)" />
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-warning">Simpan penyesuaian</button>
              <a href="{{ route('products.show', $product) }}" class="btn btn-label-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
