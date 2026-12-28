<?php

use App\Http\Controllers\Api\CountryController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\User\AuthController;
use App\Http\Controllers\Api\User\CarTypeController;
use App\Http\Controllers\Api\User\ComplaintController;
use App\Http\Controllers\Api\User\ContentController;
use App\Http\Controllers\Api\User\NotificationPreferenceController;
use App\Http\Controllers\Api\User\OrderController;
use App\Http\Controllers\Api\User\OrderOfferController;
use App\Http\Controllers\Api\User\ProfileController;
use App\Http\Middleware\SetApiLocale;
use Illuminate\Support\Facades\Route;

require __DIR__.'/api/driver.php';

Route::middleware(SetApiLocale::class)
    ->prefix('v1/user')
    ->name('api.v1.user.')
    ->group(function (): void {
        Route::prefix('auth')->name('auth.')->group(function (): void {
            Route::post('/otp/send', [AuthController::class, 'sendOtp'])
                ->middleware('throttle:10,1')
                ->name('otp.send');
            Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])
                ->middleware('throttle:10,1')
                ->name('otp.verify');

            Route::middleware('auth:api')->group(function (): void {
                Route::get('/me', [AuthController::class, 'me'])->name('me');
                Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
                Route::post('/refresh', [AuthController::class, 'refresh'])->name('refresh');
                Route::delete('/account', [AuthController::class, 'deleteAccount'])->name('account.destroy');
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
        Route::get('/car-types', [CarTypeController::class, 'index'])->name('car-types.index');
        Route::get('/complaint-types', [ComplaintController::class, 'types'])->name('complaint-types.index');

        Route::middleware('auth:api')->group(function (): void {
            Route::post('/complaints', [ComplaintController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('complaints.store');
            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [OrderController::class, 'show'])
                ->whereNumber('order')
                ->name('orders.show');
            Route::get('/orders/{order}/offers', [OrderOfferController::class, 'index'])
                ->whereNumber('order')
                ->name('orders.offers.index');
            Route::get('/orders/{order}/wenshes/{wensh}/offers', [OrderOfferController::class, 'negotiation'])
                ->whereNumber(['order', 'wensh'])
                ->name('orders.wenshes.offers.index');

            Route::prefix('order')->name('order.')->group(function (): void {
                Route::post('/', [OrderController::class, 'store'])->name('store');
                Route::post('/offers', [OrderOfferController::class, 'storeCounterOffer'])
                    ->name('offers.store-counter');
                Route::patch('/offers/{offer}/accept', [OrderOfferController::class, 'accept'])
                    ->whereNumber('offer')
                    ->name('offers.accept');
                Route::patch('/offers/{offer}/confirm-completion', [OrderOfferController::class, 'confirmCompletion'])
                    ->whereNumber('offer')
                    ->name('offers.confirm-completion');
                Route::post('/offers/{offer}/pay', [OrderOfferController::class, 'pay'])
                    ->whereNumber('offer')
                    ->name('offers.pay');
                Route::post('/calc-suggested-price', [OrderController::class, 'calcSuggestedPrice'])
                    ->name('calc-suggested-price');
            });

            Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
            Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::post('/profile/skip', [ProfileController::class, 'skip'])->name('profile.skip');

            Route::patch('/notifications/requests', [NotificationPreferenceController::class, 'updateRequests'])
                ->name('notifications.requests');
            Route::patch('/notifications/offers', [NotificationPreferenceController::class, 'updateOffers'])
                ->name('notifications.offers');
        });
    });
