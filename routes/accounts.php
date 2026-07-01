<?php

use App\Http\Controllers\Accounting\AccountsDashboardController;
use App\Http\Controllers\Accounting\AccountController;
use App\Http\Controllers\Accounting\ExpenseController;
use App\Http\Controllers\Accounting\LedgerController;
use App\Http\Controllers\Accounting\SupplierLedgerController;
use App\Http\Controllers\Accounting\TrialBalanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/accounts/dashboard', [AccountsDashboardController::class, 'index'])->name('accounts.dashboard');
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/ledger', [LedgerController::class, 'index'])->name('ledger.index');
        Route::get('/supplier-ledger/{supplier}', [SupplierLedgerController::class, 'show'])->name('supplier-ledger.show');
        Route::get('/trial-balance', [TrialBalanceController::class, 'index'])->name('trial-balance.index');
        Route::get('/profit-loss', fn () => redirect()->route('reports.profit-loss', request()->query()))->name('profit-loss.index');

        Route::prefix('expenses')->name('expenses.')->group(function () {
            Route::get('/', [ExpenseController::class, 'index'])->name('index');
            Route::get('/export', [ExpenseController::class, 'export'])->name('export');
            Route::get('/create', [ExpenseController::class, 'create'])->name('create');
            Route::post('/create', [ExpenseController::class, 'store'])->name('store');
            Route::get('/{expense}', [ExpenseController::class, 'show'])->name('show');
        });
    });
});
