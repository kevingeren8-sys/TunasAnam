<?php

namespace App\Http\Controllers;

use App\Enums\CategoryPricing;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('categories.index', ['categories' => Category::ordered()->withCount('products')->get()]);
    }

    public function create(): View
    {
        return view('categories.create', ['pricings' => CategoryPricing::cases()]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create([...$request->categoryData(), 'position' => (int) Category::max('position') + 1]);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', ['category' => $category, 'pricings' => CategoryPricing::cases()]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->categoryData());

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }
}
