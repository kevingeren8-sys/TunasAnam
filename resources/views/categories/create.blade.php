@extends('layouts.app')

@section('title', 'Tambah kategori')

@section('content')
  <x-page-header title="Tambah kategori" />

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <form method="POST" action="{{ route('categories.store') }}">
            @csrf
            @include('categories._form', ['category' => null])
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary">Simpan</button>
              <a href="{{ route('categories.index') }}" class="btn btn-label-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
