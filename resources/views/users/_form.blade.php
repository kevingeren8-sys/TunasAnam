@php
  $roleOptions = collect($roles)->mapWithKeys(fn ($role) => [$role->value => $role->label()]);
@endphp

<x-input name="username" label="Username" :value="$user?->username" autocapitalize="none" required
  help="3–30 karakter: huruf kecil, angka, titik, garis bawah atau strip. Contoh: ibu.siti" />
<x-select name="role" label="Role" :options="$roleOptions" :value="$user?->role->value ?? 'cashier'" />
<x-input name="password" label="Password" type="password" autocomplete="new-password"
  :help="$user ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter.'" />
<x-input name="password_confirmation" label="Ulangi password" type="password" autocomplete="new-password" />
