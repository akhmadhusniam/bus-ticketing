<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RouteLandingController;
use App\Http\Controllers\SearchResultsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TicketLookupController;
use App\Http\Controllers\TripDetailController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/cari', [SearchResultsController::class, 'index'])->name('search');
Route::get('/trip/{trip}', [TripDetailController::class, 'show'])->name('trip.detail');

Route::get('/booking/{trip}', [BookingController::class, 'show'])->name('booking.show');
Route::post('/booking/{trip}', [BookingController::class, 'store'])->name('booking.store');

Route::get('/pembayaran/{code}', [PaymentController::class, 'show'])->name('payment.show');
Route::post('/pembayaran/{code}', [PaymentController::class, 'pay'])->name('payment.pay');

Route::get('/cek-tiket', [TicketLookupController::class, 'show'])->name('ticket.lookup');
Route::post('/cek-tiket', [TicketLookupController::class, 'find'])->name('ticket.find');
Route::get('/tiket/{code}', [TicketLookupController::class, 'receipt'])->name('ticket.show');

Route::get('/rute/{origin}/{destination}', [RouteLandingController::class, 'show'])
    ->where(['origin' => '[a-z0-9-]+', 'destination' => '[a-z0-9-]+'])
    ->name('route.landing');

// Alias ringkas untuk slug satu kata: /rute/jakarta-bandung
Route::get('/rute/{origin}-{destination}', [RouteLandingController::class, 'show'])
    ->where(['origin' => '[a-z0-9]+', 'destination' => '[a-z0-9]+'])
    ->name('route.landing.hyphen');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::get('/lupa-sandi', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/atur-ulang-sandi/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/atur-ulang-sandi', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/akun/tiket', [AccountController::class, 'bookings'])->name('account.bookings');
    Route::post('/akun/tiket/{code}/batal', [AccountController::class, 'cancel'])->name('account.bookings.cancel');
    Route::get('/akun/profil', [AccountController::class, 'profile'])->name('account.profile');
    Route::put('/akun/profil', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/akun/kata-sandi', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1')->name('account.password.update');
});

Route::middleware(['auth', EnsureAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/pemesanan', [Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::get('/pemesanan/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
    Route::post('/pemesanan/{booking}/batal', [Admin\BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/pemesanan/{booking}/refund', [Admin\BookingController::class, 'refund'])->name('bookings.refund');
    Route::get('/jadwal', [Admin\TripController::class, 'index'])->name('trips.index');
    Route::get('/jadwal/baru', [Admin\TripController::class, 'create'])->name('trips.create');
    Route::post('/jadwal', [Admin\TripController::class, 'store'])->name('trips.store');
    Route::post('/jadwal/{trip}/batal', [Admin\TripController::class, 'cancel'])->name('trips.cancel');
    Route::get('/rute', [Admin\RouteController::class, 'index'])->name('routes.index');
    Route::get('/rute/baru', [Admin\RouteController::class, 'create'])->name('routes.create');
    Route::post('/rute', [Admin\RouteController::class, 'store'])->name('routes.store');
    Route::get('/rute/{route}/ubah', [Admin\RouteController::class, 'edit'])->name('routes.edit');
    Route::put('/rute/{route}', [Admin\RouteController::class, 'update'])->name('routes.update');
    Route::get('/armada', [Admin\BusController::class, 'index'])->name('buses.index');
    Route::get('/armada/baru', [Admin\BusController::class, 'create'])->name('buses.create');
    Route::post('/armada', [Admin\BusController::class, 'store'])->name('buses.store');
    Route::get('/armada/{bus}/ubah', [Admin\BusController::class, 'edit'])->name('buses.edit');
    Route::put('/armada/{bus}', [Admin\BusController::class, 'update'])->name('buses.update');
    Route::get('/denah', [Admin\BusLayoutController::class, 'index'])->name('layouts.index');
    Route::get('/denah/baru', [Admin\BusLayoutController::class, 'create'])->name('layouts.create');
    Route::post('/denah', [Admin\BusLayoutController::class, 'store'])->name('layouts.store');
    Route::get('/denah/{layout}/ubah', [Admin\BusLayoutController::class, 'edit'])->name('layouts.edit');
    Route::put('/denah/{layout}', [Admin\BusLayoutController::class, 'update'])->name('layouts.update');
    Route::get('/kota', [Admin\CityController::class, 'index'])->name('cities.index');
    Route::get('/kota/baru', [Admin\CityController::class, 'create'])->name('cities.create');
    Route::post('/kota', [Admin\CityController::class, 'store'])->name('cities.store');
    Route::get('/kota/{city}/ubah', [Admin\CityController::class, 'edit'])->name('cities.edit');
    Route::put('/kota/{city}', [Admin\CityController::class, 'update'])->name('cities.update');
    Route::get('/operator', [Admin\OperatorController::class, 'index'])->name('operators.index');
    Route::get('/operator/baru', [Admin\OperatorController::class, 'create'])->name('operators.create');
    Route::post('/operator', [Admin\OperatorController::class, 'store'])->name('operators.store');
    Route::get('/operator/{operator}/ubah', [Admin\OperatorController::class, 'edit'])->name('operators.edit');
    Route::put('/operator/{operator}', [Admin\OperatorController::class, 'update'])->name('operators.update');
    Route::get('/pengguna', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/pengguna/{user}/peran', [Admin\UserController::class, 'updateRole'])->name('users.role');
});

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
