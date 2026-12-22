<?php

namespace App\Http\Controllers;

use App\Models\UnitPs;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function durasi(): View
    {
        $totalUnits = UnitPs::count();

        return view('dashboard.placeholder', [
            'title' => 'Entry Durasi & Sisa Waktu',
            'subtitle' => "Pantau {$totalUnits} unit PS secara real-time, mulai sesi walk-in, tambah waktu, atau hentikan sesi.",
            'kodeUi' => 'UI-05',
        ]);
    }

    public function checkIn(): View
    {
        return view('dashboard.placeholder', [
            'title' => 'Entry Check-in Reservasi',
            'subtitle' => 'Verifikasi kedatangan pelanggan, proses check-in, dan mulai sesi bermain.',
            'kodeUi' => 'UI-06',
        ]);
    }

    public function verifikasiPembayaran(): View
    {
        return view('dashboard.placeholder', [
            'title' => 'Verifikasi Pembayaran Online',
            'subtitle' => 'Periksa bukti transfer QRIS pelanggan sebelum mengaktifkan sesi atau reservasi.',
            'kodeUi' => 'UI-09',
        ]);
    }

    public function cetakNota(int $id): View
    {
        return view('dashboard.placeholder', [
            'title' => "Cetak Nota Transaksi #{$id}",
            'subtitle' => 'Pratinjau dan cetak nota pembayaran resmi Rental PS Mpok.',
            'kodeUi' => 'UI-10',
        ]);
    }

    public function laporanBooking(): View
    {
        return view('dashboard.placeholder', [
            'title' => 'Cetak Laporan Booking',
            'subtitle' => 'Rekapitulasi reservasi unit PS berdasarkan periode tanggal dan status.',
            'kodeUi' => 'UI-07',
        ]);
    }

    public function laporanTransaksi(): View
    {
        return view('dashboard.placeholder', [
            'title' => 'Cetak Laporan Transaksi',
            'subtitle' => 'Laporan pendapatan Cash & QRIS serta detail transaksi lunas.',
            'kodeUi' => 'UI-08',
        ]);
    }
}
