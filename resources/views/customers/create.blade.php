@extends('layouts.app')

@section('title', 'Tambah customer')

@section('content')
  <x-page-header title="Tambah customer" />

  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <form method="POST" action="{{ route('customers.store') }}">
            @csrf
            @include('customers._form', ['customer' => null])
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary">Simpan</button>
              <a href="{{ route('customers.index') }}" class="btn btn-label-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
