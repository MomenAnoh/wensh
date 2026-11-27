<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LocaleController;
use App\Http\Controllers\Admin\WenshReviewController;
use App\Http\Controllers\PaymentSimulatorController;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');
Route::get('/payment-simulator/{order}', [PaymentSimulatorController::class, 'show'])
    ->middleware('signed')
    ->name('payment-simulator.show');
Route::post('/payment-simulator/{order}/{result}', [PaymentSimulatorController::class, 'complete'])
    ->middleware('signed')
    ->whereIn('result', ['success', 'failure'])
    ->name('payment-simulator.complete');

Route::middleware([SetAdminLocale::class, 'guest:admin'])->group(function (): void {
    Route::get('/admin/login', [AuthController::class, 'create'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'store'])
        ->middleware('throttle:admin-login')
        ->name('admin.login.store');
});

Route::prefix('admin')->name('admin.')->middleware(SetAdminLocale::class)->group(function (): void {
    Route::post('/language', [LocaleController::class, 'update'])->name('language.update');

    Route::middleware('auth:admin')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/drivers', [DashboardController::class, 'drivers'])->name('drivers.index');
        Route::get('/drivers/{wensh}/documents/{document}', [WenshReviewController::class, 'document'])
            ->whereIn('document', ['license', 'truck'])
            ->name('drivers.documents');
        Route::patch('/drivers/{wensh}/approve', [WenshReviewController::class, 'approve'])->name('drivers.approve');
        Route::patch('/drivers/{wensh}/reject', [WenshReviewController::class, 'reject'])->name('drivers.reject');
    });
});
