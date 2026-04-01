<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlockedPeriodController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MunicipalityController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentRecipientController;
use App\Http\Controllers\Admin\ServiceAdminController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SlotController;
use App\Http\Controllers\BookingController as PublicBookingController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

Route::get('/', [PublicBookingController::class, 'index'])->name('booking.index');
Route::get('/rezervacije/nova', [PublicBookingController::class, 'create'])->name('booking.create');
Route::post('/rezervacije', [PublicBookingController::class, 'store'])
    ->middleware('throttle:booking-submissions')
    ->name('booking.store');
Route::get('/rezervacije/{booking}', [PublicBookingController::class, 'show'])->name('booking.show');
Route::get('/rezervacije/{booking}/pdf', [PublicBookingController::class, 'pdf'])->name('booking.pdf');
Route::get('/rezervacije/{booking}/qr.svg', [PublicBookingController::class, 'qrSvg'])->name('booking.qr.svg');
Route::get('/rezervacije/{booking}/qr.png', [PublicBookingController::class, 'qrPng'])->name('booking.qr.png');
Route::get('/lokacije/gradovi/{city}/opstine', [LocationController::class, 'municipalities'])
    ->middleware('throttle:locations-autocomplete')
    ->name('locations.municipalities');
Route::get('/lokacije/opstine/{municipality}/ulice', [LocationController::class, 'streets'])
    ->middleware('throttle:locations-autocomplete')
    ->name('locations.streets');

Route::get('/prijava', [ReportController::class, 'index']);
Route::get('/prijava/nova', [ReportController::class, 'create']);
Route::post('/prijava', [ReportController::class, 'store']);

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::resource('cities', CityController::class)->except(['show']);
        Route::resource('municipalities', MunicipalityController::class)->except(['show']);
        Route::resource('payment-recipients', PaymentRecipientController::class)->except(['show']);
        Route::resource('service-admins', ServiceAdminController::class)->except(['show']);
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::get('/slots', [SlotController::class, 'index'])->name('slots.index');
        Route::get('/slots/{service}/weekly', [SlotController::class, 'editWeekly'])->name('slots.weekly.edit');
        Route::put('/slots/{service}/weekly', [SlotController::class, 'updateWeekly'])->name('slots.weekly.update');
        Route::resource('blocked-periods', BlockedPeriodController::class)->except(['show']);
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    });
});
