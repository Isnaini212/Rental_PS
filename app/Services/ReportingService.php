<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use Illuminate\Support\Carbon;

class ReportingService
{
    public function getDailySummary(?Carbon $date = null): array
    {
        $targetDate = ($date ?? Carbon::now('Asia/Jakarta'))->toDateString();

        $paidQuery = Pembayaran::whereDate('tanggal_bayar', $targetDate)
            ->where('status_pembayaran', 'Lunas');

        return [
            'tanggal' => $targetDate,
            'total_unit' => UnitPs::count(),
            'unit_tersedia' => UnitPs::where('status_unit', 'Tersedia')->count(),
            'unit_digunakan' => UnitPs::where('status_unit', 'Sedang Digunakan')->count(),
            'total_pendapatan' => (float) (clone $paidQuery)->sum('jumlah_bayar'),
            'pendapatan_cash' => (float) (clone $paidQuery)->where('metode_bayar', 'Cash')->sum('jumlah_bayar'),
            'pendapatan_qris' => (float) (clone $paidQuery)->where('metode_bayar', 'QRIS')->sum('jumlah_bayar'),
            'jumlah_transaksi_lunas' => (clone $paidQuery)->count(),
            'menunggu_verifikasi_qris' => Pembayaran::where('status_pembayaran', 'Menunggu Verifikasi')->count(),
            'total_sesi' => SesiSewa::whereDate('waktu_mulai_aktual', $targetDate)->count(),
            'total_reservasi' => Reservasi::whereDate('tanggal_booking', $targetDate)->count(),
        ];
    }

    public function getRevenueReport(Carbon $startDate, Carbon $endDate): array
    {
        $transactions = Pembayaran::with(['reservasi.pelanggan', 'sesiSewa.unitPs', 'user'])
            ->where('status_pembayaran', 'Lunas')
            ->whereBetween('tanggal_bayar', [
                $startDate->copy()->startOfDay(),
                $endDate->copy()->endOfDay(),
            ])
            ->orderByDesc('tanggal_bayar')
            ->get();

        return [
            'periode_mulai' => $startDate->toDateString(),
            'periode_selesai' => $endDate->toDateString(),
            'total_pendapatan' => (float) $transactions->sum('jumlah_bayar'),
            'total_cash' => (float) $transactions->where('metode_bayar', 'Cash')->sum('jumlah_bayar'),
            'total_qris' => (float) $transactions->where('metode_bayar', 'QRIS')->sum('jumlah_bayar'),
            'jumlah_transaksi' => $transactions->count(),
            'transaksi' => $transactions,
        ];
    }

    public function getUnitUtilization(Carbon $startDate, Carbon $endDate): array
    {
        return UnitPs::withCount([
            'sesiSewa as total_sesi' => function ($query) use ($startDate, $endDate) {
                $query->whereBetween('waktu_mulai_aktual', [
                    $startDate->copy()->startOfDay(),
                    $endDate->copy()->endOfDay(),
                ]);
            },
        ])
            ->withSum([
                'sesiSewa as total_menit' => function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('waktu_mulai_aktual', [
                        $startDate->copy()->startOfDay(),
                        $endDate->copy()->endOfDay(),
                    ]);
                },
            ], 'durasi_menit')
            ->get()
            ->map(function (UnitPs $unit) {
                return [
                    'id_unit' => $unit->id_unit,
                    'nama_unit' => $unit->nama_unit,
                    'jenis_unit' => $unit->jenis_unit,
                    'total_sesi' => (int) ($unit->total_sesi ?? 0),
                    'total_jam' => round(((int) ($unit->total_menit ?? 0)) / 60, 2),
                ];
            })
            ->all();
    }
}
