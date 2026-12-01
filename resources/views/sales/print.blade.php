<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Struk {{ $sale->invoice_number }}</title>
  <style>
    @page { size: {{ $width }}mm auto; margin: 0; }
    * { box-sizing: border-box; }
    html, body { margin: 0; background: #fff; color: #000; }
    body { font: {{ $width === 80 ? '12px' : '11px' }}/1.35 ui-monospace, 'Courier New', monospace; }
    .receipt { width: {{ $width }}mm; padding: 3mm {{ $width === 80 ? '4mm' : '2.5mm' }}; }
    .center { text-align: center; }
    .shop { font-size: 1.25em; font-weight: 700; }
    .muted { font-size: .92em; }
    hr { border: 0; border-top: 1px dashed #000; margin: 2mm 0; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 0; vertical-align: top; }
    .num { text-align: right; white-space: nowrap; }
    .item td { padding-top: 1mm; }
    .total td { font-weight: 700; font-size: 1.1em; padding-top: 1mm; }
    .void { font-weight: 700; border: 1px solid #000; padding: .5mm 2mm; display: inline-block; margin-top: 1mm; }
    .toolbar { font: 14px/1.4 system-ui, sans-serif; padding: 12px 16px; background: #f3f3f5; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .toolbar a, .toolbar button { font: inherit; padding: 6px 12px; border: 1px solid #c8c8d0; border-radius: 6px; background: #fff; color: #222; text-decoration: none; cursor: pointer; }
    .toolbar .active { background: #222; color: #fff; border-color: #222; }
    @media screen { .receipt { margin: 16px; box-shadow: 0 0 0 1px #ddd; } }
    @media print { .toolbar { display: none; } }
  </style>
</head>
<body>
  <div class="toolbar">
    <button type="button" onclick="window.print()">Cetak</button>
    <a href="{{ route('sales.print', [$sale, 'w' => 58]) }}" @class(['active' => $width === 58])>58 mm</a>
    <a href="{{ route('sales.print', [$sale, 'w' => 80]) }}" @class(['active' => $width === 80])>80 mm</a>
    <a href="{{ route('sales.show', $sale) }}">Kembali</a>
  </div>

  <div class="receipt">
    <div class="center">
      <div class="shop">{{ $shop['shop_name'] ?: config('app.name') }}</div>
      @if ($shop['address'])
        <div class="muted">{{ $shop['address'] }}</div>
      @endif
      @if ($shop['phone'])
        <div class="muted">Telp {{ $shop['phone'] }}</div>
      @endif
    </div>
    <hr />
    <table class="muted">
      <tr><td>No</td><td class="num">{{ $sale->invoice_number }}</td></tr>
      <tr><td>Tanggal</td><td class="num">{{ $sale->created_at->format('d/m/Y H:i') }}</td></tr>
      <tr><td>Kasir</td><td class="num">{{ $sale->user->username }}</td></tr>
      <tr><td>Pembeli</td><td class="num">{{ $sale->customer?->name ?? 'Umum' }}</td></tr>
    </table>
    @if ($sale->isVoided())
      <div class="center"><span class="void">DIBATALKAN</span></div>
    @endif
    <hr />
    <table>
      @foreach ($sale->items as $item)
        <tr class="item"><td colspan="2">{{ $item->product_name }}</td></tr>
        <tr>
          <td>{{ $item->quantity }} x {{ number_format($item->unit_price, 0, ',', '.') }}</td>
          <td class="num">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
        </tr>
      @endforeach
    </table>
    <hr />
    <table>
      <tr class="total"><td>Total</td><td class="num">{{ \App\Support\Rupiah::format($sale->total) }}</td></tr>
      @if ($sale->wasOnCredit())
        <tr><td>Sudah dibayar</td><td class="num">{{ \App\Support\Rupiah::format($sale->amountReceived()) }}</td></tr>
      @else
        <tr><td>Dibayar</td><td class="num">{{ \App\Support\Rupiah::format($sale->paid) }}</td></tr>
        <tr><td>Kembalian</td><td class="num">{{ \App\Support\Rupiah::format($sale->change) }}</td></tr>
      @endif
      @if ($sale->isOutstanding())
        <tr class="total"><td>Sisa tagihan</td><td class="num">{{ \App\Support\Rupiah::format($sale->balance) }}</td></tr>
      @endif
    </table>
    <hr />
    <div class="center muted">{{ $shop['footer'] }}</div>
  </div>

  @unless (request()->boolean('preview'))
    <script>window.addEventListener('load', () => window.print());</script>
  @endunless
</body>
</html>
