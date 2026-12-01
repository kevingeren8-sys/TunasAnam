<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Services\CustomerService;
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
                ->with('categoryDiscounts.category')
                ->withCount(['prices', 'sales'])
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'search' => $request->query('q'),
        ]);
    }

    public function create(): View
    {
        return view('customers.create', ['categories' => Category::ordered()->get()]);
    }

    public function store(CustomerRequest $request, CustomerService $customers): RedirectResponse
    {
        $customer = $customers->save(null, $request->customerData(), $request->discounts());

        return redirect()->route('customers.show', $customer)->with('success', 'Customer berhasil ditambahkan.');
    }

    public function show(Customer $customer): View
    {
        return view('customers.show', [
            'customer' => $customer->load('categoryDiscounts.category'),
            'prices' => $customer->prices()->with('product')->get()->sortBy('product.name'),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', ['customer' => $customer->load('categoryDiscounts'), 'categories' => Category::ordered()->get()]);
    }

    public function update(CustomerRequest $request, Customer $customer, CustomerService $customers): RedirectResponse
    {
        $customers->save($customer, $request->customerData(), $request->discounts());

        return redirect()->route('customers.show', $customer)->with('success', 'Customer berhasil diperbarui.');
    }
}
