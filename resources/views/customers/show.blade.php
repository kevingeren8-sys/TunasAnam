@extends('layouts.app')

@section('title', $customer->name)

@section('content')
  <x-page-header :title="$customer->name" :subtitle="'Diskon default '.\App\Support\Percent::format($customer->default_discount_bp).' dari HET'.($customer->phone ? ' · '.$customer->phone : '')">
    <a href="{{ route('sales.index', ['customer_id' => $customer->id]) }}" class="btn btn-label-secondary">
      <i class="icon-base ti tabler-receipt me-1"></i> Riwayat transaksi
    </a>
    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-label-primary">
      <i class="icon-base ti tabler-pencil me-1"></i> Ubah
    </a>
  </x-page-header>

  <div class="card">
    <div class="card-header">
      <h5 class="mb-1">Harga khusus per barang</h5>
      <p class="mb-0 text-body-secondary small">
        Terisi otomatis dari harga terakhir di transaksi. Kalau HET barang berubah, harga ini tidak dipakai lagi:
        transaksi berikutnya memakai HET baru dikurangi diskon terakhirnya.
      </p>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Barang</th>
            <th class="text-end">HET sekarang</th>
            <th class="text-end">Diskon</th>
            <th>Harga khusus</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($prices as $price)
            <tr>
              <td>
                <div class="fw-medium text-heading">{{ $price->product->name }}</div>
                <small class="text-body-secondary">{{ $price->product->sku }}</small>
              </td>
              <td class="text-end"><x-rupiah :amount="$price->product->het" /></td>
              <td class="text-end">{{ $price->discount_bp !== null ? \App\Support\Percent::format($price->discount_bp) : 'manual' }}</td>
              <td>
                <form method="POST" action="{{ route('customers.prices.update', [$customer, $price]) }}" class="d-flex gap-2">
                  @csrf
                  @method('PUT')
                  <input type="text" inputmode="numeric" name="unit_price" value="{{ $price->unit_price }}"
                    class="form-control form-control-sm" style="width: 8rem" aria-label="Harga khusus" />
                  <button type="submit" class="btn btn-sm btn-label-primary">Simpan</button>
                </form>
              </td>
              <td>
                @if ($price->isCurrentFor($price->product))
                  <span class="badge bg-label-success">Dipakai</span>
                @else
                  <span class="badge bg-label-warning" title="HET saat disimpan: Rp {{ number_format($price->het, 0, ',', '.') }}">HET berubah</span>
                @endif
              </td>
              <td class="text-end">
                <form method="POST" action="{{ route('customers.prices.destroy', [$customer, $price]) }}"
                  data-confirm="Hapus harga khusus {{ $price->product->name }}?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-icon btn-text-danger" aria-label="Hapus">
                    <i class="icon-base ti tabler-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-body-secondary py-6">
                Belum ada. Harga khusus tersimpan otomatis setelah customer ini bertransaksi.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
