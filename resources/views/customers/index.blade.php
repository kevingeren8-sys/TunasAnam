@extends('layouts.app')

@section('title', 'Customer')

@section('content')
  <x-page-header title="Customer" subtitle="Pembeli bernama dengan diskon dan harga khusus">
    <a href="{{ route('customers.create') }}" class="btn btn-primary">
      <i class="icon-base ti tabler-plus me-1"></i> Tambah customer
    </a>
  </x-page-header>

  <div class="card">
    <div class="card-header">
      <form method="GET" class="d-flex gap-2" role="search">
        <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama customer…" />
        <button class="btn btn-label-primary" type="submit">Cari</button>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Telepon</th>
            <th class="text-end">Diskon default</th>
            <th class="text-end">Harga khusus</th>
            <th class="text-end">Transaksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($customers as $customer)
            <tr>
              <td><a href="{{ route('customers.show', $customer) }}" class="fw-medium">{{ $customer->name }}</a></td>
              <td>{{ $customer->phone ?? '-' }}</td>
              <td class="text-end">{{ \App\Support\Percent::format($customer->default_discount_bp) }}</td>
              <td class="text-end">{{ $customer->prices_count }} barang</td>
              <td class="text-end">{{ $customer->sales_count }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-body-secondary py-6">Belum ada customer.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($customers->hasPages())
      <div class="card-footer">{{ $customers->links() }}</div>
    @endif
  </div>
@endsection
