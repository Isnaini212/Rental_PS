<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicUnitController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicUnitController::class, 'index'])->name('home');
Route::get('/api/public/units-status', [PublicUnitController::class, 'status'])->name('api.public.units-status');

Route::get('/reservasi', function () {
    return view('public.reservasi-placeholder');
})->name('reservasi.create');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('dashboard')
    ->name('dashboard.')
    ->middleware('auth')
    ->group(function () {
        Route::get('/', function () {
            $user = Auth::user();

            return $user->role === 'owner'
                ? redirect()->route('dashboard.laporan-transaksi')
                : redirect()->route('dashboard.durasi');
        })->name('index');

        Route::middleware('role:staff,admin')->group(function () {
            Route::get('/durasi', [DashboardController::class, 'durasi'])->name('durasi');
            Route::get('/check-in', [DashboardController::class, 'checkIn'])->name('check-in');
            Route::get('/verifikasi-pembayaran', [DashboardController::class, 'verifikasiPembayaran'])->name('verifikasi-pembayaran');
            Route::get('/nota/{id}', [DashboardController::class, 'cetakNota'])->name('nota');
        });

        Route::middleware('role:staff,admin,owner')->group(function () {
            Route::get('/laporan-booking', [DashboardController::class, 'laporanBooking'])->name('laporan-booking');
        });

        Route::middleware('role:admin,owner')->group(function () {
            Route::get('/laporan-transaksi', [DashboardController::class, 'laporanTransaksi'])->name('laporan-transaksi');
        });
    });
