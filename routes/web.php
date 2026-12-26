<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DurasiController;
use App\Http\Controllers\PublicReservationController;
use App\Http\Controllers\PublicUnitController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicUnitController::class, 'index'])->name('home');
Route::get('/api/public/units-status', [PublicUnitController::class, 'status'])->name('api.public.units-status');

Route::get('/reservasi', [PublicReservationController::class, 'create'])->name('reservasi.create');
Route::post('/reservasi', [PublicReservationController::class, 'store'])->name('reservasi.store');
Route::get('/bukti-pembayaran/{kode_reservasi}', [PublicReservationController::class, 'showReceipt'])->name('bukti-pembayaran.show');
Route::get('/bukti-pembayaran/{kode_reservasi}/pdf', [PublicReservationController::class, 'downloadReceiptPdf'])->name('bukti-pembayaran.pdf');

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
            Route::get('/durasi', [DurasiController::class, 'index'])->name('durasi');
            Route::get('/durasi/status', [DurasiController::class, 'status'])->name('durasi.status');
            Route::post('/durasi/walk-in', [DurasiController::class, 'startWalkIn'])->name('durasi.walk-in');
            Route::post('/durasi/{sesi}/extend', [DurasiController::class, 'extend'])->name('durasi.extend');
            Route::post('/durasi/{sesi}/stop-early', [DurasiController::class, 'stopEarly'])->name('durasi.stop-early');
            Route::post('/durasi/{sesi}/finish', [DurasiController::class, 'finish'])->name('durasi.finish');
            Route::post('/durasi/{sesi}/resume', [DurasiController::class, 'resume'])->name('durasi.resume');

            Route::get('/check-in', [CheckInController::class, 'index'])->name('check-in');
            Route::post('/check-in/{reservasi}/confirm-cash', [CheckInController::class, 'confirmCashPayment'])->name('check-in.confirm-cash');
            Route::post('/check-in/{reservasi}/verify', [CheckInController::class, 'verifyAndCheckIn'])->name('check-in.verify');
            Route::post('/check-in/{reservasi}/reject', [CheckInController::class, 'rejectPayment'])->name('check-in.reject');
            Route::post('/check-in/{reservasi}/cancel', [CheckInController::class, 'cancel'])->name('check-in.cancel');
            Route::get('/verifikasi-pembayaran', [DashboardController::class, 'verifikasiPembayaran'])->name('verifikasi-pembayaran');
            Route::get('/nota/{pembayaran}/pdf', [CheckInController::class, 'notaPdf'])->name('nota.pdf');
            Route::get('/nota/{id}', [DashboardController::class, 'cetakNota'])->name('nota');
        });

        Route::middleware('role:staff,admin,owner')->group(function () {
            Route::get('/laporan-booking', [ReportController::class, 'booking'])->name('laporan-booking');
            Route::get('/laporan-booking/csv', [ReportController::class, 'exportBookingCsv'])->name('laporan-booking.csv');
        });

        Route::middleware('role:admin,owner')->group(function () {
            Route::get('/laporan-transaksi', [ReportController::class, 'transaksi'])->name('laporan-transaksi');
            Route::get('/laporan-transaksi/csv', [ReportController::class, 'exportTransaksiCsv'])->name('laporan-transaksi.csv');
        });
    });
