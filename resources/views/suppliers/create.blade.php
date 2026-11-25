@extends('layouts.app')

@section('title', 'Tambah supplier')

@section('content')
  <x-page-header title="Tambah supplier" />

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <form method="POST" action="{{ route('suppliers.store') }}">
            @csrf
            @include('suppliers._form', ['supplier' => null])
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary">Simpan</button>
              <a href="{{ route('suppliers.index') }}" class="btn btn-label-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
