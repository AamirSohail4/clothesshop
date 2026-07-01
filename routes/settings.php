<?php

use App\Http\Controllers\Settings\BusinessConfigurationController;
use App\Http\Controllers\Settings\ModuleManagementController;
use App\Http\Controllers\Settings\OpeningSetupController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [SettingsController::class, 'index'])->name('index');

    Route::middleware('role:admin')->prefix('opening-setup')->name('opening-setup.')->group(function () {
        Route::get('/', [OpeningSetupController::class, 'index'])->name('index');
        Route::get('/wizard', [OpeningSetupController::class, 'wizard'])->name('wizard');
        Route::post('/step', [OpeningSetupController::class, 'saveStep'])->name('step');
        Route::get('/review', [OpeningSetupController::class, 'review'])->name('review');
        Route::post('/complete', [OpeningSetupController::class, 'complete'])->name('complete');
        Route::get('/summary', [OpeningSetupController::class, 'show'])->name('show');
    });

    Route::middleware('role:admin')->prefix('business-configuration')->name('business-configuration.')->group(function () {
        Route::get('/', [BusinessConfigurationController::class, 'edit'])->name('edit');
        Route::put('/', [BusinessConfigurationController::class, 'update'])->name('update');
    });

    Route::middleware('role:admin')->prefix('module-management')->name('module-management.')->group(function () {
        Route::get('/', [ModuleManagementController::class, 'edit'])->name('edit');
        Route::put('/', [ModuleManagementController::class, 'update'])->name('update');
    });

    Route::middleware('role:admin')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
    });
});
