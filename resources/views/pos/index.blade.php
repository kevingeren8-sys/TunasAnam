@extends('layouts.app')

@section('title', 'Kasir')

@php
  $isAdmin = auth()->user()->isAdmin();
@endphp

@section('content')
  <div class="row g-6 tf-till">
    <div class="col-lg-6 col-xl-7">
      <div class="card h-100">
        <div class="card-header">
          <form method="GET" class="d-flex flex-wrap gap-2" role="search">
            {{-- Focused by the script below on laptops only: on a phone it would pop the keyboard after every "+". --}}
            <input type="search" name="q" value="{{ $search }}" class="form-control flex-grow-1 w-auto" placeholder="Cari nama atau SKU…" id="till-search" />
            <select name="category_id" class="form-select w-auto" aria-label="Kategori" onchange="this.form.requestSubmit()">
              <option value="">Semua kategori</option>
              @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request()->integer('category_id') === $category->id)>{{ $category->name }}</option>
              @endforeach
            </select>
            <button class="btn btn-label-primary" type="submit">Cari</button>
          </form>
        </div>
        <div class="card-body">
          <div class="row g-4">
            @forelse ($products as $product)
              @php
                $quote = $gridPrices[$product->id];
                $quantityInCart = $inCart->get($product->id);
              @endphp
              <div class="col-sm-6 col-xxl-4">
                <div @class(['product-tile h-100 d-flex flex-column', 'in-cart' => $quantityInCart])>
                  {{-- Wraps: on a narrow tile the badge drops under a long name instead of pushing out of the tile. --}}
                  <div class="d-flex flex-wrap justify-content-between align-items-start column-gap-2 row-gap-1">
                    <span class="fw-medium text-heading text-break">{{ $product->name }}</span>
                    @if ($quantityInCart)
                      <span class="badge badge-mint text-nowrap">{{ $quantityInCart }} di keranjang</span>
                    @endif
                  </div>
                  <small class="text-body-secondary mb-2">{{ $product->sku }} · {{ $product->category->name }} · stok {{ $product->stock }}</small>
                  <div class="d-flex justify-content-between align-items-end mt-auto gap-2">
                    <div>
                      @if ($quote->unitPrice !== $quote->het)
                        <small class="d-block text-body-secondary text-decoration-line-through"><x-rupiah :amount="$quote->het" /></small>
                      @endif
                      <x-rupiah :amount="$quote->unitPrice" class="fw-bold text-primary" />
                    </div>
                    <form method="POST" action="{{ route('pos.cart.add') }}" data-keep-scroll>
                      @csrf
                      <input type="hidden" name="product_id" value="{{ $product->id }}" />
                      <button type="submit" class="btn btn-accent btn-round" @disabled($product->stock < 1)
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
            {{ $customer ? 'Diskon: '.$customer->discountSummary() : 'Harga umum. Oli dan aki: harga nett.' }}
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
                      @if ($line->product->category->isNet())
                        Nett <x-rupiah :amount="$line->quote->het" />
                      @else
                        HET <x-rupiah :amount="$line->quote->het" />
                        @if ($line->quote->cut !== null)
                          − <x-rupiah :amount="$line->quote->cut" />
                        @elseif ($line->quote->discountBp)
                          − {{ \App\Support\Percent::format($line->quote->discountBp) }}
                        @endif
                      @endif
                      · {{ $line->quote->source->label() }}
                    </small>
                    <div><small><x-rupiah :amount="$line->quote->unitPrice" /> × {{ $line->quantity }}</small></div>
                    @if ($line->previous_price !== null)
                      @php($change = $line->quote->unitPrice <=> $line->previous_price)
                      <small @class(['d-block', 'text-body-secondary' => $change === 0, 'text-danger' => $change > 0, 'text-success' => $change < 0])>
                        Sebelumnya <x-rupiah :amount="$line->previous_price" />
                        @if ($line->previous_at)
                          ({{ $line->previous_at->format('d/m/y') }})
                        @endif
                        @if ($change > 0)
                          <i class="icon-base ti tabler-arrow-up icon-14px"></i> naik
                        @elseif ($change < 0)
                          <i class="icon-base ti tabler-arrow-down icon-14px"></i> turun
                        @endif
                      </small>
                    @endif
                    @if ($isAdmin && $line->purchase_price !== null)
                      @php($margin = $line->quote->unitPrice - $line->purchase_price)
                      <small @class(['d-block', 'text-body-secondary' => $margin >= 0, 'text-danger' => $margin < 0])>
                        Modal <x-rupiah :amount="$line->purchase_price" />/unit · selisih <x-rupiah :amount="$margin" />/unit
                      </small>
                    @endif
                    @php($leftAfterSale = $line->product->stock - $line->quantity)
                    <small @class(['d-block', 'text-body-secondary' => $leftAfterSale > 0, 'text-warning fw-medium' => $leftAfterSale === 0, 'text-danger fw-medium' => $leftAfterSale < 0])>
                      @if ($leftAfterSale < 0)
                        Stok hanya {{ $line->product->stock }} (kurang {{ -$leftAfterSale }})
                      @else
                        Stok {{ $line->product->stock }} · sisa {{ $leftAfterSale }} setelah terjual{{ $leftAfterSale === 0 ? ' (habis)' : '' }}
                      @endif
                    </small>
                    @if ($line->needs_approval)
                      @if ($isAdmin)
                        <span class="badge bg-label-danger mt-1">Cek harga</span>
                      @else
                        <small class="d-block text-danger">Harga perlu persetujuan admin</small>
                      @endif
                    @endif
                  </div>
                  <x-rupiah :amount="$line->subtotal" class="fw-medium" />
                </div>

                <form method="POST" action="{{ route('pos.cart.update', $line->product) }}" class="d-flex flex-wrap gap-2 mt-2" data-keep-scroll>
                  @csrf
                  @method('PATCH')
                  <input type="number" name="quantity" value="{{ $line->quantity }}" min="0"
                    class="form-control form-control-sm" style="width: 4.5rem" aria-label="Jumlah"
                    onchange="this.form.requestSubmit()" />
                  @if ($isAdmin)
                    @if ($line->discount_options !== [])
                      <x-discount-select name="discount" :options="$line->discount_options" :value="$line->discount"
                        automatic small autosubmit />
                    @endif
                    <input type="text" inputmode="numeric" name="price" value="{{ $line->manual_price }}"
                      class="form-control form-control-sm" style="width: 7.5rem" placeholder="Harga khusus"
                      aria-label="Harga khusus" onchange="this.form.requestSubmit()" />
                  @endif
                  <button type="submit" class="btn btn-sm btn-label-primary">Ubah</button>
                </form>
                <form method="POST" action="{{ route('pos.cart.remove', $line->product) }}" class="mt-1" data-keep-scroll>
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
            <form method="POST" action="{{ route('pos.rounding') }}" class="mb-4" data-keep-scroll>
              @csrf
              @method('PATCH')
              <input type="hidden" name="rounded" value="{{ $rounded ? 0 : 1 }}" />
              <button type="submit" @class(['chip', 'active' => $rounded])>
                <i class="icon-base ti tabler-arrow-big-up-lines me-1"></i>
                {{ $rounded ? 'Batalkan pembulatan' : 'Bulatkan ke Rp '.number_format(config('pos.rounding'), 0, ',', '.') }}
              </button>
              @if ($rounded)
                <small class="text-body-secondary ms-2">Harga satuan dibulatkan ke atas.</small>
              @endif
            </form>

            <div class="card-hero rounded-4 p-4 mb-4">
              <div class="hero-label small">Total · {{ $lines->count() }} barang</div>
              <x-rupiah :amount="$total" class="h3 mb-0 hero-figure" />
              <div class="hero-rule mt-3"></div>
            </div>

            <form method="POST" action="{{ route('pos.checkout') }}" id="checkout-form" data-total="{{ $total }}">
              @csrf
              <label class="form-label" for="paid">Uang dibayar (Rp)</label>
              <div class="input-group mb-2">
                <input type="text" inputmode="numeric" id="paid" name="paid" value="{{ old('paid') }}" required
                  class="form-control @error('paid') is-invalid @enderror" placeholder="{{ number_format($total, 0, ',', '.') }}" />
                <button type="button" class="btn btn-label-secondary" id="exact-amount">Uang pas</button>
              </div>
              <p class="mb-4 text-body-secondary"><span id="change-label">Kembalian</span>: <span id="change-preview" class="fw-medium text-heading">-</span></p>
              @if ($customer)
                <div class="form-check mb-4">
                  <input class="form-check-input" type="checkbox" name="credit" value="1" id="credit" @checked(old('credit')) />
                  <label class="form-check-label" for="credit">Bayar sebagian / tempo</label>
                  <div class="form-text">Sisa yang belum dibayar jadi piutang {{ $customer->name }}.</div>
                </div>
              @endif
              @php($blocked = ! $isAdmin && $lines->contains('needs_approval', true))
              <button type="submit" class="btn btn-accent btn-lg w-100" @disabled($blocked)>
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

  @if ($lines->isNotEmpty())
    {{-- Phones: the total stays in view above the bottom navigation; "Bayar" jumps to the payment form. --}}
    <div class="tf-sticky-total d-xl-none mt-6" id="sticky-total">
      <div class="card-hero rounded-4 px-4 py-3 d-flex justify-content-between align-items-center shadow-lg">
        <div>
          <div class="hero-label small">{{ $lines->count() }} barang di keranjang</div>
          <x-rupiah :amount="$total" class="h5 mb-0 hero-figure" />
        </div>
        <a href="#checkout-form" class="btn btn-accent" onclick="setTimeout(() => document.getElementById('paid')?.focus(), 300)">Bayar</a>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
  <script>
    // Adding, changing or removing a cart line reloads the page: come back to the same spot instead of the top.
    const scrollKey = 'till-scroll';
    document.addEventListener('submit', event => {
      if (event.target.matches('[data-keep-scroll]')) sessionStorage.setItem(scrollKey, String(window.scrollY));
    });

    document.addEventListener('DOMContentLoaded', () => {
      const savedScroll = sessionStorage.getItem(scrollKey);
      sessionStorage.removeItem(scrollKey);
      if (savedScroll !== null) window.scrollTo(0, Number(savedScroll));
      if (window.matchMedia('(pointer: fine)').matches) {
        document.getElementById('till-search')?.focus({ preventScroll: true });
      }

      const form = document.getElementById('checkout-form');
      if (!form) return;

      // Phones: hide the floating total once the real payment form is on screen.
      const stickyTotal = document.getElementById('sticky-total');
      if (stickyTotal && 'IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => stickyTotal.classList.toggle('invisible', entry.isIntersecting))
          .observe(form);
      }

      const total = Number(form.dataset.total);
      const paid = document.getElementById('paid');
      const preview = document.getElementById('change-preview');
      const rupiah = value => 'Rp ' + value.toLocaleString('id-ID');

      const credit = document.getElementById('credit');
      const label = document.getElementById('change-label');

      const update = () => {
        const amount = Number(paid.value.replace(/\D/g, ''));
        const onCredit = credit?.checked && amount < total;
        paid.required = !credit?.checked;
        label.textContent = onCredit ? 'Sisa jadi piutang' : 'Kembalian';
        preview.textContent = onCredit
          ? rupiah(total - amount)
          : paid.value === '' ? '-' : amount >= total ? rupiah(amount - total) : 'Uang kurang';
      };

      paid.addEventListener('input', update);
      credit?.addEventListener('change', update);
      document.getElementById('exact-amount').addEventListener('click', () => {
        paid.value = total;
        update();
      });
      update();
    });
  </script>
@endpush
