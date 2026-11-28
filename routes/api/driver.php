<?php

use App\Http\Controllers\Api\Driver\AuthController;
use App\Http\Controllers\Api\Driver\OrderOfferController;
use App\Http\Middleware\EnsureWenshApproved;
use App\Http\Middleware\SetApiLocale;
use Illuminate\Support\Facades\Route;

Route::middleware(SetApiLocale::class)
    ->prefix('v1/driver')
    ->name('api.v1.driver.')
    ->group(function (): void {
        Route::prefix('auth')->name('auth.')->group(function (): void {
            Route::post('/otp/send', [AuthController::class, 'sendOtp'])->middleware('throttle:10,1')->name('otp.send');
            Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('otp.verify');
            Route::middleware('wensh_auth')->group(function (): void {
                Route::post('/register', [AuthController::class, 'register'])->name('register');
                Route::get('/status', [AuthController::class, 'status'])->name('status');
            });
        });

        Route::middleware('wensh_approved')->group(function (): void {

            Route::get('/offers', [OrderOfferController::class, 'index'])->name('offers.index');
            Route::get('/offers/all', [OrderOfferController::class, 'all'])->name('offers.all');
            Route::post('/offers', [OrderOfferController::class, 'store'])->name('offers.store');
            Route::patch('/offers/{offer}/accept', [OrderOfferController::class, 'accept'])->name('offers.accept');
        });
    });
