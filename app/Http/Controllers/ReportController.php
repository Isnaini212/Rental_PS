<?php

namespace App\Http\Controllers;

use App\Services\ReportingService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportingService $reportingService,
    ) {}

    public function booking(Request $request): View
    {
        $validated = $request->validate(
            [
                'periode' => ['nullable', 'in:harian,mingguan,bulanan,custom'],
                'tanggal_mulai' => ['nullable', 'date'],
                'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
                'status' => ['nullable', 'string'],
                'q' => ['nullable', 'string', 'max:100'],
            ],
            [
                'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.',
            ]
        );

        $periode = $validated['periode'] ?? 'harian';
        $range = $this->reportingService->resolveDateRange(
            $periode,
            $validated['tanggal_mulai'] ?? null,
            $validated['tanggal_akhir'] ?? null
        );

        $status = $validated['status'] ?? '';
        $search = trim((string) ($validated['q'] ?? ''));

        $report = $this->reportingService->getBookingReport(
            $range['start'],
            $range['end'],
            $status,
            $search
        );

        return view('dashboard.laporan-booking', [
            'periode' => $periode,
            'tanggalMulai' => $range['start']->toDateString(),
            'tanggalAkhir' => $range['end']->toDateString(),
            'status' => $status,
            'search' => $search,
            'kpi' => $report['kpi'],
            'items' => $report['items'],
        ]);
    }

    public function exportBookingCsv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'in:harian,mingguan,bulanan,custom'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $range = $this->reportingService->resolveDateRange(
            $validated['periode'] ?? 'harian',
            $validated['tanggal_mulai'] ?? null,
            $validated['tanggal_akhir'] ?? null
        );

        $report = $this->reportingService->getBookingReport(
            $range['start'],
            $range['end'],
            $validated['status'] ?? '',
            trim((string) ($validated['q'] ?? '')),
            10,
            false
        );

        $filename = "laporan-booking-{$range['start']->toDateString()}-sd-{$range['end']->toDateString()}.csv";

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Kode Reservasi',
                'Tanggal Booking',
                'Jadwal Mulai',
                'Durasi (Jam)',
                'Unit PS3',
                'Nama Pelanggan',
                'No. WhatsApp',
                'Waktu Check-in',
                'Status Reservasi',
            ]);

            foreach ($report['items'] as $row) {
                fputcsv($handle, [
                    $row->kode_reservasi,
                    $row->tanggal_booking->format('Y-m-d'),
                    $row->jadwal_mulai->format('H:i') . ' WIB',
                    $row->durasi_jam,
                    $row->unitPs->nama_unit ?? '-',
                    $row->pelanggan->nama_pelanggan ?? '-',
                    $row->pelanggan->no_whatsapp ?? '-',
                    $row->waktu_checkin ? $row->waktu_checkin->format('H:i') . ' WIB' : '-',
                    $row->status_reservasi,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function transaksi(Request $request): View
    {
        $validated = $request->validate(
            [
                'periode' => ['nullable', 'in:harian,mingguan,bulanan,custom'],
                'tanggal_mulai' => ['nullable', 'date'],
                'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
                'metode' => ['nullable', 'in:Cash,QRIS'],
                'q' => ['nullable', 'string', 'max:100'],
            ],
            [
                'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.',
            ]
        );

        $periode = $validated['periode'] ?? 'harian';
        $range = $this->reportingService->resolveDateRange(
            $periode,
            $validated['tanggal_mulai'] ?? null,
            $validated['tanggal_akhir'] ?? null
        );

        $metode = $validated['metode'] ?? '';
        $search = trim((string) ($validated['q'] ?? ''));

        $report = $this->reportingService->getTransactionReport(
            $range['start'],
            $range['end'],
            $metode,
            $search
        );

        return view('dashboard.laporan-transaksi', [
            'periode' => $periode,
            'tanggalMulai' => $range['start']->toDateString(),
            'tanggalAkhir' => $range['end']->toDateString(),
            'metode' => $metode,
            'search' => $search,
            'kpi' => $report['kpi'],
            'items' => $report['items'],
        ]);
    }

    public function exportTransaksiCsv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'in:harian,mingguan,bulanan,custom'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'metode' => ['nullable', 'in:Cash,QRIS'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $range = $this->reportingService->resolveDateRange(
            $validated['periode'] ?? 'harian',
            $validated['tanggal_mulai'] ?? null,
            $validated['tanggal_akhir'] ?? null
        );

        $report = $this->reportingService->getTransactionReport(
            $range['start'],
            $range['end'],
            $validated['metode'] ?? '',
            trim((string) ($validated['q'] ?? '')),
            10,
            false
        );

        $filename = "laporan-transaksi-{$range['start']->toDateString()}-sd-{$range['end']->toDateString()}.csv";

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Kode Pembayaran',
                'No. Nota',
                'Waktu Transaksi',
                'Pelanggan',
                'Jenis Layanan',
                'Unit PS3',
                'Metode Bayar',
                'Petugas Kasir',
                'Nominal (Rp)',
                'Status',
            ]);

            foreach ($report['items'] as $row) {
                $pelanggan = $row->reservasi?->pelanggan?->nama_pelanggan
                    ?? $row->sesiSewa?->pelanggan?->nama_pelanggan
                    ?? 'Walk-in';
                $unit = $row->reservasi?->unitPs?->nama_unit
                    ?? $row->sesiSewa?->unitPs?->nama_unit
                    ?? '-';

                if ($row->penambahanWaktu) {
                    $layanan = "Tambah Waktu (+{$row->penambahanWaktu->tambahan_menit} Menit)";
                } elseif ($row->reservasi) {
                    $layanan = "Reservasi Check-in ({$row->reservasi->kode_reservasi})";
                } else {
                    $layanan = 'Sesi Walk-in';
                }

                fputcsv($handle, [
                    $row->kode_pembayaran,
                    $row->no_nota ?? '-',
                    $row->tanggal_bayar?->format('Y-m-d H:i') . ' WIB',
                    $pelanggan,
                    $layanan,
                    $unit,
                    $row->metode_bayar,
                    $row->user?->nama_user ?? '-',
                    (float) $row->jumlah_bayar,
                    $row->status_pembayaran,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
