<nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme"
  id="layout-navbar">
  <div class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0 d-xl-none">
    <button type="button" class="nav-item nav-link px-0 me-xl-6 border-0 bg-transparent" aria-label="Buka menu">
      <i class="icon-base ti tabler-menu-2 icon-md" aria-hidden="true"></i>
    </button>
  </div>

  <div class="navbar-nav-right d-flex align-items-center justify-content-end w-100" id="navbar-collapse">
    <div class="navbar-greeting">
      <small class="d-block">Halo,</small>
      <strong>{{ auth()->user()->username }}</strong>
      <small>· {{ auth()->user()->role->label() }}</small>
    </div>
    <ul class="navbar-nav flex-row align-items-center ms-auto">
      <li class="nav-item navbar-dropdown dropdown-user dropdown">
        <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown" role="button"
          aria-label="Akun {{ auth()->user()->username }}">
          <x-avatar :user="auth()->user()" />
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
          <li>
            <div class="dropdown-item mt-0">
              <div class="d-flex align-items-center">
                <div class="flex-shrink-0 me-2"><x-avatar :user="auth()->user()" /></div>
                <div class="flex-grow-1">
                  <h6 class="mb-0">{{ auth()->user()->username }}</h6>
                  <small class="text-body-secondary">{{ auth()->user()->role->label() }}</small>
                </div>
              </div>
            </div>
          </li>
          <li><div class="dropdown-divider my-1 mx-n2"></div></li>
          <li>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="dropdown-item">
                <i class="icon-base ti tabler-power icon-md me-3"></i><span>Keluar</span>
              </button>
            </form>
          </li>
        </ul>
      </li>
    </ul>
  </div>
</nav>
