@extends('layouts.app')

@section('title', $product->name)

@section('content')
  <x-page-header :title="$product->name" :subtitle="'SKU '.$product->sku">
    <a href="{{ route('products.edit', $product) }}" class="btn btn-label-secondary">
      <i class="icon-base ti tabler-pencil me-1"></i> Ubah
    </a>
    <a href="{{ route('products.adjust.create', $product) }}" class="btn btn-label-warning">
      <i class="icon-base ti tabler-adjustments me-1"></i> Penyesuaian stok
    </a>
    <a href="{{ route('purchases.create', ['product_id' => $product->id]) }}" class="btn btn-primary">
      <i class="icon-base ti tabler-truck-delivery me-1"></i> Barang masuk
    </a>
  </x-page-header>

  <div class="row g-6 mb-6">
    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <p class="mb-1 text-body-secondary">{{ $product->category->isNet() ? 'Harga nett' : 'HET / pricelist' }} · <span class="badge bg-label-secondary">{{ $product->category->name }}</span></p>
          @if ($product->het === null)
            <h4 class="mb-1"><span class="badge bg-label-warning">Belum diisi</span></h4>
            <p class="small text-body-secondary mb-4">Terisi dari Barang Masuk pertama. Sebelum itu produk belum bisa dijual.</p>
          @else
            <h4 class="mb-4"><x-rupiah :amount="$product->het" /></h4>
          @endif
          <p class="mb-1 text-body-secondary">Stok saat ini</p>
          <h4 class="mb-0">
            {{ $product->stock }}
            @if ($product->isLowOnStock())
              <span class="badge bg-label-danger align-middle ms-1">Menipis</span>
            @endif
          </h4>
          <p class="small text-body-secondary mb-0 mt-1">Stok minimum: {{ $product->min_stock ?? 'tidak dipantau' }}</p>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <h6 class="mb-3">Pembelian terakhir</h6>
          @if ($lastPurchase)
            <dl class="row mb-0 small">
              <dt class="col-6 fw-normal text-body-secondary">Supplier</dt>
              <dd class="col-6 text-end">{{ $lastPurchase->purchase->supplier->name }}</dd>
              <dt class="col-6 fw-normal text-body-secondary">Tanggal</dt>
              <dd class="col-6 text-end">{{ $lastPurchase->purchase->invoice_date->format('d/m/Y') }}</dd>
              @if ($lastPurchase->supplier_discount_bp !== null)
                <dt class="col-6 fw-normal text-body-secondary">HET − diskon supplier</dt>
                <dd class="col-6 text-end"><x-rupiah :amount="$lastPurchase->het" /> − {{ \App\Support\Percent::format($lastPurchase->supplier_discount_bp) }}</dd>
              @endif
              <dt class="col-6 fw-normal text-body-secondary">Harga beli</dt>
              <dd class="col-6 text-end"><x-rupiah :amount="$lastPurchase->unit_price" /></dd>
              <dt class="col-6 fw-normal text-body-secondary">Modal (tanpa PPN)</dt>
              <dd class="col-6 text-end fw-medium"><x-rupiah :amount="$lastPurchase->unit_cost" /></dd>
            </dl>
          @else
            <p class="text-body-secondary small mb-0">Belum ada barang masuk untuk produk ini.</p>
          @endif
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <h6 class="mb-1">Harga jual umum</h6>
          @if ($product->category->isNet())
            <p class="small text-body-secondary mb-3">Kategori {{ $product->category->name }} memakai harga nett: sama untuk semua pembeli. Harga khusus (nego) dibuat admin di kasir.</p>
            <p class="mb-0">Harga nett:
              @if ($product->het === null)
                <span class="text-body-secondary">belum diisi</span>
              @else
                <x-rupiah :amount="$product->het" class="fw-medium" />
              @endif
            </p>
            <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-label-secondary mt-3">Ubah harga nett</a>
          @else
          @php
            $mode = old('mode', $product->general_price_cut !== null ? 'cut' : ($product->general_discount_bp === 0 ? 'list' : 'discount'));
          @endphp
          <p class="small text-body-secondary mb-3">Untuk pembeli umum. Diskon customer diatur per kategori di menu Customer.</p>
          <form method="POST" action="{{ route('products.selling-price.update', $product) }}" data-price-mode>
            @csrf
            @method('PUT')
            <div class="d-flex flex-wrap gap-4 mb-3" role="radiogroup" aria-label="Cara menentukan harga umum">
              @foreach (['list' => 'Pricelist (HET)', 'discount' => 'Diskon %', 'cut' => 'Potong Rp'] as $value => $text)
                <div class="form-check mb-0">
                  <input type="radio" class="form-check-input" name="mode" value="{{ $value }}" id="mode-{{ $value }}" @checked($mode === $value) />
                  <label class="form-check-label" for="mode-{{ $value }}">{{ $text }}</label>
                </div>
              @endforeach
            </div>
            <div data-mode-field="discount" @class(['d-none' => $mode !== 'discount'])>
              <x-discount-select name="general_discount_bp" label="Diskon dari HET" :options="$product->category->generalDiscountOptions()"
                :value="$product->general_discount_bp ?: null" />
            </div>
            <div data-mode-field="cut" @class(['d-none' => $mode !== 'cut'])>
              <x-input name="general_price_cut" label="Potongan dari HET (Rp)" inputmode="numeric" :value="$product->general_price_cut" placeholder="10.000" />
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span>Harga umum:
                @if ($product->het === null)
                  <span class="text-body-secondary">-</span>
                @else
                  <x-rupiah :amount="$product->generalPrice()" class="fw-medium" />
                @endif
              </span>
              <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
            </div>
          </form>
          @endif
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-6">
    <h5 class="card-header">Stok per batch (FIFO)</h5>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Masuk</th>
            <th>Asal</th>
            <th class="text-end">Modal/unit</th>
            <th class="text-end">Qty masuk</th>
            <th class="text-end">Sisa</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($batches as $batch)
            <tr>
              <td class="text-nowrap">{{ $batch->received_at->format('d/m/Y H:i') }}</td>
              <td>
                {{ $batch->source->label() }}
                @if ($batch->purchaseItem)
                  · <a href="{{ route('purchases.show', $batch->purchaseItem->purchase) }}">{{ $batch->purchaseItem->purchase->invoice_number }}</a>
                  <span class="text-body-secondary">({{ $batch->purchaseItem->purchase->supplier->name }})</span>
                @endif
              </td>
              <td class="text-end"><x-rupiah :amount="$batch->unit_cost" /></td>
              <td class="text-end">{{ $batch->quantity }}</td>
              <td class="text-end fw-medium">{{ $batch->remaining }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-body-secondary py-6">Stok kosong.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h5 class="card-header">Riwayat stok</h5>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Jenis</th>
            <th class="text-end">Jumlah</th>
            <th class="text-end">Stok akhir</th>
            <th>Keterangan</th>
            <th>Oleh</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($movements as $movement)
            <tr>
              <td class="text-nowrap">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
              <td>{{ $movement->type->label() }}</td>
              <td class="text-end fw-medium {{ $movement->quantity > 0 ? 'text-success' : 'text-danger' }}">
                {{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}
              </td>
              <td class="text-end">{{ $movement->stock_after }}</td>
              <td>
                @if ($movement->purchase)
                  <a href="{{ route('purchases.show', $movement->purchase) }}">{{ $movement->purchase->invoice_number }}</a>
                @endif
                @if ($movement->sale)
                  <a href="{{ route('sales.show', $movement->sale) }}">{{ $movement->sale->invoice_number }}</a>
                @endif
                {{ $movement->reason?->label() }}
                @if ($movement->note)
                  <span class="text-body-secondary">{{ $movement->note }}</span>
                @endif
              </td>
              <td>{{ $movement->user->username }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-body-secondary py-6">Belum ada pergerakan stok.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($movements->hasPages())
      <div class="card-footer">{{ $movements->links() }}</div>
    @endif
  </div>
@endsection

@push('scripts')
  <script>
    // "Harga jual umum": show only the field of the chosen way (pricelist, discount %, Rupiah cut).
    document.querySelectorAll('[data-price-mode]').forEach(form => {
      const sync = () => {
        const mode = form.querySelector('[name="mode"]:checked')?.value;
        form.querySelectorAll('[data-mode-field]').forEach(field => field.classList.toggle('d-none', field.dataset.modeField !== mode));
      };
      form.addEventListener('change', sync);
      sync();
    });
  </script>
@endpush
