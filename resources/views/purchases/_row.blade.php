{{-- One invoice line. $index may be the literal "__INDEX__" for the JS template. --}}
@php($productId = $row['product_id'] ?? null)
<tr data-row>
  <td style="min-width: 18rem">
    <x-combobox name="items[{{ $index }}][product_id]" :url="route('search.products')" :value="$productId"
      :text="$productId ? ($productLabels[$productId] ?? '') : ''" placeholder="Ketik SKU atau nama barang…" />
  </td>
  <td>
    <input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $row['quantity'] ?? '' }}"
      class="form-control" style="min-width: 5rem" data-qty aria-label="Qty" />
  </td>
  <td>
    <input type="text" inputmode="numeric" name="items[{{ $index }}][het]" value="{{ $row['het'] ?? '' }}"
      class="form-control" style="min-width: 7.5rem" data-het aria-label="HET" />
  </td>
  <td>
    <div class="input-group" style="min-width: 6.5rem">
      <input type="text" inputmode="decimal" name="items[{{ $index }}][supplier_discount]" value="{{ $row['supplier_discount'] ?? '' }}"
        class="form-control" data-discount aria-label="Diskon supplier" placeholder="-" />
      <span class="input-group-text">%</span>
    </div>
  </td>
  <td>
    <input type="text" inputmode="numeric" name="items[{{ $index }}][unit_price]" value="{{ $row['unit_price'] ?? '' }}"
      class="form-control" style="min-width: 7.5rem" data-price aria-label="Harga beli" />
  </td>
  <td class="text-end text-nowrap align-middle" data-unit-cost>-</td>
  <td class="text-end text-nowrap align-middle" data-line-total>-</td>
  <td class="text-end">
    <button type="button" class="btn btn-icon btn-text-danger" data-remove aria-label="Hapus baris">
      <i class="icon-base ti tabler-trash"></i>
    </button>
  </td>
</tr>
