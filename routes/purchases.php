<?php

use App\Http\Controllers\Purchases\PurchaseDashboardController;
use App\Http\Controllers\Purchases\PurchaseController;
use App\Http\Controllers\Purchases\SupplierController;
use App\Http\Controllers\Sales\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::prefix('suppliers')->name('suppliers.')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->name('index');
        Route::middleware('role:admin,manager')->group(function () {
            Route::get('/create', [SupplierController::class, 'create'])->name('create');
            Route::post('/', [SupplierController::class, 'store'])->name('store');
            Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])->name('edit');
            Route::put('/{supplier}', [SupplierController::class, 'update'])->name('update');
            Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->name('destroy');
        });
        Route::get('/{supplier}', [SupplierController::class, 'show'])->name('show');
    });

    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::get('/dashboard', [PurchaseDashboardController::class, 'index'])->name('dashboard');
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/export', [PurchaseController::class, 'export'])->name('export');
        Route::middleware('role:admin,manager')->group(function () {
            Route::get('/create', [PurchaseController::class, 'create'])->name('create');
            Route::post('/create', [PurchaseController::class, 'store'])->name('store');
            Route::post('/{purchase}/void', [PurchaseController::class, 'void'])->name('void');
        });

        Route::get('/api/next-invoice-number', [PurchaseController::class, 'nextInvoiceNumber'])->name('next-invoice-number');
        Route::get('/api/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/api/products/{product}', [ProductController::class, 'show'])->name('products.show');

        Route::get('/{purchase}/invoice/thermal', [PurchaseController::class, 'thermalInvoice'])->name('invoice.thermal');
        Route::get('/{purchase}/invoice', [PurchaseController::class, 'invoice'])->name('invoice');
        Route::get('/{purchase}', [PurchaseController::class, 'show'])->name('show');
    });
});
