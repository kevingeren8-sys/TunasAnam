@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
  <x-page-header title="Pengguna" subtitle="Akun admin dan kasir">
    <a href="{{ route('users.create') }}" class="btn btn-primary">
      <i class="icon-base ti tabler-plus me-1"></i> Tambah pengguna
    </a>
  </x-page-header>

  <div class="card">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Username</th>
            <th>Role</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($users as $user)
            <tr>
              <td>
                <div class="d-flex align-items-center gap-3">
                  <x-avatar :user="$user" />
                  <span class="fw-medium text-heading">{{ $user->username }}</span>
                </div>
              </td>
              <td>
                <span class="badge {{ $user->isAdmin() ? 'bg-label-primary' : 'bg-label-info' }}">{{ $user->role->label() }}</span>
              </td>
              <td class="text-end">
                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-label-secondary">Ubah</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if ($users->hasPages())
      <div class="card-footer">{{ $users->links() }}</div>
    @endif
  </div>
@endsection
