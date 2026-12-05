{{-- Bottom navigation for phones and tablets; laptops keep the sidebar. "Menu" opens the sidebar. --}}
@php
  $isAdmin = auth()->user()->isAdmin();
  $navItems = array_values(array_filter([
      $isAdmin ? ['route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'tabler-home', 'label' => 'Beranda'] : null,
      ['route' => 'products.index', 'active' => 'products.*', 'icon' => 'tabler-package', 'label' => 'Produk'],
      ['route' => 'pos.index', 'active' => 'pos.*', 'icon' => 'tabler-shopping-cart', 'label' => 'Kasir', 'main' => true],
      ['route' => 'sales.index', 'active' => 'sales.*', 'icon' => 'tabler-receipt', 'label' => 'Penjualan'],
  ]));
@endphp

<nav class="tf-bottom-nav d-xl-none" aria-label="Navigasi utama">
  @foreach ($navItems as $item)
    <a href="{{ route($item['route']) }}" @class(['active' => request()->routeIs($item['active'])])
      @if (request()->routeIs($item['active'])) aria-current="page" @endif>
      @if ($item['main'] ?? false)
        <span class="tf-bottom-nav-main"><i class="icon-base ti {{ $item['icon'] }}" aria-hidden="true"></i></span>
      @else
        <i class="icon-base ti {{ $item['icon'] }}" aria-hidden="true"></i>
      @endif
      <span>{{ $item['label'] }}</span>
    </a>
  @endforeach
  @if ($isAdmin)
    <button type="button" class="layout-menu-toggle">
      <i class="icon-base ti tabler-menu-2" aria-hidden="true"></i>
      <span>Menu</span>
    </button>
  @endif
</nav>
