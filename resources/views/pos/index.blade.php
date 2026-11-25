@extends('layouts.app')

@section('title', 'Kasir')

@php
  $isAdmin = auth()->user()->isAdmin();
@endphp

@section('content')
  <div class="row g-6">
    <div class="col-lg-6 col-xl-7">
      <div class="card h-100">
        <div class="card-header">
          <form method="GET" class="d-flex gap-2" role="search">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama atau SKU…" autofocus />
            <button class="btn btn-label-primary" type="submit">Cari</button>
          </form>
        </div>
        <div class="card-body">
          <div class="row g-4">
            @forelse ($products as $product)
              @php($quote = $gridPrices[$product->id])
              <div class="col-sm-6 col-xxl-4">
                <div class="border rounded p-3 h-100 d-flex flex-column">
                  <span class="fw-medium text-heading">{{ $product->name }}</span>
                  <small class="text-body-secondary mb-2">{{ $product->sku }} · stok {{ $product->stock }}</small>
                  <div class="d-flex justify-content-between align-items-end mt-auto gap-2">
                    <div>
                      @if ($quote->unitPrice !== $quote->het)
                        <small class="d-block text-body-secondary text-decoration-line-through"><x-rupiah :amount="$quote->het" /></small>
                      @endif
                      <x-rupiah :amount="$quote->unitPrice" class="fw-medium" />
                    </div>
                    <form method="POST" action="{{ route('pos.cart.add') }}">
                      @csrf
                      <input type="hidden" name="product_id" value="{{ $product->id }}" />
                      <button type="submit" class="btn btn-sm btn-primary" @disabled($product->stock < 1)
                        aria-label="Tambah {{ $product->name }}">
                        <i class="icon-base ti tabler-plus"></i>
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            @empty
              <p class="text-center text-body-secondary py-6 mb-0">Produk tidak ditemukan.</p>
            @endforelse
          </div>
        </div>
        @if ($products->hasPages())
          <div class="card-footer">{{ $products->links() }}</div>
        @endif
      </div>
    </div>

    <div class="col-lg-6 col-xl-5">
      <div class="card mb-6">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="form-label mb-0">Pembeli</span>
            @if ($customer)
              <form method="POST" action="{{ route('pos.customer') }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="customer_id" value="" />
                <button type="submit" class="btn btn-sm btn-text-secondary py-0">Ganti ke Umum</button>
              </form>
            @endif
          </div>
          <form method="POST" action="{{ route('pos.customer') }}">
            @csrf
            @method('PATCH')
            <x-combobox name="customer_id" :url="route('search.customers')" :value="$customer?->id"
              :text="$customer?->name ?? ''" placeholder="Umum — ketik nama customer…" autosubmit />
          </form>
          <small class="text-body-secondary">
            {{ $customer ? 'Diskon default '.\App\Support\Percent::format($customer->default_discount_bp).' dari HET' : 'Harga umum: HET − diskon umum produk' }}
          </small>
        </div>
      </div>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Keranjang</h5>
          @if ($lines->isNotEmpty())
            <form method="POST" action="{{ route('pos.cart.clear') }}" data-confirm="Kosongkan keranjang?">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-sm btn-text-danger">Kosongkan</button>
            </form>
          @endif
        </div>

        @if ($lines->isEmpty())
          <div class="card-body text-center text-body-secondary py-8">
            <i class="icon-base ti tabler-shopping-cart icon-32px d-block mx-auto mb-2"></i>
            Keranjang masih kosong.
          </div>
        @else
          <ul class="list-group list-group-flush">
            @foreach ($lines as $line)
              <li class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="fw-medium text-heading">{{ $line->product->name }}</div>
                    <small class="text-body-secondary">
                      HET <x-rupiah :amount="$line->quote->het" />
                      @if ($line->quote->discountBp !== null)
                        − {{ \App\Support\Percent::format($line->quote->discountBp) }}
                      @endif
                      · {{ $line->quote->source->label() }}
                    </small>
                    <div><small><x-rupiah :amount="$line->quote->unitPrice" /> × {{ $line->quantity }}</small></div>
                    @if ($line->quantity > $line->product->stock)
                      <small class="d-block text-danger">Stok hanya {{ $line->product->stock }}</small>
                    @endif
                    @if ($line->needs_approval)
                      @if ($isAdmin)
                        <span class="badge bg-label-warning mt-1">Cek harga</span>
                      @else
                        <small class="d-block text-danger">Harga perlu persetujuan admin</small>
                      @endif
                    @endif
                  </div>
                  <x-rupiah :amount="$line->subtotal" class="fw-medium" />
                </div>

                <form method="POST" action="{{ route('pos.cart.update', $line->product) }}" class="d-flex flex-wrap gap-2 mt-2">
                  @csrf
                  @method('PATCH')
                  <input type="number" name="quantity" value="{{ $line->quantity }}" min="0"
                    class="form-control form-control-sm" style="width: 4.5rem" aria-label="Jumlah"
                    onchange="this.form.requestSubmit()" />
                  <x-discount-select name="discount" :options="$discountOptions" :value="$line->discount"
                    automatic small autosubmit />
                  @if ($isAdmin)
                    <input type="text" inputmode="numeric" name="price" value="{{ $line->manual_price }}"
                      class="form-control form-control-sm" style="width: 7.5rem" placeholder="Harga manual"
                      aria-label="Harga manual" onchange="this.form.requestSubmit()" />
                  @endif
                  <button type="submit" class="btn btn-sm btn-label-secondary">Ubah</button>
                </form>
                <form method="POST" action="{{ route('pos.cart.remove', $line->product) }}" class="mt-1">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-text-danger px-0">
                    <i class="icon-base ti tabler-trash icon-16px me-1"></i>Hapus
                  </button>
                </form>
              </li>
            @endforeach
          </ul>

          <div class="card-body border-top">
            <form method="POST" action="{{ route('pos.rounding') }}" class="mb-4">
              @csrf
              @method('PATCH')
              <input type="hidden" name="rounded" value="{{ $rounded ? 0 : 1 }}" />
              <button type="submit" class="btn btn-sm {{ $rounded ? 'btn-warning' : 'btn-label-warning' }}">
                <i class="icon-base ti tabler-arrow-big-up-lines me-1"></i>
                {{ $rounded ? 'Batalkan pembulatan' : 'Bulatkan ke Rp '.number_format(config('pos.rounding'), 0, ',', '.') }}
              </button>
              @if ($rounded)
                <small class="text-body-secondary ms-2">Harga satuan dibulatkan ke atas.</small>
              @endif
            </form>

            <div class="d-flex justify-content-between align-items-center mb-4">
              <span class="h5 mb-0">Total</span>
              <x-rupiah :amount="$total" class="h4 mb-0 text-primary" />
            </div>

            <form method="POST" action="{{ route('pos.checkout') }}" id="checkout-form" data-total="{{ $total }}">
              @csrf
              <label class="form-label" for="paid">Uang dibayar (Rp)</label>
              <div class="input-group mb-2">
                <input type="text" inputmode="numeric" id="paid" name="paid" value="{{ old('paid') }}" required
                  class="form-control @error('paid') is-invalid @enderror" placeholder="{{ $total }}" />
                <button type="button" class="btn btn-label-secondary" id="exact-amount">Uang pas</button>
              </div>
              <p class="mb-4 text-body-secondary">Kembalian: <span id="change-preview" class="fw-medium text-heading">-</span></p>
              @php($blocked = ! $isAdmin && $lines->contains('needs_approval', true))
              <button type="submit" class="btn btn-primary w-100" @disabled($blocked)>
                <i class="icon-base ti tabler-check me-1"></i> Bayar
              </button>
              @if ($blocked)
                <small class="d-block text-danger mt-2">Ada harga yang perlu persetujuan admin. Ganti diskon atau panggil admin.</small>
              @endif
            </form>
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const form = document.getElementById('checkout-form');
      if (!form) return;

      const total = Number(form.dataset.total);
      const paid = document.getElementById('paid');
      const preview = document.getElementById('change-preview');
      const rupiah = value => 'Rp ' + value.toLocaleString('id-ID');

      const update = () => {
        const amount = Number(paid.value.replace(/\D/g, ''));
        preview.textContent = paid.value === '' ? '-' : amount >= total ? rupiah(amount - total) : 'Uang kurang';
      };

      paid.addEventListener('input', update);
      document.getElementById('exact-amount').addEventListener('click', () => {
        paid.value = total;
        update();
      });
      update();
    });
  </script>
@endpush
