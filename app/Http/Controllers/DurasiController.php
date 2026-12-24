<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use App\Services\PaymentReceiptService;
use App\Services\ReservationGraceService;
use App\Services\UnitSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class DurasiController extends Controller
{
    public function __construct(
        protected UnitSessionService $unitSessionService,
        protected ReservationGraceService $reservationGraceService,
        protected PaymentReceiptService $paymentReceiptService,
    ) {}

    public function index(): View
    {
        $payload = $this->buildPayload();

        $initialNotaJson = null;
        if (session('open_nota_id')) {
            $nota = Pembayaran::with(['reservasi.pelanggan', 'reservasi.unitPs', 'sesiSewa.pelanggan', 'sesiSewa.unitPs', 'penambahanWaktu', 'user'])
                ->where('id_pembayaran', session('open_nota_id'))
                ->where('status_pembayaran', 'Lunas')
                ->first();

            if ($nota) {
                $initialNotaJson = $this->formatNota($nota);
            }
        }

        return view('dashboard.durasi', [
            'initialData' => $payload,
            'initialNotaJson' => $initialNotaJson,
        ]);
    }

    public function status(): JsonResponse
    {
        return response()->json($this->buildPayload());
    }

    public function startWalkIn(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'id_unit' => ['required', 'exists:unit_ps,id_unit'],
                'nama_pelanggan' => ['required', 'string', 'max:100'],
                'no_whatsapp' => ['nullable', 'string', 'max:20'],
                'durasi_jam' => ['required', 'integer', 'min:1', 'max:12'],
                'metode_bayar' => ['required', 'in:Cash,QRIS'],
            ],
            [
                'id_unit.required' => 'Unit PS3 wajib dipilih.',
                'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
                'durasi_jam.required' => 'Durasi bermain wajib diisi.',
                'durasi_jam.min' => 'Durasi bermain minimal 1 jam.',
                'metode_bayar.required' => 'Metode pembayaran wajib dipilih.',
            ]
        );

        $unit = UnitPs::findOrFail($validated['id_unit']);

        try {
            $result = $this->unitSessionService->startWalkInWithPayment(
                $unit,
                [
                    'nama_pelanggan' => $validated['nama_pelanggan'],
                    'no_whatsapp' => $validated['no_whatsapp'] ?? null,
                ],
                (int) $validated['durasi_jam'],
                $validated['metode_bayar'],
                Auth::user(),
                $this->paymentReceiptService
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('dashboard.durasi')
            ->with('success', "Sesi walk-in {$unit->nama_unit} berhasil dimulai.")
            ->with('open_nota_id', $result['pembayaran']->id_pembayaran);
    }

    public function extend(Request $request, SesiSewa $sesi): RedirectResponse
    {
        $validated = $request->validate(
            [
                'tambahan_menit' => ['required', 'integer', 'min:1'],
                'metode_bayar' => ['required', 'in:Cash,QRIS'],
            ],
            [
                'tambahan_menit.required' => 'Tambahan durasi wajib diisi.',
                'tambahan_menit.min' => 'Tambahan durasi harus lebih dari 0 menit.',
                'metode_bayar.required' => 'Metode pembayaran wajib dipilih.',
            ]
        );

        try {
            $result = $this->unitSessionService->extendSessionWithPayment(
                $sesi,
                (int) $validated['tambahan_menit'],
                $validated['metode_bayar'],
                Auth::user(),
                $this->paymentReceiptService
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('dashboard.durasi')
            ->with('success', "Berhasil menambah {$validated['tambahan_menit']} menit pada {$sesi->unitPs->nama_unit}.")
            ->with('open_nota_id', $result['pembayaran']->id_pembayaran);
    }

    public function stopEarly(SesiSewa $sesi): RedirectResponse
    {
        if ($sesi->status_sesi !== 'Berjalan') {
            return back()->with('error', 'Sesi ini sudah tidak berjalan.');
        }

        $updated = $this->unitSessionService->finishSession($sesi, true);

        return redirect()
            ->route('dashboard.durasi')
            ->with('warning', "Sesi {$sesi->unitPs->nama_unit} dihentikan lebih awal (sisa {$updated->sisa_menit} menit disimpan tanpa refund).");
    }

    public function finish(SesiSewa $sesi): RedirectResponse
    {
        if ($sesi->status_sesi !== 'Berjalan') {
            return back()->with('error', 'Sesi ini sudah tidak berjalan.');
        }

        $this->unitSessionService->finishSession($sesi, false);

        return redirect()
            ->route('dashboard.durasi')
            ->with('success', "Sesi {$sesi->unitPs->nama_unit} telah diselesaikan.");
    }

    public function resume(Request $request, SesiSewa $sesi): RedirectResponse
    {
        $validated = $request->validate(
            [
                'id_unit' => ['required', 'exists:unit_ps,id_unit'],
            ],
            [
                'id_unit.required' => 'Unit PS3 tujuan wajib dipilih.',
                'id_unit.exists' => 'Unit PS3 tujuan tidak ditemukan.',
            ]
        );

        $unit = UnitPs::findOrFail($validated['id_unit']);

        try {
            $sesiBaru = $this->unitSessionService->lanjutkanSesi($sesi, $unit, Auth::user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $namaPelanggan = $sesi->pelanggan?->nama_pelanggan ?? 'Walk-in';

        return redirect()
            ->route('dashboard.durasi')
            ->with('success', "Sesi {$namaPelanggan} berhasil dilanjutkan di {$unit->nama_unit} selama {$sesiBaru->durasi_menit} menit tanpa pembayaran ulang.");
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildPayload(): array
    {
        $this->unitSessionService->syncExpiredSessions();
        $this->reservationGraceService->batalkanReservasiOtomatis();

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        $units = UnitPs::orderBy('id_unit')->get();

        $activeSessions = SesiSewa::with(['pelanggan', 'pembayaran' => fn ($q) => $q->where('status_pembayaran', 'Lunas')->latest('id_pembayaran')])
            ->where('status_sesi', 'Berjalan')
            ->get()
            ->keyBy('id_unit');

        $todayReservations = Reservasi::with(['pelanggan', 'pembayaran'])
            ->whereDate('tanggal_booking', $today)
            ->get();

        $activeBookingsByUnit = $todayReservations
            ->whereIn('status_reservasi', ['Menunggu Check-in', 'Siap Check-in'])
            ->sortBy('jadwal_mulai')
            ->groupBy('id_unit');

        $unitCards = $units->map(function (UnitPs $unit) use ($activeSessions, $activeBookingsByUnit) {
            $sesi = $activeSessions->get($unit->id_unit);
            $booking = $activeBookingsByUnit->get($unit->id_unit)?->first();

            $sessionData = null;
            if ($unit->status_unit === 'Sedang Digunakan' && $sesi) {
                $endTime = $sesi->waktu_mulai_aktual->copy()->addMinutes($sesi->durasi_menit);
                $paidNota = $sesi->pembayaran->first();

                $sessionData = [
                    'id_sesi' => $sesi->id_sesi,
                    'nama_pelanggan' => $sesi->pelanggan->nama_pelanggan ?? 'Walk-in',
                    'mulai_label' => $sesi->waktu_mulai_aktual->format('H:i') . ' WIB',
                    'selesai_label' => $endTime->format('H:i') . ' WIB',
                    'end_iso' => $endTime->toIso8601String(),
                    'durasi_menit' => $sesi->durasi_menit,
                    'sisa_menit' => $this->unitSessionService->calculateRemainingMinutes($sesi),
                    'metode_bayar' => $paidNota?->metode_bayar ?? 'Cash',
                    'pembayaran_label' => $paidNota ? 'Lunas ' . $paidNota->metode_bayar : 'Sisa Waktu (Tanpa Bayar)',
                    'extend_url' => route('dashboard.durasi.extend', $sesi->id_sesi),
                    'stop_early_url' => route('dashboard.durasi.stop-early', $sesi->id_sesi),
                    'finish_url' => route('dashboard.durasi.finish', $sesi->id_sesi),
                    'nota' => $paidNota ? $this->formatNota($paidNota) : null,
                ];
            }

            $bookingData = null;
            if ($unit->status_unit === 'Dipesan' && $booking) {
                $pembayaran = $booking->pembayaran->first();
                $endSlot = $booking->jadwal_mulai->copy()->addHours($booking->durasi_jam);
                $graceDeadline = $booking->jadwal_mulai->copy()->addMinutes(20);

                $bookingData = [
                    'id_reservasi' => $booking->id_reservasi,
                    'kode_reservasi' => $booking->kode_reservasi,
                    'nama_pelanggan' => $booking->pelanggan->nama_pelanggan ?? '-',
                    'jadwal_label' => $booking->jadwal_mulai->format('H:i') . ' - ' . $endSlot->format('H:i') . ' WIB (' . $booking->durasi_jam . ' Jam)',
                    'metode_bayar' => $pembayaran?->metode_bayar ?? 'Cash',
                    'status_pembayaran' => $pembayaran?->status_pembayaran ?? 'Belum Bayar',
                    'grace_deadline_iso' => $graceDeadline->toIso8601String(),
                    'grace_deadline_label' => $graceDeadline->format('H:i') . ' WIB',
                    'check_in_url' => route('dashboard.check-in', ['q' => $booking->kode_reservasi]),
                ];
            }

            return [
                'id_unit' => $unit->id_unit,
                'nama_unit' => $unit->nama_unit,
                'jenis_unit' => $unit->jenis_unit,
                'tarif_per_jam' => (float) $unit->tarif_per_jam,
                'tarif_label' => 'Rp ' . number_format((float) $unit->tarif_per_jam, 0, ',', '.') . ' / jam',
                'status_unit' => $unit->status_unit,
                'sesi' => $sessionData,
                'booking' => $bookingData,
            ];
        })->values();

        $savedSessions = SesiSewa::with(['pelanggan', 'unitPs'])
            ->where('status_sesi', 'Berhenti Awal')
            ->where('sisa_menit', '>', 0)
            ->orderByDesc('updated_at')
            ->orderByDesc('id_sesi')
            ->get()
            ->map(function (SesiSewa $sesi) {
                return [
                    'id_sesi' => $sesi->id_sesi,
                    'nama_pelanggan' => $sesi->pelanggan->nama_pelanggan ?? 'Walk-in',
                    'no_whatsapp' => $sesi->pelanggan->no_whatsapp ?? '-',
                    'unit_asal' => $sesi->unitPs->nama_unit ?? '-',
                    'sisa_menit' => (int) $sesi->sisa_menit,
                    'berhenti_label' => $sesi->updated_at?->locale('id')->translatedFormat('d M Y, H:i') . ' WIB',
                    'resume_url' => route('dashboard.durasi.resume', $sesi->id_sesi),
                ];
            })
            ->values();

        return [
            'updated_at' => $now->format('H:i:s') . ' WIB',
            'kpi' => [
                'total_units' => $units->count(),
                'aktif' => $units->where('status_unit', 'Sedang Digunakan')->count(),
                'tersedia' => $units->where('status_unit', 'Tersedia')->count(),
                'dipesan' => $units->where('status_unit', 'Dipesan')->count(),
                'grace_period' => $todayReservations
                    ->where('status_reservasi', 'Menunggu Check-in')
                    ->filter(fn (Reservasi $r) => ($r->pembayaran->first()?->metode_bayar ?? 'Cash') === 'Cash')
                    ->count(),
                'total_booking' => $todayReservations->count(),
                'sisa_waktu_tersimpan' => $savedSessions->count(),
            ],
            'units' => $unitCards,
            'saved_sessions' => $savedSessions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatNota(Pembayaran $nota): array
    {
        $nota->loadMissing(['reservasi.pelanggan', 'reservasi.unitPs', 'sesiSewa.pelanggan', 'sesiSewa.unitPs', 'penambahanWaktu', 'user']);

        $res = $nota->reservasi;
        $sesi = $nota->sesiSewa;
        $pelanggan = $res?->pelanggan?->nama_pelanggan ?? $sesi?->pelanggan?->nama_pelanggan ?? 'Walk-in';
        $unit = $res?->unitPs?->nama_unit ?? $sesi?->unitPs?->nama_unit ?? '-';

        if ($nota->penambahanWaktu) {
            $layanan = "{$unit} (+{$nota->penambahanWaktu->tambahan_menit} Menit)";
        } elseif ($res) {
            $layanan = "{$unit} ({$res->durasi_jam} Jam)";
        } else {
            $jam = $sesi ? round($sesi->durasi_menit / 60, 1) : 1;
            $layanan = "{$unit} ({$jam} Jam)";
        }

        return [
            'id_pembayaran' => $nota->id_pembayaran,
            'no_nota' => $nota->no_nota,
            'tanggal_bayar_label' => $nota->tanggal_bayar?->locale('id')->translatedFormat('d M Y, H:i') ?? '-',
            'kasir_nama' => $nota->user?->nama_user ?? Auth::user()?->nama_user ?? '-',
            'nama_pelanggan' => $pelanggan,
            'layanan' => $layanan,
            'metode_bayar' => $nota->metode_bayar,
            'status_pembayaran' => $nota->status_pembayaran,
            'jumlah_bayar' => (float) $nota->jumlah_bayar,
            'nota_pdf_url' => route('dashboard.nota.pdf', $nota->id_pembayaran),
        ];
    }
}
