<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        return view('customers.index', [
            'customers' => Customer::query()
                ->when($request->query('q'), fn ($query, $q) => $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($q).'%']))
                ->withCount(['prices', 'sales'])
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'search' => $request->query('q'),
        ]);
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());

        return redirect()->route('customers.show', $customer)->with('success', 'Customer berhasil ditambahkan.');
    }

    public function show(Customer $customer): View
    {
        return view('customers.show', [
            'customer' => $customer,
            'prices' => $customer->prices()->with('product')->get()->sortBy('product.name'),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', ['customer' => $customer]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('customers.show', $customer)->with('success', 'Customer berhasil diperbarui.');
    }
}
