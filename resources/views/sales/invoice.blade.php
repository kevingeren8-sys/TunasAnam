@php
  use App\Support\Rupiah;
  use App\Support\Terbilang;

  $number = fn (int $amount) => number_format($amount, 0, ',', '.');
  $received = $sale->amountReceived();
  $paidOffAt = $sale->paidOffAt();
@endphp
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Invoice {{ $sale->invoice_number }}</title>
  <style>
    /* Continuous form 9,5" x 11" (2-3 ply). Black only, no shading: a dot matrix printer presses every ply at once. */
    @page { size: 9.5in 11in; margin: 0.4in 0.55in; }
    * { box-sizing: border-box; }
    html, body { margin: 0; background: #fff; color: #000; }
    body { font: 11pt/1.35 Arial, Helvetica, sans-serif; }
    .invoice { width: 8.4in; margin: 0 auto; }
    .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 0.3in; border-bottom: 2px solid #000; padding-bottom: 0.1in; }
    .shop { font-size: 15pt; font-weight: 700; }
    .title { font-size: 17pt; font-weight: 700; letter-spacing: 0.08em; text-align: right; }
    .meta { display: flex; justify-content: space-between; gap: 0.3in; margin: 0.12in 0; }
    .meta table td { padding: 0 0.08in 0 0; vertical-align: top; }
    .meta .label { white-space: nowrap; }
    table.items { width: 100%; border-collapse: collapse; }
    table.items th, table.items td { border: 1px solid #000; padding: 0.03in 0.06in; vertical-align: top; }
    table.items th { font-weight: 700; text-align: left; }
    table.items th.num { text-align: right; }
    table.items th.center { text-align: center; }
    table.items tr { page-break-inside: avoid; }
    .num { text-align: right; white-space: nowrap; }
    .center { text-align: center; }
    .totals { display: flex; justify-content: space-between; gap: 0.3in; margin-top: 0.1in; }
    .words { flex: 1; align-self: flex-start; border: 1px solid #000; padding: 0.05in 0.08in; font-style: italic; }
    .sum td { padding: 0.02in 0 0.02in 0.25in; }
    .sum .grand td { font-weight: 700; font-size: 12pt; border-top: 2px solid #000; }
    .status { display: inline-block; border: 2px solid #000; padding: 0.02in 0.12in; font-weight: 700; letter-spacing: 0.06em; margin-top: 0.08in; }
    .signs { display: flex; justify-content: space-between; margin-top: 0.25in; text-align: center; }
    .signs div { width: 2.4in; }
    .signs .line { margin-top: 0.7in; border-top: 1px solid #000; padding-top: 0.03in; }
    .foot { margin-top: 0.15in; font-size: 9pt; display: flex; justify-content: space-between; gap: 0.3in; }
    .toolbar { font: 14px/1.4 system-ui, sans-serif; padding: 12px 16px; background: #f3f3f5; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .toolbar a, .toolbar button { font: inherit; padding: 6px 12px; border: 1px solid #c8c8d0; border-radius: 6px; background: #fff; color: #222; text-decoration: none; cursor: pointer; }
    .toolbar span { color: #555; }
    @media screen { .invoice { margin: 16px; padding: 0.4in 0.55in; width: 9.5in; min-height: 11in; box-shadow: 0 0 0 1px #ddd; } }
    @media print { .toolbar { display: none; } }
  </style>
</head>
<body>
  <div class="toolbar">
    <button type="button" onclick="window.print()">Cetak</button>
    <a href="{{ route('sales.show', $sale) }}">Kembali</a>
    <span>Kertas continuous form 9,5" × 11". Di dialog cetak pilih ukuran kertas itu, skala 100%, tanpa header/footer browser.</span>
  </div>

  <div class="invoice">
    <div class="head">
      <div>
        <div class="shop">{{ $shop['shop_name'] ?: config('app.name') }}</div>
        @if ($shop['address'])
          <div>{{ $shop['address'] }}</div>
        @endif
        @if ($shop['phone'])
          <div>Telp {{ $shop['phone'] }}</div>
        @endif
      </div>
      <div>
        <div class="title">INVOICE</div>
        @if ($sale->isVoided())
          <div class="status">DIBATALKAN</div>
        @endif
      </div>
    </div>

    <div class="meta">
      <table>
        <tr><td class="label">Kepada</td><td>: <strong>{{ $sale->customer?->name ?? 'Umum' }}</strong></td></tr>
        @if ($sale->customer?->address)
          <tr><td class="label">Alamat</td><td>: {!! nl2br(e($sale->customer->address)) !!}</td></tr>
        @endif
        @if ($sale->customer?->phone)
          <tr><td class="label">Telepon</td><td>: {{ $sale->customer->phone }}</td></tr>
        @endif
      </table>
      <table>
        <tr><td class="label">No. invoice</td><td>: {{ $sale->invoice_number }}</td></tr>
        <tr><td class="label">Tanggal</td><td>: {{ $sale->created_at->format('d/m/Y H:i') }}</td></tr>
        <tr><td class="label">Kasir</td><td>: {{ $sale->user->username }}</td></tr>
      </table>
    </div>

    <table class="items">
      <thead>
        <tr>
          <th class="center" style="width: 0.4in">No</th>
          <th style="width: 1.5in">Kode</th>
          <th>Nama barang</th>
          <th class="num" style="width: 0.6in">Qty</th>
          <th class="num" style="width: 1.15in">Harga</th>
          <th class="num" style="width: 1.3in">Jumlah</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($sale->items as $item)
          <tr>
            <td class="center">{{ $loop->iteration }}</td>
            <td>{{ $item->product_sku }}</td>
            <td>{{ $item->product_name }}</td>
            <td class="num">{{ $number($item->quantity) }}</td>
            <td class="num">{{ $number($item->unit_price) }}</td>
            <td class="num">{{ $number($item->subtotal) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <div class="totals">
      <div class="words">Terbilang: {{ Terbilang::rupiah($sale->total) }}</div>
      <div>
        <table class="sum">
          <tr class="grand"><td>Total</td><td class="num">{{ Rupiah::format($sale->total) }}</td></tr>
          @unless ($sale->isVoided())
            <tr><td>Sudah dibayar</td><td class="num">{{ Rupiah::format($received) }}</td></tr>
            @if ($sale->isOutstanding())
              <tr><td><strong>Sisa tagihan</strong></td><td class="num"><strong>{{ Rupiah::format($sale->balance) }}</strong></td></tr>
            @endif
          @endunless
        </table>
        @if ($paidOffAt)
          <div class="status">LUNAS {{ $paidOffAt->format('d/m/Y') }}</div>
        @elseif ($sale->isOutstanding())
          <div class="status">BELUM LUNAS</div>
        @endif
      </div>
    </div>

    <div class="signs">
      <div>Tanda terima<div class="line">( {{ $sale->customer?->name ?? '..........................' }} )</div></div>
      <div>Hormat kami<div class="line">( {{ $shop['shop_name'] ?: config('app.name') }} )</div></div>
    </div>

    <div class="foot">
      <span>Barang sudah diterima dalam keadaan baik dan jumlah sesuai.</span>
      <span>Lembar 1: pembeli · Lembar 2: toko · Lembar 3: arsip</span>
    </div>
  </div>

  @unless (request()->boolean('preview'))
    <script>window.addEventListener('load', () => window.print());</script>
  @endunless
</body>
</html>
