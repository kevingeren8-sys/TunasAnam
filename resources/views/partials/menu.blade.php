@php
  $items = [];

  if (auth()->user()->isAdmin()) {
      $items[] = ['route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'tabler-chart-bar', 'label' => 'Dashboard'];
  }

  $items = [
      ...$items,
      ['header' => 'Transaksi'],
      ['route' => 'pos.index', 'active' => 'pos.*', 'icon' => 'tabler-shopping-cart', 'label' => 'Kasir'],
      ['route' => 'sales.index', 'active' => 'sales.*', 'icon' => 'tabler-receipt', 'label' => auth()->user()->isAdmin() ? 'Penjualan' : 'Penjualan Saya'],
      ['route' => 'receivables.index', 'active' => 'receivables.*', 'icon' => 'tabler-file-dollar', 'label' => 'Piutang'],
      ['header' => 'Barang'],
      ['route' => 'products.index', 'active' => 'products.*', 'icon' => 'tabler-package', 'label' => 'Produk'],
  ];

  if (auth()->user()->isAdmin()) {
      $items[] = ['route' => 'categories.index', 'active' => 'categories.*', 'icon' => 'tabler-category', 'label' => 'Kategori'];
      $items[] = ['route' => 'stock.low', 'active' => 'stock.*', 'icon' => 'tabler-alert-triangle', 'label' => 'Stok menipis'];
      $items[] = ['route' => 'reports.products', 'active' => 'reports.products', 'icon' => 'tabler-chart-arrows-vertical', 'label' => 'Analisis barang'];
      $items[] = ['header' => 'Penjualan'];
      $items[] = ['route' => 'customers.index', 'active' => 'customers.*', 'icon' => 'tabler-address-book', 'label' => 'Customer'];
      $items[] = ['header' => 'Pembelian'];
      $items[] = ['route' => 'purchases.index', 'active' => 'purchases.*', 'icon' => 'tabler-truck-delivery', 'label' => 'Barang Masuk'];
      $items[] = ['route' => 'payables.index', 'active' => 'payables.*', 'icon' => 'tabler-cash-banknote', 'label' => 'Utang Supplier'];
      $items[] = ['route' => 'suppliers.index', 'active' => 'suppliers.*', 'icon' => 'tabler-building-store', 'label' => 'Supplier'];
      $items[] = ['route' => 'reports.input-vat', 'active' => 'reports.input-vat', 'icon' => 'tabler-receipt-tax', 'label' => 'PPN Masukan'];
      $items[] = ['header' => 'Admin'];
      $items[] = ['route' => 'users.index', 'active' => 'users.*', 'icon' => 'tabler-users', 'label' => 'Pengguna'];
  }
@endphp

<aside id="layout-menu" class="layout-menu menu-vertical menu">
  <div class="app-brand demo">
    <a href="{{ route('home') }}" class="app-brand-link">
      <span class="app-brand-logo demo">@include('partials.logo')</span>
      <span class="app-brand-text demo menu-text fw-bold ms-3">{{ config('app.name') }}</span>
    </a>

    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto" role="button">
      <i class="icon-base ti menu-toggle-icon d-none d-xl-block" aria-hidden="true"></i>
      <span class="visually-hidden d-none d-xl-inline">Ciutkan menu</span>
      <i class="icon-base ti tabler-x d-block d-xl-none" aria-hidden="true"></i>
      <span class="visually-hidden d-xl-none">Tutup menu</span>
    </a>
  </div>

  <div class="menu-inner-shadow"></div>

  <ul class="menu-inner py-1">
    @foreach ($items as $item)
      @isset($item['header'])
        <li class="menu-header small"><span class="menu-header-text">{{ $item['header'] }}</span></li>
      @else
        <li class="menu-item {{ request()->routeIs($item['active']) ? 'active' : '' }}">
          <a href="{{ route($item['route']) }}" class="menu-link" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
            <i class="menu-icon icon-base ti {{ $item['icon'] }}" aria-hidden="true"></i>
            <div>{{ $item['label'] }}</div>
          </a>
        </li>
      @endisset
    @endforeach
  </ul>
</aside>
