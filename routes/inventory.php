<?php

use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Inventory\ProductController as InventoryProductController;
use App\Http\Controllers\Inventory\StockAdjustController;
use App\Http\Controllers\Inventory\StockHistoryController;
use App\Http\Controllers\Inventory\UnitController;
use App\Http\Controllers\Sales\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

    Route::middleware('role:admin,manager')->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/products/create', [InventoryProductController::class, 'create'])->name('products.create');
        Route::post('/products', [InventoryProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [InventoryProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [InventoryProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [InventoryProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/units', [UnitController::class, 'index'])->name('units.index');
        Route::get('/units/create', [UnitController::class, 'create'])->name('units.create');
        Route::post('/units', [UnitController::class, 'store'])->name('units.store');
        Route::get('/units/{unit}/edit', [UnitController::class, 'edit'])->name('units.edit');
        Route::put('/units/{unit}', [UnitController::class, 'update'])->name('units.update');
        Route::delete('/units/{unit}', [UnitController::class, 'destroy'])->name('units.destroy');

        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    Route::prefix('stock')->name('stock.')->group(function () {
        Route::get('/history', [StockHistoryController::class, 'index'])->name('history');
        Route::middleware('role:admin,manager')->group(function () {
            Route::get('/adjust', [StockAdjustController::class, 'create'])->name('adjust');
            Route::post('/adjust', [StockAdjustController::class, 'store'])->name('adjust.store');
        });

        Route::get('/api/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/api/products/{product}', [ProductController::class, 'show'])->name('products.show');
    });
});
