@extends('layouts.app')

@section('title', 'Ubah pengguna')

@section('content')
  <x-page-header :title="'Ubah pengguna: '.$user->username" />

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <form method="POST" action="{{ route('users.update', $user) }}">
            @csrf
            @method('PUT')
            @include('users._form')
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary">Simpan</button>
              <a href="{{ route('users.index') }}" class="btn btn-label-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
