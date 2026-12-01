<!DOCTYPE html>
<html lang="id" class="layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr" data-skin="default"
  data-bs-theme="light" data-assets-path="{{ asset('assets') }}/" data-base-url="{{ url('/') }}"
  data-framework="laravel" data-template="vertical-menu-template">

<head>
  @include('partials.head')
</head>

<body>
  <div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
      @include('partials.menu')

      <div class="layout-page">
        @include('partials.navbar')

        <div class="content-wrapper">
          <div class="container-xxl flex-grow-1 container-p-y">
            <x-alerts />
            @yield('content')
          </div>

          <footer class="content-footer footer bg-footer-theme">
            <div class="container-xxl">
              <div class="footer-container d-flex align-items-center justify-content-between py-4">
                <div class="text-body">© {{ date('Y') }} {{ config('app.name') }}</div>
              </div>
            </div>
          </footer>
          <div class="content-backdrop fade"></div>
        </div>
      </div>
    </div>

    @include('partials.bottom-nav')

    <div class="layout-overlay layout-menu-toggle"></div>
    <div class="drag-target"></div>
  </div>

  @include('partials.scripts')
</body>

</html>
