<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPriceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LowStockController;
use App\Http\Controllers\PayableController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductAnalysisController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SellingPriceController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TaxReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', fn () => redirect()->route(auth()->user()->isAdmin() ? 'dashboard' : 'pos.index'))->name('home');

    // Admin and cashier
    Route::prefix('pos')->name('pos.')->controller(PosController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::patch('customer', 'setCustomer')->name('customer');
        Route::patch('rounding', 'toggleRounding')->name('rounding');
        Route::post('cart', 'add')->name('cart.add');
        Route::patch('cart/{product}', 'update')->name('cart.update');
        Route::delete('cart/{product}', 'remove')->name('cart.remove');
        Route::delete('cart', 'clear')->name('cart.clear');
        Route::post('checkout', 'checkout')->name('checkout');
    });

    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('search/customers', [SearchController::class, 'customers'])->name('search.customers');
    Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');
    Route::get('sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');

    Route::get('receivables', [ReceivableController::class, 'index'])->name('receivables.index');
    Route::get('receivables/{customer}', [ReceivableController::class, 'show'])->name('receivables.show');
    Route::post('receivables/{customer}/payments', [ReceivableController::class, 'store'])->name('receivables.payments.store');

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('search/products', [SearchController::class, 'products'])->name('search.products');
        Route::get('search/suppliers', [SearchController::class, 'suppliers'])->name('search.suppliers');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);

        Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('products', [ProductController::class, 'store'])->name('products.store');
        Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::put('products/{product}/selling-price', [SellingPriceController::class, 'update'])->name('products.selling-price.update');

        Route::get('stock/low', [LowStockController::class, 'index'])->name('stock.low');
        Route::get('stock/minimum', [LowStockController::class, 'settings'])->name('stock.minimum');
        Route::put('stock/minimum', [LowStockController::class, 'update'])->name('stock.minimum.update');

        Route::get('products/{product}/adjust', [StockAdjustmentController::class, 'create'])->name('products.adjust.create');
        Route::post('products/{product}/adjust', [StockAdjustmentController::class, 'store'])->name('products.adjust.store');

        Route::post('sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');

        Route::resource('categories', CategoryController::class)->except(['show', 'destroy']);

        Route::resource('customers', CustomerController::class)->except(['destroy']);
        Route::put('customers/{customer}/prices/{price}', [CustomerPriceController::class, 'update'])->name('customers.prices.update')->scopeBindings();
        Route::delete('customers/{customer}/prices/{price}', [CustomerPriceController::class, 'destroy'])->name('customers.prices.destroy')->scopeBindings();

        Route::resource('suppliers', SupplierController::class)->except(['show', 'destroy']);
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
        Route::post('purchases/{purchase}/payments', [PayableController::class, 'store'])->name('purchases.payments.store');
        Route::get('payables', [PayableController::class, 'index'])->name('payables.index');
        Route::get('payables/{supplier}', [PayableController::class, 'show'])->name('payables.show');
        Route::get('reports/products', ProductAnalysisController::class)->name('reports.products');
        Route::get('reports/input-vat', [TaxReportController::class, 'inputVat'])->name('reports.input-vat');
    });
});
