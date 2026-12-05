@extends('layouts.app')

@section('title', 'Input barang masuk')

@php
  $rows = old('items', [['product_id' => $preselectedProduct?->id, 'quantity' => '', 'het' => $preselectedProduct?->het, 'supplier_discount' => '', 'unit_price' => '']]);
@endphp

@section('content')
  <x-page-header title="Input barang masuk" subtitle="Satu faktur supplier = satu input. Stok dan modal (FIFO) otomatis bertambah." />

  @if (! $hasSuppliers)
    <div class="alert alert-warning">
      Belum ada supplier. <a href="{{ route('suppliers.create') }}">Tambah supplier dulu</a>.
    </div>
  @endif

  <form method="POST" action="{{ route('purchases.store') }}" id="purchase-form" data-ppn-rate="{{ $ppnRate }}">
    @csrf
    <div class="row g-6">
      <div class="col-12">
        <div class="card mb-6">
          <div class="card-body">
            <div class="row">
              <div class="col-md-6">
                <x-combobox name="supplier_id" label="Supplier" :url="route('search.suppliers')"
                  :value="old('supplier_id')" :text="$supplierLabel" placeholder="Ketik nama supplier…" />
              </div>
              <div class="col-md-6">
                <x-input name="invoice_number" label="No. faktur supplier" required />
              </div>
              <div class="col-md-6">
                <x-input name="invoice_date" label="Tanggal faktur" type="date" :value="now()->toDateString()" required />
              </div>
              <div class="col-md-6">
                <x-input name="tax_invoice_number" label="No. faktur pajak (opsional)" />
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <h5 class="card-header">Barang</h5>
          <div class="table-responsive">
            <table class="table tf-stack-xl">
              <thead>
                <tr>
                  <th>Barang</th>
                  <th>Qty</th>
                  <th>HET</th>
                  <th>Diskon supplier</th>
                  <th>Harga beli</th>
                  <th class="text-end">Modal/unit</th>
                  <th class="text-end">Jumlah</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="purchase-rows">
                @foreach ($rows as $index => $row)
                  @include('purchases._row', ['index' => $index, 'row' => $row])
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="card-body">
            <p class="small text-body-secondary">
              Isi <strong>HET + diskon supplier</strong> (boleh koma, mis. 32,5) dan harga beli dihitung otomatis,
              atau kosongkan diskon dan isi harga beli langsung. <strong>Modal/unit</strong> = harga beli tanpa PPN
              (dipakai untuk laba). HET yang berbeda dari data produk akan memperbarui HET produk, sehingga semua stok
              dijual dengan HET baru. Barang yang belum ada di sistem: klik <strong>+ Produk baru</strong> (HET wajib diisi).
            </p>
            <button type="button" class="btn btn-label-primary" id="add-row">
              <i class="icon-base ti tabler-plus me-1"></i> Tambah baris
            </button>
          </div>
        </div>

        <template id="row-template">
          @include('purchases._row', ['index' => '__INDEX__', 'row' => []])
        </template>
      </div>

      <div class="col-lg-5 col-xl-4 ms-auto">
        <div class="card">
          <div class="card-body">
            <x-select name="tax_mode" label="PPN pada faktur" :value="'inclusive'"
              :options="collect($taxModes)->mapWithKeys(fn ($mode) => [$mode->value => $mode->label()])" />

            <dl class="row mb-2">
              <dt class="col-6 fw-normal">DPP</dt>
              <dd class="col-6 text-end" id="sum-dpp">-</dd>
              <dt class="col-6 fw-normal">PPN {{ $ppnRate }}% (hitungan)</dt>
              <dd class="col-6 text-end" id="sum-tax">-</dd>
            </dl>

            <x-input name="tax_amount" label="Nilai PPN di faktur (opsional)" inputmode="numeric"
              help="Isi hanya jika PPN di faktur beda beberapa rupiah dari hitungan sistem." />

            <div class="d-flex justify-content-between align-items-center mb-4">
              <span class="h6 mb-0">Total faktur</span>
              <span class="h5 mb-0 text-primary" id="sum-total">-</span>
            </div>

            @php($credit = old('payment_type') === 'credit')
            <div class="mb-4">
              <span class="form-label d-block">Pembayaran ke supplier</span>
              <div class="d-flex gap-6" role="radiogroup" aria-label="Pembayaran ke supplier">
                <div class="form-check mb-0">
                  <input type="radio" class="form-check-input" name="payment_type" value="paid" id="payment-paid" @checked(! $credit) />
                  <label class="form-check-label" for="payment-paid">Lunas</label>
                </div>
                <div class="form-check mb-0">
                  <input type="radio" class="form-check-input" name="payment_type" value="credit" id="payment-credit" @checked($credit) />
                  <label class="form-check-label" for="payment-credit">Tempo</label>
                </div>
              </div>
            </div>
            <div id="credit-fields" @class(['d-none' => ! $credit])>
              <x-input name="paid_now" label="Dibayar sekarang (Rp)" inputmode="numeric" placeholder="0"
                help="Boleh 0. Sisanya dicatat sebagai utang ke supplier." />
              <x-input name="due_date" label="Jatuh tempo" type="date" />
            </div>

            <x-input name="notes" label="Catatan (opsional)" />

            <button type="submit" class="btn btn-primary w-100">Simpan barang masuk</button>
            <p class="small text-body-secondary mt-3 mb-0">
              Modal per barang = DPP per unit. PPN masukan dicatat terpisah dan tidak menambah modal.
            </p>
          </div>
        </div>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const form = document.getElementById('purchase-form');
      const rows = document.getElementById('purchase-rows');
      const template = document.getElementById('row-template');
      const rate = Number(form.dataset.ppnRate);
      let nextIndex = rows.querySelectorAll('[data-row]').length;

      const digits = value => Number(String(value).replace(/\D/g, '')) || 0;
      const modeSelect = form.querySelector('[name="tax_mode"]');
      let modeTouched = {{ old('tax_mode') ? 'true' : 'false' }};
      modeSelect.addEventListener('change', event => { if (event.isTrusted) modeTouched = true; });

      // "32,5" -> 3250 basis points; null when empty or invalid.
      const basisPoints = value => {
        const match = String(value).trim().match(/^(\d{1,3})(?:[.,](\d{1,2}))?$/);
        return match ? Number(match[1]) * 100 + Number((match[2] || '').padEnd(2, '0')) : null;
      };

      const syncRow = row => {
        const het = digits(row.querySelector('[data-het]').value);
        const bp = basisPoints(row.querySelector('[data-discount]').value);
        const price = row.querySelector('[data-price]');
        const fromHet = bp !== null && het > 0;

        price.readOnly = fromHet;
        if (fromHet) {
          price.value = Math.floor((2 * het * (10000 - bp) + 10000) / 20000);
          if (!modeTouched && modeSelect.value !== 'inclusive') modeSelect.value = 'inclusive';
        }
      };

      // The HET is required when the product has none yet (new product, or never received).
      const requireHet = (row, required) => {
        const het = row.querySelector('[data-het]');
        het.required = required;
        het.placeholder = required ? 'wajib' : '';
      };

      // Picking a product fills in its current HET (still editable for a new pricelist).
      rows.addEventListener('combobox:select', event => {
        const row = event.target.closest('[data-row]');
        row.querySelector('[data-het]').value = event.detail.het ?? '';
        requireHet(row, event.detail.het == null);
        recalc();
      });

      // "+ Produk baru" swaps the product search for SKU + name fields, and back.
      const setNew = (row, isNew) => {
        row.querySelector('[data-new-flag]').value = isNew ? '1' : '0';
        row.querySelector('[data-existing]').classList.toggle('d-none', isNew);
        row.querySelector('[data-new]').classList.toggle('d-none', !isNew);
        row.querySelectorAll('[data-new-input]').forEach(input => { input.required = isNew; if (!isNew) input.value = ''; });
        if (isNew) {
          row.querySelector('[data-combobox-value]').value = '';
          row.querySelector('[data-combobox-input]').value = '';
          row.querySelector('[data-het]').value = '';
          row.querySelector('[data-new-input]').focus();
        }
        requireHet(row, isNew);
        recalc();
      };
      const rupiah = value => 'Rp ' + Math.round(value).toLocaleString('id-ID');

      // A new product in a category with a suggested markup (aftermarket: the shop's own pricelist, about
      // purchase price x 2) gets a "Saran" button that fills the HET, rounded up to Rp 1.000.
      const suggestHet = (row, unit) => {
        const button = row.querySelector('[data-suggest-het]');
        const isNew = row.querySelector('[data-new-flag]').value === '1';
        const option = row.querySelector('[data-new-category]').selectedOptions[0];
        const markup = Number(option?.dataset.markup || 0);
        const het = row.querySelector('[data-het]');
        const show = isNew && markup > 0 && unit > 0 && !row.querySelector('[data-discount]').value;
        button.classList.toggle('d-none', !show);
        if (!show) return;
        const suggestion = Math.ceil(unit * (100 + markup) / 100 / 1000) * 1000;
        button.dataset.value = suggestion;
        button.textContent = 'Saran ' + rupiah(suggestion) + ' (+' + markup + '%)';
        if (digits(het.value) === suggestion) button.classList.add('d-none');
      };
      rows.addEventListener('click', event => {
        const button = event.target.closest('[data-suggest-het]');
        if (!button) return;
        button.closest('[data-row]').querySelector('[data-het]').value = button.dataset.value;
        recalc();
      });
      const roundDiv = (a, b) => Math.floor((2 * a + b) / (2 * b));

      const recalc = () => {
        rows.querySelectorAll('[data-row]').forEach(syncRow);

        const mode = modeSelect.value;
        let gross = 0;
        let dpp = 0;

        rows.querySelectorAll('[data-row]').forEach(row => {
          const unit = digits(row.querySelector('[data-price]').value);
          const line = digits(row.querySelector('[data-qty]').value) * unit;
          const unitCost = mode === 'inclusive' ? roundDiv(unit * 100, 100 + rate) : unit;
          suggestHet(row, unit);
          row.querySelector('[data-unit-cost]').textContent = unit ? rupiah(unitCost) : '-';
          row.querySelector('[data-line-total]').textContent = line ? rupiah(line) : '-';
          gross += line;
          dpp += mode === 'inclusive' ? roundDiv(line * 100, 100 + rate) : line;
        });

        let tax = mode === 'exclusive' ? roundDiv(dpp * rate, 100) : mode === 'inclusive' ? gross - dpp : 0;
        const override = form.querySelector('[name="tax_amount"]').value;
        if (override !== '' && mode !== 'none') tax = digits(override);

        document.getElementById('sum-dpp').textContent = rupiah(dpp);
        document.getElementById('sum-tax').textContent = rupiah(tax);
        document.getElementById('sum-total').textContent = rupiah(dpp + tax);
      };

      document.getElementById('add-row').addEventListener('click', () => {
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex++));
        recalc();
      });

      rows.addEventListener('click', event => {
        const toggle = event.target.closest('[data-new-toggle], [data-existing-toggle]');
        if (toggle) setNew(toggle.closest('[data-row]'), toggle.hasAttribute('data-new-toggle'));
      });
      rows.querySelectorAll('[data-row]').forEach(row => {
        if (row.querySelector('[data-new-flag]').value === '1') row.querySelectorAll('[data-new-input]').forEach(input => { input.required = true; });
      });

      rows.addEventListener('click', event => {
        const button = event.target.closest('[data-remove]');
        if (!button) return;
        if (rows.querySelectorAll('[data-row]').length > 1) button.closest('[data-row]').remove();
        recalc();
      });

      // Tempo: show "paid now" and the due date (typed by the admin, as on the supplier's invoice).
      const creditFields = document.getElementById('credit-fields');
      const dueDate = form.querySelector('[name="due_date"]');
      const syncPayment = () => {
        const credit = form.querySelector('[name="payment_type"]:checked').value === 'credit';
        creditFields.classList.toggle('d-none', !credit);
        dueDate.required = credit;
      };

      form.querySelectorAll('[name="payment_type"]').forEach(input => input.addEventListener('change', syncPayment));
      syncPayment();

      form.addEventListener('input', recalc);
      form.addEventListener('change', recalc);
      recalc();
    });
  </script>
@endpush
