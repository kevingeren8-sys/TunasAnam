@extends('layouts.app')

@section('title', 'PPN Masukan')

@php
  $monthName = fn (int $m) => \Illuminate\Support\Carbon::create($year, $m, 1)->locale('id')->translatedFormat('F');
@endphp

@section('content')
  <x-page-header title="PPN Masukan" subtitle="Dari faktur barang masuk yang ber-PPN">
    <form method="GET" class="d-flex gap-2">
      <select name="year" class="form-select" aria-label="Tahun" onchange="this.form.submit()">
        @foreach ($years as $y)
          <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
        @endforeach
      </select>
    </form>
  </x-page-header>

  <div class="card mb-6">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Bulan</th>
            <th class="text-end">Jumlah faktur</th>
            <th class="text-end">DPP</th>
            <th class="text-end">PPN masukan</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($months as $row)
            <tr @class(['table-active' => $month === $row->month])>
              <td>
                @if ($row->count)
                  <a href="{{ route('reports.input-vat', ['year' => $year, 'month' => $row->month]) }}">{{ $monthName($row->month) }}</a>
                @else
                  <span class="text-body-secondary">{{ $monthName($row->month) }}</span>
                @endif
              </td>
              <td class="text-end">{{ $row->count }}</td>
              <td class="text-end"><x-rupiah :amount="$row->subtotal" /></td>
              <td class="text-end"><x-rupiah :amount="$row->tax_amount" /></td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr>
            <th>Total {{ $year }}</th>
            <th class="text-end">{{ $months->sum('count') }}</th>
            <th class="text-end"><x-rupiah :amount="$months->sum('subtotal')" /></th>
            <th class="text-end"><x-rupiah :amount="$months->sum('tax_amount')" /></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  @if ($month)
    <div class="card">
      <h5 class="card-header">Faktur {{ $monthName($month) }} {{ $year }}</h5>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Supplier</th>
              <th>No. faktur</th>
              <th>No. faktur pajak</th>
              <th class="text-end">DPP</th>
              <th class="text-end">PPN</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($details as $purchase)
              <tr>
                <td>{{ $purchase->invoice_date->format('d/m/Y') }}</td>
                <td>{{ $purchase->supplier->name }}</td>
                <td><a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->invoice_number }}</a></td>
                <td>{{ $purchase->tax_invoice_number ?? '-' }}</td>
                <td class="text-end"><x-rupiah :amount="$purchase->subtotal" /></td>
                <td class="text-end"><x-rupiah :amount="$purchase->tax_amount" /></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
@endsection
