{{-- One invoice line: an existing product, or a new one ("+ Produk baru"). $index may be "__INDEX__" for the JS template. --}}
@php
  $productId = $row['product_id'] ?? null;
  $isNew = in_array($row['new'] ?? false, [true, 1, '1'], true);
  $needsHet = $isNew || in_array($productId, $productsWithoutHet ?? []);
  $error = fn (string $field) => 'items.'.$index.'.'.$field;
@endphp
<tr data-row>
  <td style="min-width: 15rem" class="tf-stack-full pe-5 pe-xl-0" data-label="Barang">
    <input type="hidden" name="items[{{ $index }}][new]" value="{{ $isNew ? 1 : 0 }}" data-new-flag />
    <div data-existing @class(['d-none' => $isNew])>
      <x-combobox name="items[{{ $index }}][product_id]" :url="route('search.products')" :value="$isNew ? null : $productId"
        :text="! $isNew && $productId ? ($productLabels[$productId] ?? '') : ''" placeholder="SKU atau nama barang…" />
      <button type="button" class="btn btn-link btn-sm px-0" data-new-toggle>+ Produk baru</button>
    </div>
    <div data-new @class(['d-none' => ! $isNew])>
      <div class="d-flex gap-2">
        <input type="text" name="items[{{ $index }}][new_sku]" value="{{ $row['new_sku'] ?? '' }}" placeholder="SKU"
          class="form-control @error($error('new_sku')) is-invalid @enderror" style="max-width: 9rem" aria-label="SKU produk baru" data-new-input />
        <input type="text" name="items[{{ $index }}][new_name]" value="{{ $row['new_name'] ?? '' }}" placeholder="Nama produk baru"
          class="form-control @error($error('new_name')) is-invalid @enderror" aria-label="Nama produk baru" data-new-input />
      </div>
      <select name="items[{{ $index }}][new_category_id]" class="form-select form-select-sm mt-2 @error($error('new_category_id')) is-invalid @enderror"
        aria-label="Kategori produk baru" data-new-category>
        @foreach ($categories as $category)
          <option value="{{ $category->id }}" data-markup="{{ $category->suggested_markup_pct }}"
            @selected((string) ($row['new_category_id'] ?? $categories->first()->id) === (string) $category->id)>{{ $category->name }}</option>
        @endforeach
      </select>
      @error($error('new_sku'))
        <div class="invalid-feedback d-block">{{ $message }}</div>
      @enderror
      @error($error('new_name'))
        <div class="invalid-feedback d-block">{{ $message }}</div>
      @enderror
      <button type="button" class="btn btn-link btn-sm px-0" data-existing-toggle>Pilih produk yang sudah ada</button>
    </div>
  </td>
  <td data-label="Qty">
    <input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $row['quantity'] ?? '' }}"
      class="form-control @error($error('quantity')) is-invalid @enderror" style="min-width: 5rem" data-qty aria-label="Qty" />
    @error($error('quantity'))
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </td>
  <td data-label="HET">
    <input type="text" inputmode="numeric" name="items[{{ $index }}][het]" value="{{ $row['het'] ?? '' }}"
      class="form-control @error($error('het')) is-invalid @enderror" style="min-width: 7rem" data-het aria-label="HET"
      @if ($needsHet) required placeholder="wajib" @endif />
    @error($error('het'))
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    <button type="button" class="btn btn-link btn-sm px-0 d-none text-nowrap" data-suggest-het></button>
  </td>
  <td data-label="Diskon supplier">
    <div class="input-group @error($error('supplier_discount')) has-validation @enderror" style="min-width: 6.5rem">
      <input type="text" inputmode="decimal" name="items[{{ $index }}][supplier_discount]" value="{{ $row['supplier_discount'] ?? '' }}"
        class="form-control @error($error('supplier_discount')) is-invalid @enderror" data-discount aria-label="Diskon supplier" placeholder="-" />
      <span class="input-group-text">%</span>
    </div>
    @error($error('supplier_discount'))
      <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
  </td>
  <td data-label="Harga beli">
    <input type="text" inputmode="numeric" name="items[{{ $index }}][unit_price]" value="{{ $row['unit_price'] ?? '' }}"
      class="form-control @error($error('unit_price')) is-invalid @enderror" style="min-width: 7rem" data-price aria-label="Harga beli" />
    @error($error('unit_price'))
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </td>
  <td class="text-end text-nowrap align-middle" data-label="Modal/unit" data-unit-cost>-</td>
  <td class="text-end text-nowrap align-middle" data-label="Jumlah" data-line-total>-</td>
  <td class="text-end tf-stack-corner">
    <button type="button" class="btn btn-icon btn-text-danger" data-remove aria-label="Hapus baris">
      <i class="icon-base ti tabler-trash"></i>
    </button>
  </td>
</tr>
