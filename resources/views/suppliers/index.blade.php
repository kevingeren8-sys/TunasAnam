@extends('layouts.app')

@section('title', 'Supplier')

@section('content')
  <x-page-header title="Supplier">
    <a href="{{ route('suppliers.create') }}" class="btn btn-primary">
      <i class="icon-base ti tabler-plus me-1"></i> Tambah supplier
    </a>
  </x-page-header>

  <div class="card">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Telepon</th>
            <th>NPWP</th>
            <th class="text-end">Faktur</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($suppliers as $supplier)
            <tr>
              <td class="fw-medium text-heading">{{ $supplier->name }}</td>
              <td>{{ $supplier->phone ?? '-' }}</td>
              <td>{{ $supplier->npwp ?? '-' }}</td>
              <td class="text-end">
                <a href="{{ route('purchases.index', ['supplier_id' => $supplier->id]) }}">{{ $supplier->purchases_count }}</a>
              </td>
              <td class="text-end">
                <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-label-secondary">Ubah</a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-body-secondary py-6">Belum ada supplier.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($suppliers->hasPages())
      <div class="card-footer">{{ $suppliers->links() }}</div>
    @endif
  </div>
@endsection
