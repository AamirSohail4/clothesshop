<?php

use App\Http\Controllers\Reports\CashFlowReportController;
use App\Http\Controllers\Reports\DailyCashReportController;
use App\Http\Controllers\Reports\ProfitLossReportController;
use App\Http\Controllers\Reports\PurchaseReportController;
use App\Http\Controllers\Reports\ReportsHubController;
use App\Http\Controllers\Reports\SalesReportController;
use App\Http\Controllers\Reports\StockValuationReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportsHubController::class, 'index'])->name('index');
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/profit-loss', [ProfitLossReportController::class, 'index'])->name('profit-loss');
        Route::get('/cash-flow', [CashFlowReportController::class, 'index'])->name('cash-flow');
        Route::get('/daily-cash', [DailyCashReportController::class, 'index'])->name('daily-cash');
        Route::post('/daily-cash/close', [DailyCashReportController::class, 'close'])->name('daily-cash.close');
        Route::get('/daily-cash/export', [DailyCashReportController::class, 'export'])->name('daily-cash.export');
        Route::get('/stock-valuation', [StockValuationReportController::class, 'index'])->name('stock-valuation');
    });
    Route::get('/sales', [SalesReportController::class, 'index'])->name('sales');
    Route::get('/purchases', [PurchaseReportController::class, 'index'])->name('purchases');
});
