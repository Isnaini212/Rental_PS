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

    /**
     * @return array{periode: string, start: Carbon, end: Carbon}
     */
    public function resolveDateRange(string $periode, ?string $tanggalMulai = null, ?string $tanggalAkhir = null): array
    {
        $now = Carbon::now('Asia/Jakarta');

        if ($tanggalMulai && $tanggalAkhir) {
            return [
                'periode' => $periode,
                'start' => Carbon::parse($tanggalMulai, 'Asia/Jakarta')->startOfDay(),
                'end' => Carbon::parse($tanggalAkhir, 'Asia/Jakarta')->endOfDay(),
            ];
        }

        return match ($periode) {
            'mingguan' => [
                'periode' => 'mingguan',
                'start' => $now->copy()->startOfWeek()->startOfDay(),
                'end' => $now->copy()->endOfWeek()->endOfDay(),
            ],
            'bulanan' => [
                'periode' => 'bulanan',
                'start' => $now->copy()->startOfMonth()->startOfDay(),
                'end' => $now->copy()->endOfMonth()->endOfDay(),
            ],
            default => [
                'periode' => 'harian',
                'start' => $now->copy()->startOfDay(),
                'end' => $now->copy()->endOfDay(),
            ],
        };
    }

    /**
     * @return array{kpi: array<string, mixed>, items: mixed}
     */
    public function getBookingReport(
        Carbon $startDate,
        Carbon $endDate,
        ?string $status = null,
        ?string $search = null,
        int $perPage = 10,
        bool $paginate = true
    ): array {
        $baseQuery = Reservasi::with(['pelanggan', 'unitPs', 'pembayaran'])
            ->whereDate('tanggal_booking', '>=', $startDate->toDateString())
            ->whereDate('tanggal_booking', '<=', $endDate->toDateString())
            ->when($status !== null && $status !== '', fn ($q) => $q->where('status_reservasi', $status))
            ->when($search !== null && $search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_reservasi', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', function ($p) use ($search) {
                            $p->where('nama_pelanggan', 'like', "%{$search}%")
                                ->orWhere('no_whatsapp', 'like', "%{$search}%");
                        });
                });
            });

        $totalReservasi = (clone $baseQuery)->count();
        $sudahCheckIn = (clone $baseQuery)->where('status_reservasi', 'Sudah Check-in')->count();
        $batalOtomatis = (clone $baseQuery)->where('status_reservasi', 'Batal Otomatis')->count();

        $persentaseHadir = $totalReservasi > 0
            ? round(($sudahCheckIn / $totalReservasi) * 100, 1)
            : 0;

        $ordered = (clone $baseQuery)
            ->orderByDesc('tanggal_booking')
            ->orderByDesc('jadwal_mulai');

        return [
            'kpi' => [
                'total_reservasi' => $totalReservasi,
                'sudah_checkin' => $sudahCheckIn,
                'persentase_hadir' => $persentaseHadir,
                'batal_otomatis' => $batalOtomatis,
            ],
            'items' => $paginate
                ? $ordered->paginate($perPage)->withQueryString()
                : $ordered->get(),
        ];
    }

    /**
     * @return array{kpi: array<string, mixed>, items: mixed}
     */
    public function getTransactionReport(
        Carbon $startDate,
        Carbon $endDate,
        ?string $metode = null,
        ?string $search = null,
        int $perPage = 10,
        bool $paginate = true
    ): array {
        $baseQuery = Pembayaran::with([
            'reservasi.pelanggan',
            'reservasi.unitPs',
            'sesiSewa.pelanggan',
            'sesiSewa.unitPs',
            'penambahanWaktu',
            'user',
        ])
            ->where('status_pembayaran', 'Lunas')
            ->whereBetween('tanggal_bayar', [
                $startDate->copy()->startOfDay(),
                $endDate->copy()->endOfDay(),
            ])
            ->when($metode !== null && $metode !== '', fn ($q) => $q->where('metode_bayar', $metode))
            ->when($search !== null && $search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_pembayaran', 'like', "%{$search}%")
                        ->orWhere('no_nota', 'like', "%{$search}%")
                        ->orWhereHas('reservasi.pelanggan', fn ($p) => $p->where('nama_pelanggan', 'like', "%{$search}%"))
                        ->orWhereHas('sesiSewa.pelanggan', fn ($p) => $p->where('nama_pelanggan', 'like', "%{$search}%"));
                });
            });

        $allMatching = (clone $baseQuery)->get();

        $totalPendapatan = (float) $allMatching->sum('jumlah_bayar');
        $cashRows = $allMatching->where('metode_bayar', 'Cash');
        $qrisRows = $allMatching->where('metode_bayar', 'QRIS');

        $cashPendapatan = (float) $cashRows->sum('jumlah_bayar');
        $qrisPendapatan = (float) $qrisRows->sum('jumlah_bayar');

        $calcHours = function ($rows): float {
            $hours = 0.0;
            foreach ($rows as $row) {
                if ($row->penambahanWaktu) {
                    $hours += $row->penambahanWaktu->tambahan_menit / 60;
                } elseif ($row->reservasi) {
                    $hours += $row->reservasi->durasi_jam;
                } elseif ($row->sesiSewa) {
                    $hours += $row->sesiSewa->durasi_menit / 60;
                } else {
                    $hours += ((float) $row->jumlah_bayar) / 5000;
                }
            }

            return round($hours, 1);
        };

        $cashPersen = $totalPendapatan > 0 ? round(($cashPendapatan / $totalPendapatan) * 100, 1) : 0;
        $qrisPersen = $totalPendapatan > 0 ? round(($qrisPendapatan / $totalPendapatan) * 100, 1) : 0;

        $ordered = (clone $baseQuery)->orderByDesc('tanggal_bayar');

        return [
            'kpi' => [
                'total_pendapatan' => $totalPendapatan,
                'total_jam' => $calcHours($allMatching),
                'cash_pendapatan' => $cashPendapatan,
                'cash_jam' => $calcHours($cashRows),
                'cash_persen' => $cashPersen,
                'cash_count' => $cashRows->count(),
                'qris_pendapatan' => $qrisPendapatan,
                'qris_jam' => $calcHours($qrisRows),
                'qris_persen' => $qrisPersen,
                'qris_count' => $qrisRows->count(),
                'jumlah_transaksi' => $allMatching->count(),
            ],
            'items' => $paginate
                ? $ordered->paginate($perPage)->withQueryString()
                : $ordered->get(),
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
