<?php

use App\Http\Controllers\Sales\CustomerController;
use App\Http\Controllers\Sales\DailySalesReportController;
use App\Http\Controllers\Sales\ProductController;
use App\Http\Controllers\Sales\QuotationController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Sales\SaleReturnController;
use App\Http\Controllers\Sales\SalesDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix('sales')
    ->name('sales.')
    ->group(function () {
        Route::redirect('/', '/sales/dashboard');

        Route::get('/dashboard', [SalesDashboardController::class, 'index'])->name('dashboard');

        Route::get('/list', [SaleController::class, 'index'])->name('index');
        Route::get('/list/export', [SaleController::class, 'export'])->name('export');
        Route::get('/daily-report', [DailySalesReportController::class, 'index'])->name('daily-report');
        Route::get('/daily-report/export', [DailySalesReportController::class, 'export'])->name('daily-report.export');
        Route::middleware('role:admin,manager')->group(function () {
            Route::get('/new', [SaleController::class, 'create'])->name('create');
            Route::post('/new', [SaleController::class, 'store'])->name('store');
            Route::post('/api/customers', [CustomerController::class, 'store'])->name('customers.store');
        });

        Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');

        Route::prefix('returns')->name('returns.')->middleware('role:admin,manager')->group(function () {
            Route::get('/', [SaleReturnController::class, 'index'])->name('index');
            Route::get('/create', [SaleReturnController::class, 'create'])->name('create');
            Route::post('/', [SaleReturnController::class, 'store'])->name('store');
            Route::get('/api/lookup', [SaleReturnController::class, 'lookupSale'])->name('lookup');
            Route::get('/{saleReturn}', [SaleReturnController::class, 'show'])->name('show');
        });

        Route::get('/api/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/api/products/{product}', [ProductController::class, 'show'])->name('products.show');

        Route::get('/api/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/api/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');

        Route::get('/api/next-invoice-number', [SaleController::class, 'nextInvoiceNumber'])->name('next-invoice-number');

        Route::get('/{sale}/invoice/thermal', [SaleController::class, 'thermalInvoice'])->name('invoice.thermal');
        Route::get('/{sale}/invoice', [SaleController::class, 'invoice'])->name('invoice');
        Route::get('/{sale}', [SaleController::class, 'show'])->name('show');
        Route::middleware('role:admin,manager')->group(function () {
            Route::get('/{sale}/edit', [SaleController::class, 'edit'])->name('edit');
            Route::put('/{sale}', [SaleController::class, 'update'])->name('update');
            Route::delete('/{sale}', [SaleController::class, 'destroy'])->name('destroy');
        });
        Route::post('/{sale}/confirm', [SaleController::class, 'confirm'])->name('confirm');
    });
