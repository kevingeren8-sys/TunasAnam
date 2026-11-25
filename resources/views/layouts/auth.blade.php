<!DOCTYPE html>
<html lang="id" class="customizer-hide" dir="ltr" data-skin="default" data-bs-theme="light"
  data-assets-path="{{ asset('assets') }}/" data-base-url="{{ url('/') }}" data-framework="laravel"
  data-template="vertical-menu-template">

<head>
  @include('partials.head')
  @vite(['resources/assets/vendor/scss/pages/page-auth.scss'])
</head>

<body>
  @yield('content')
  @include('partials.scripts')
</body>

</html>
