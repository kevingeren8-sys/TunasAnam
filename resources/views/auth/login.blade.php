@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
  <div class="container-xxl">
    <div class="authentication-wrapper authentication-basic container-p-y">
      <div class="authentication-inner py-6">
        <div class="card">
          <div class="card-body">
            <div class="app-brand justify-content-center mb-6">
              <span class="app-brand-link">
                <span class="app-brand-logo demo">@include('partials.logo')</span>
                <span class="app-brand-text demo text-heading fw-bold">{{ config('app.name') }}</span>
              </span>
            </div>
            <h4 class="mb-1">Selamat datang 👋</h4>
            <p class="mb-6">Masuk untuk mulai berjualan.</p>

            <form class="mb-4" action="{{ route('login.store') }}" method="POST">
              @csrf
              <x-input name="username" label="Username" autofocus autocomplete="username" autocapitalize="none" required />

              <div class="mb-6 form-password-toggle">
                <label class="form-label" for="password">Password</label>
                <div class="input-group input-group-merge">
                  <input type="password" id="password" class="form-control" name="password" required
                    autocomplete="current-password" placeholder="••••••••" />
                  <span class="input-group-text cursor-pointer"><i class="icon-base ti tabler-eye-off"></i></span>
                </div>
              </div>

              <div class="my-6">
                <div class="form-check mb-0 ms-2">
                  <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" />
                  <label class="form-check-label" for="remember">Ingat saya</label>
                </div>
              </div>

              <button class="btn btn-primary d-grid w-100" type="submit">Masuk</button>
            </form>

            <p class="text-center text-body-secondary small mb-0">Belum punya akun? Minta admin untuk membuatkannya.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
