<x-input name="name" label="Nama customer" :value="$customer?->name" required placeholder="mis. Bengkel Jaya Motor" />
<x-input name="phone" label="Telepon (opsional)" :value="$customer?->phone" />
<div class="mb-4">
  <label class="form-label" for="address">Alamat (opsional)</label>
  <textarea id="address" name="address" rows="2" class="form-control @error('address') is-invalid @enderror"
    placeholder="Untuk invoice kiriman luar kota">{{ old('address', $customer?->address) }}</textarea>
  @error('address')
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
</div>

<div class="mb-2">
  <span class="form-label d-block mb-1">Diskon per kategori (dari HET)</span>
  <p class="small text-body-secondary mb-3">
    Dipakai otomatis di kasir untuk barang yang belum pernah dibeli customer ini. "Tanpa diskon" berarti harga umum.
    Kategori harga nett ({{ $categories->filter->isNet()->pluck('name')->implode(', ') ?: '-' }}) tidak memakai diskon.
  </p>
</div>
<div class="row">
  @foreach ($categories->reject->isNet() as $category)
    <div class="col-sm-6">
      <x-discount-select :name="'discount_'.$category->id" :label="$category->name" :options="$category->customerDiscountOptions()"
        automatic empty-label="Tanpa diskon"
        :value="$customer ? $customer->discountFor($category) : ($category->customerDiscountOptions()[0] ?? null)" />
    </div>
  @endforeach
</div>

<x-input name="notes" label="Catatan (opsional)" :value="$customer?->notes" />
