<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HotelController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Публічні маршрути (гість)
|--------------------------------------------------------------------------
| GET /               — головна сторінка
| GET /hotels         — каталог (аналог GET /items)
| GET /hotels/{slug}  — детальна сторінка (аналог GET /items/{item})
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/hotels', [HotelController::class, 'index'])->name('hotels.index');
Route::get('/hotels/{hotel:slug}', [HotelController::class, 'show'])->name('hotels.show');

/*
| Реєстрація та вхід — лише для неавторизованих користувачів.
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

/*
| Авторизований користувач: кабінет, подання та скасування бронювань.
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::post('/hotels/{hotel:slug}/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
});

/*
| Адміністративна панель: middleware auth + admin (перевірка ролі на сервері).
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/statistics', Admin\StatisticsController::class)->name('statistics');

    Route::patch('/hotels/{hotel}/status', [Admin\HotelController::class, 'updateStatus'])->name('hotels.status');
    Route::get('/hotels/{hotel}/bookings', [Admin\HotelController::class, 'bookings'])->name('hotels.bookings');
    Route::resource('hotels', Admin\HotelController::class);

    Route::resource('categories', Admin\CategoryController::class)->except(['show', 'create']);
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
});
