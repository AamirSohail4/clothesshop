<?php

use App\Http\Controllers\Customers\CustomerLedgerController;
use App\Http\Controllers\Customers\CustomerListController;
use App\Http\Controllers\Customers\CustomerPaymentController;
use App\Http\Controllers\Customers\CustomerProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('customers')->name('customers.')->group(function () {
    Route::get('/', [CustomerListController::class, 'index'])->name('index');
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/payments/create', [CustomerPaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments', [CustomerPaymentController::class, 'store'])->name('payments.store');
    });
    Route::get('/payments/api/next-invoice-number', [CustomerPaymentController::class, 'nextInvoiceNumber'])->name('payments.next-invoice-number');
    Route::get('/payments/{payment}/receipt/thermal', [CustomerPaymentController::class, 'thermalReceipt'])
        ->name('payments.receipt.thermal');
    Route::get('/payments/{payment}/receipt', [CustomerPaymentController::class, 'receipt'])
        ->name('payments.receipt');

    Route::get('/{customer}/khata', [CustomerLedgerController::class, 'show'])->name('khata');
    Route::get('/{customer}', [CustomerProfileController::class, 'show'])->name('show');
});
