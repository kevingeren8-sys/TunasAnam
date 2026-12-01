@php
  use App\Support\Percent;

  $discountText = $category ? collect($category->customer_discounts)->map(fn ($bp) => Percent::number((int) $bp))->implode(' / ') : '';
@endphp
<x-input name="name" label="Nama kategori" :value="$category?->name" required placeholder="mis. Genuine" />
<x-select name="pricing" label="Jenis harga" :value="$category?->pricing->value ?? 'het_discount'"
  :options="collect($pricings)->mapWithKeys(fn ($pricing) => [$pricing->value => $pricing->label()])" />
<p class="small text-body-secondary mt-n2">
  <strong>HET − diskon</strong>: harga dari HET/pricelist dikurangi diskon pembeli.
  <strong>Harga nett</strong>: satu harga untuk semua pembeli (oli, aki); tanpa diskon otomatis, nego dibuat admin di kasir.
</p>
<x-input name="customer_discounts" label="Pilihan diskon customer (%)" :value="$discountText" placeholder="40 / 42 / 45"
  help="Pisahkan dengan garis miring. Muncul di form customer dan di kasir (admin). Tidak dipakai untuk harga nett." />
<x-input name="suggested_markup_pct" label="Saran untung pricelist (%, opsional)" type="number" min="1" :value="$category?->suggested_markup_pct"
  help="Untuk pricelist buatan sendiri (aftermarket): di Barang Masuk, produk baru dapat saran HET = harga beli + persen ini (100 = 2× harga beli)." />
