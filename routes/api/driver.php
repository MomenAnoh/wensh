<?php

use App\Http\Controllers\Api\CountryController;
use App\Http\Controllers\Api\Driver\AuthController;
use App\Http\Controllers\Api\Driver\ComplaintController;
use App\Http\Controllers\Api\Driver\ContentController;
use App\Http\Controllers\Api\Driver\OrderOfferController;
use App\Http\Controllers\Api\SettingController;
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

        Route::prefix('content')->name('content.')->controller(ContentController::class)->group(function (): void {
            Route::get('/terms-and-conditions', 'termsAndConditions')->name('terms-and-conditions');
            Route::get('/privacy-policy', 'privacyPolicy')->name('privacy-policy');
            Route::get('/about-us', 'aboutUs')->name('about-us');
            Route::get('/faqs', 'faqs')->name('faqs.index');
        });
        Route::get('/settings', [SettingController::class, 'show'])->name('settings.show');
        Route::get('/countries', [CountryController::class, 'index'])->name('countries.index');
        Route::get('/complaint-types', [ComplaintController::class, 'types'])->name('complaint-types.index');
        Route::middleware(['wensh_auth', 'throttle:10,1'])
            ->post('/complaints', [ComplaintController::class, 'store'])
            ->name('complaints.store');

        Route::middleware('wensh_approved')->group(function (): void {

            Route::get('/offers', [OrderOfferController::class, 'index'])->name('offers.index');
            Route::get('/offers/all', [OrderOfferController::class, 'all'])->name('offers.all');
            Route::get('/offers/{offer}', [OrderOfferController::class, 'show'])
                ->whereNumber('offer')
                ->name('offers.show');
            Route::get('/orders/{order}/offers', [OrderOfferController::class, 'negotiation'])
                ->whereNumber('order')
                ->name('orders.offers.index');
            Route::post('/offers', [OrderOfferController::class, 'store'])->name('offers.store');
            Route::patch('/offers/{offer}/accept', [OrderOfferController::class, 'accept'])->name('offers.accept');
            Route::patch('/offers/{offer}/request-completion', [OrderOfferController::class, 'requestCompletion'])
                ->whereNumber('offer')
                ->name('offers.request-completion');
        });
    });
