<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CarTypeController;
use App\Http\Controllers\Admin\ContentManagementController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LocaleController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ServicePlaceController;
use App\Http\Controllers\Admin\SettingController;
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
    Route::get('/admin/forgot-password', [PasswordResetController::class, 'create'])->name('admin.password.request');
    Route::post('/admin/forgot-password', [PasswordResetController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('admin.password.email');
    Route::get('/admin/reset-password', [PasswordResetController::class, 'edit'])->name('admin.password.reset');
    Route::post('/admin/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('admin.password.update');
});

Route::prefix('admin')->name('admin.')->middleware(SetAdminLocale::class)->group(function (): void {
    Route::post('/language', [LocaleController::class, 'update'])->name('language.update');

    Route::middleware(['auth:admin', 'auth.session'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/content', [ContentManagementController::class, 'index'])->name('content.index');
        Route::put('/content/page', [ContentManagementController::class, 'updatePage'])->name('content.page.update');
        Route::post('/content/faqs', [ContentManagementController::class, 'storeFaq'])->name('content.faqs.store');
        Route::put('/content/faqs/{faq}', [ContentManagementController::class, 'updateFaq'])->name('content.faqs.update');
        Route::delete('/content/faqs/{faq}', [ContentManagementController::class, 'destroyFaq'])->name('content.faqs.destroy');
        Route::post('/content/complaint-types', [ContentManagementController::class, 'storeComplaintType'])->name('content.complaint-types.store');
        Route::put('/content/complaint-types/{complaintType}', [ContentManagementController::class, 'updateComplaintType'])->name('content.complaint-types.update');
        Route::delete('/content/complaint-types/{complaintType}', [ContentManagementController::class, 'destroyComplaintType'])->name('content.complaint-types.destroy');
        Route::get('/countries', [CountryController::class, 'index'])->name('countries.index');
        Route::get('/countries/create', [CountryController::class, 'create'])->name('countries.create');
        Route::post('/countries', [CountryController::class, 'store'])->name('countries.store');
        Route::get('/countries/{country}/edit', [CountryController::class, 'edit'])->whereNumber('country')->name('countries.edit');
        Route::put('/countries/{country}', [CountryController::class, 'update'])->whereNumber('country')->name('countries.update');
        Route::patch('/countries/{country}/toggle-status', [CountryController::class, 'toggleStatus'])->whereNumber('country')->name('countries.toggle-status');
        Route::delete('/countries/{country}', [CountryController::class, 'destroy'])->whereNumber('country')->name('countries.destroy');
        Route::get('/car-types', [CarTypeController::class, 'index'])->name('car-types.index');
        Route::get('/car-types/create', [CarTypeController::class, 'create'])->name('car-types.create');
        Route::post('/car-types', [CarTypeController::class, 'store'])->name('car-types.store');
        Route::get('/car-types/{carType}/edit', [CarTypeController::class, 'edit'])->whereNumber('carType')->name('car-types.edit');
        Route::put('/car-types/{carType}', [CarTypeController::class, 'update'])->whereNumber('carType')->name('car-types.update');
        Route::patch('/car-types/{carType}/toggle-status', [CarTypeController::class, 'toggleStatus'])->whereNumber('carType')->name('car-types.toggle-status');
        Route::delete('/car-types/{carType}', [CarTypeController::class, 'destroy'])->whereNumber('carType')->name('car-types.destroy');
        Route::get('/service-places', [ServicePlaceController::class, 'index'])->name('service-places.index');
        Route::get('/service-places/create', [ServicePlaceController::class, 'create'])->name('service-places.create');
        Route::post('/service-places', [ServicePlaceController::class, 'store'])->name('service-places.store');
        Route::get('/service-places/{servicePlace}/edit', [ServicePlaceController::class, 'edit'])->whereNumber('servicePlace')->name('service-places.edit');
        Route::put('/service-places/{servicePlace}', [ServicePlaceController::class, 'update'])->whereNumber('servicePlace')->name('service-places.update');
        Route::patch('/service-places/{servicePlace}/toggle-status', [ServicePlaceController::class, 'toggleStatus'])->whereNumber('servicePlace')->name('service-places.toggle-status');
        Route::delete('/service-places/{servicePlace}', [ServicePlaceController::class, 'destroy'])->whereNumber('servicePlace')->name('service-places.destroy');
        Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/drivers', [DashboardController::class, 'drivers'])->name('drivers.index');
        Route::get('/drivers/{wensh}/documents/{document}', [WenshReviewController::class, 'document'])
            ->whereIn('document', ['license', 'truck'])
            ->name('drivers.documents');
        Route::patch('/drivers/{wensh}/approve', [WenshReviewController::class, 'approve'])->name('drivers.approve');
        Route::patch('/drivers/{wensh}/reject', [WenshReviewController::class, 'reject'])->name('drivers.reject');
    });
});
