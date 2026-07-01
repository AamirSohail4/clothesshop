<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentVerifyController;
use App\Models\DeliveryChallan;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Route;

Route::get('/verify/{type}/{id}/{sig}', [DocumentVerifyController::class, 'show'])
    ->name('documents.verify');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::redirect('/admin/login', '/login');

Route::get('/admin/{path?}', function () {
    return auth()->check()
        ? redirect()->route('home')
        : redirect()->route('login');
})->where('path', '.*');

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/home', [\App\Http\Controllers\HomeController::class, 'index'])->name('home');
    Route::redirect('/', '/home');
    Route::get('/challans/{challan}/pdf', function (DeliveryChallan $challan) {
        return app(DocumentService::class)->generateChallanPdf($challan);
    })->name('challans.pdf');
});
