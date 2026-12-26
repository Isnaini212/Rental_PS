<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use App\Services\PaymentReceiptService;
use App\Services\ReservationGraceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class CheckInController extends Controller
{
    public function __construct(
        protected ReservationGraceService $reservationGraceService,
        protected PaymentReceiptService $paymentReceiptService,
    ) {}

    public function index(Request $request): View
    {
        $this->reservationGraceService->batalkanReservasiOtomatis();

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $tanggal = $request->query('tanggal', $today);
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $kpiBase = Reservasi::query()
            ->when($tanggal !== 'all' && $tanggal !== '', fn ($q) => $q->whereDate('tanggal_booking', $tanggal));

        $kpi = [
            'menunggu' => (clone $kpiBase)->where('status_reservasi', 'Menunggu Check-in')->count(),
            'siap' => (clone $kpiBase)->where('status_reservasi', 'Siap Check-in')->count(),
            'sudah' => (clone $kpiBase)->where('status_reservasi', 'Sudah Check-in')->count(),
            'batal' => (clone $kpiBase)->where('status_reservasi', 'Batal Otomatis')->count(),
        ];

        $reservations = Reservasi::with(['pelanggan', 'unitPs', 'pembayaran.user'])
            ->when($tanggal !== 'all' && $tanggal !== '', fn ($q) => $q->whereDate('tanggal_booking', $tanggal))
            ->when($statusFilter !== '', fn ($q) => $q->where('status_reservasi', $statusFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_reservasi', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', function ($p) use ($search) {
                            $p->where('nama_pelanggan', 'like', "%{$search}%")
                                ->orWhere('no_whatsapp', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('jadwal_mulai')
            ->get();

        $notaToOpen = null;
        if (session('open_nota_id')) {
            $notaToOpen = Pembayaran::with(['reservasi.pelanggan', 'reservasi.unitPs', 'user'])
                ->where('id_pembayaran', session('open_nota_id'))
                ->where('status_pembayaran', 'Lunas')
                ->first();
        }

        $rowsJson = $reservations->map(function (Reservasi $r) {
            $pembayaran = $r->pembayaran->first();
            $endTime = $r->jadwal_mulai->copy()->addHours($r->durasi_jam);
            $graceDeadline = $r->jadwal_mulai->copy()->addMinutes(20);

            return [
                'id_reservasi' => $r->id_reservasi,
                'kode_reservasi' => $r->kode_reservasi,
                'nama_pelanggan' => $r->pelanggan->nama_pelanggan ?? '-',
                'no_whatsapp' => $r->pelanggan->no_whatsapp ?? '-',
                'nama_unit' => $r->unitPs->nama_unit ?? '-',
                'tanggal_booking' => $r->tanggal_booking->locale('id')->translatedFormat('d M Y'),
                'jadwal_mulai' => $r->jadwal_mulai->format('H:i'),
                'jadwal_selesai' => $endTime->format('H:i'),
                'jadwal_mulai_iso' => $r->jadwal_mulai->toIso8601String(),
                'jadwal_selesai_iso' => $endTime->toIso8601String(),
                'durasi_jam' => $r->durasi_jam,
                'status_reservasi' => $r->status_reservasi,
                'waktu_checkin' => $r->waktu_checkin ? $r->waktu_checkin->format('H:i') . ' WIB' : null,
                'grace_deadline_iso' => $graceDeadline->toIso8601String(),
                'grace_deadline_label' => $graceDeadline->format('H:i') . ' WIB',
                'id_pembayaran' => $pembayaran?->id_pembayaran,
                'kode_pembayaran' => $pembayaran?->kode_pembayaran,
                'no_nota' => $pembayaran?->no_nota,
                'metode_bayar' => $pembayaran?->metode_bayar ?? 'Cash',
                'jumlah_bayar' => (float) ($pembayaran?->jumlah_bayar ?? 0),
                'status_pembayaran' => $pembayaran?->status_pembayaran ?? 'Belum Bayar',
                'bukti_bayar_url' => $pembayaran?->bukti_bayar ? asset('storage/' . $pembayaran->bukti_bayar) : null,
                'tanggal_bayar_label' => $pembayaran?->tanggal_bayar
                    ? $pembayaran->tanggal_bayar->locale('id')->translatedFormat('d M Y, H:i')
                    : null,
                'kasir_nama' => $pembayaran?->user?->nama_user ?? Auth::user()?->nama_user ?? '-',
                'confirm_cash_url' => route('dashboard.check-in.confirm-cash', $r->id_reservasi),
                'verify_url' => route('dashboard.check-in.verify', $r->id_reservasi),
                'reject_url' => route('dashboard.check-in.reject', $r->id_reservasi),
                'cancel_url' => route('dashboard.check-in.cancel', $r->id_reservasi),
                'nota_pdf_url' => $pembayaran ? route('dashboard.nota.pdf', $pembayaran->id_pembayaran) : null,
            ];
        })->values();

        $initialNotaJson = null;
        if ($notaToOpen) {
            $res = $notaToOpen->reservasi;
            $initialNotaJson = [
                'id_pembayaran' => $notaToOpen->id_pembayaran,
                'no_nota' => $notaToOpen->no_nota,
                'tanggal_bayar_label' => $notaToOpen->tanggal_bayar?->locale('id')->translatedFormat('d M Y, H:i') ?? '-',
                'kasir_nama' => $notaToOpen->user?->nama_user ?? Auth::user()?->nama_user ?? '-',
                'nama_pelanggan' => $res?->pelanggan?->nama_pelanggan ?? '-',
                'layanan' => ($res?->unitPs?->nama_unit ?? '-') . ' (' . ($res?->durasi_jam ?? 1) . ' Jam)',
                'metode_bayar' => $notaToOpen->metode_bayar,
                'status_pembayaran' => $notaToOpen->status_pembayaran,
                'jumlah_bayar' => (float) $notaToOpen->jumlah_bayar,
                'nota_pdf_url' => route('dashboard.nota.pdf', $notaToOpen->id_pembayaran),
            ];
        }

        return view('dashboard.check-in', [
            'today' => $today,
            'tanggal' => $tanggal,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'kpi' => $kpi,
            'reservations' => $reservations,
            'rowsJson' => $rowsJson,
            'initialNotaJson' => $initialNotaJson,
        ]);
    }

    public function confirmCashPayment(Reservasi $reservasi): RedirectResponse
    {
        if (! in_array($reservasi->status_reservasi, ['Menunggu Check-in', 'Siap Check-in'], true)) {
            return back()->with('error', 'Reservasi ini tidak dalam status yang dapat dikonfirmasi pembayarannya.');
        }

        $pembayaran = $reservasi->pembayaran()->first();

        if (! $pembayaran || $pembayaran->metode_bayar !== 'Cash') {
            return back()->with('error', 'Konfirmasi pembayaran Cash hanya berlaku untuk metode Cash.');
        }

        if ($pembayaran->status_pembayaran === 'Lunas') {
            return back()->with('warning', "Pembayaran Cash {$reservasi->kode_reservasi} sudah lunas. Silakan lanjutkan check-in.");
        }

        DB::transaction(function () use ($reservasi) {
            $now = Carbon::now('Asia/Jakarta');
            $lockedReservasi = Reservasi::lockForUpdate()->findOrFail($reservasi->id_reservasi);

            $lockedPembayaran = Pembayaran::where('id_reservasi', $lockedReservasi->id_reservasi)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPembayaran->update([
                'id_user' => Auth::id(),
                'no_nota' => $lockedPembayaran->no_nota ?? $this->paymentReceiptService->generateReceiptNumber($now),
                'tanggal_bayar' => $now,
                'status_pembayaran' => 'Lunas',
            ]);

            $lockedReservasi->update([
                'status_reservasi' => 'Siap Check-in',
            ]);
        });

        return redirect()
            ->route('dashboard.check-in')
            ->with('success', "Pembayaran Cash {$reservasi->kode_reservasi} berhasil dikonfirmasi. Pelanggan kini siap check-in.");
    }

    public function verifyAndCheckIn(Request $request, Reservasi $reservasi): RedirectResponse
    {
        if (! in_array($reservasi->status_reservasi, ['Menunggu Check-in', 'Siap Check-in'], true)) {
            return back()->with('error', 'Reservasi ini tidak dalam status yang dapat di-check-in.');
        }

        $existingPayment = $reservasi->pembayaran()->first();
        if ($existingPayment && $existingPayment->metode_bayar === 'Cash' && $existingPayment->status_pembayaran !== 'Lunas') {
            return back()->with('error', 'Pembayaran Cash harus dikonfirmasi terlebih dahulu sebelum check-in.');
        }

        $now = Carbon::now('Asia/Jakarta');

        if ($now->hour < ReservationGraceService::OPERATING_START_HOUR || $now->hour >= ReservationGraceService::OPERATING_END_HOUR) {
            return back()->with('error', 'Check-in gagal: operasional toko sedang tutup (buka 09.00 - 17.00 WIB).');
        }

        if (! $this->reservationGraceService->isWithinOperatingHours($now, $reservasi->durasi_jam)) {
            return back()->with('error', 'Check-in gagal: durasi bermain akan melewati jam tutup operasional (17.00 WIB).');
        }

        $jadwalMulai = $reservasi->jadwal_mulai->copy()->setTimezone('Asia/Jakarta');
        $jadwalSelesai = $jadwalMulai->copy()->addHours($reservasi->durasi_jam);

        if ($now->greaterThanOrEqualTo($jadwalSelesai)) {
            return back()->with('error', "Check-in gagal: jadwal booking ini ({$jadwalMulai->format('H:i')} - {$jadwalSelesai->format('H:i')} WIB) sudah melewati jam selesai.");
        }

        $isEarlyCheckIn = $now->lt($jadwalMulai);
        if ($isEarlyCheckIn && ! $request->boolean('confirm_reschedule')) {
            return back()->with('error', "Jadwal booking {$reservasi->kode_reservasi} adalah {$jadwalMulai->locale('id')->translatedFormat('d M Y, H:i')} WIB. Konfirmasi manual diperlukan untuk memajukan jadwal ke waktu sekarang.");
        }

        try {
            $pembayaran = DB::transaction(function () use ($reservasi, $now, $isEarlyCheckIn) {
                $lockedReservasi = Reservasi::lockForUpdate()->findOrFail($reservasi->id_reservasi);
                $unit = UnitPs::lockForUpdate()->findOrFail($lockedReservasi->id_unit);

                if ($this->reservationGraceService->hasScheduleConflict($unit->id_unit, $now, $lockedReservasi->durasi_jam, $lockedReservasi->id_reservasi)) {
                    throw new InvalidArgumentException("Check-in gagal: unit {$unit->nama_unit} sedang digunakan atau bentrok dengan jadwal reservasi lain pada jam ini.");
                }

                $pembayaran = Pembayaran::where('id_reservasi', $lockedReservasi->id_reservasi)
                    ->lockForUpdate()
                    ->firstOrFail();

                $durasiMenit = $lockedReservasi->durasi_jam * 60;

                $sesi = SesiSewa::create([
                    'id_unit' => $unit->id_unit,
                    'id_pelanggan' => $lockedReservasi->id_pelanggan,
                    'id_reservasi' => $lockedReservasi->id_reservasi,
                    'id_user' => Auth::id(),
                    'waktu_mulai_aktual' => $now,
                    'durasi_menit' => $durasiMenit,
                    'sisa_menit' => $durasiMenit,
                    'status_sesi' => 'Berjalan',
                ]);

                $pembayaran->update([
                    'id_sesi' => $sesi->id_sesi,
                    'id_user' => $pembayaran->id_user ?? Auth::id(),
                    'no_nota' => $pembayaran->no_nota ?? $this->paymentReceiptService->generateReceiptNumber($now),
                    'tanggal_bayar' => $pembayaran->tanggal_bayar ?? $now,
                    'status_pembayaran' => 'Lunas',
                ]);

                $reservasiUpdate = [
                    'status_reservasi' => 'Sudah Check-in',
                    'waktu_checkin' => $now,
                ];

                if ($isEarlyCheckIn) {
                    $reservasiUpdate['tanggal_booking'] = $now->toDateString();
                    $reservasiUpdate['jadwal_mulai'] = $now;
                }

                $lockedReservasi->update($reservasiUpdate);

                $unit->update(['status_unit' => 'Sedang Digunakan']);

                return $pembayaran->fresh();
            });
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('dashboard.check-in')
            ->with('success', "Check-in {$reservasi->kode_reservasi} berhasil! Sesi bermain dimulai.")
            ->with('open_nota_id', $pembayaran->id_pembayaran);
    }

    public function rejectPayment(Reservasi $reservasi): RedirectResponse
    {
        $pembayaran = $reservasi->pembayaran()->first();

        if (! $pembayaran || $pembayaran->metode_bayar !== 'QRIS') {
            return back()->with('error', 'Penolakan bukti pembayaran hanya berlaku untuk metode QRIS.');
        }

        if ($pembayaran->status_pembayaran === 'Lunas') {
            return back()->with('error', 'Pembayaran yang sudah lunas tidak dapat ditolak.');
        }

        $pembayaran->update([
            'status_pembayaran' => 'Ditolak',
            'id_user' => Auth::id(),
        ]);

        return back()->with('warning', "Pembayaran QRIS {$reservasi->kode_reservasi} ditolak. Pelanggan dapat melunasi ulang atau reservasi dapat dibatalkan.");
    }

    public function cancel(Reservasi $reservasi): RedirectResponse
    {
        if ($reservasi->status_reservasi === 'Sudah Check-in') {
            return back()->with('error', 'Reservasi yang sudah check-in tidak dapat dibatalkan.');
        }

        DB::transaction(function () use ($reservasi) {
            $lockedReservasi = Reservasi::lockForUpdate()->findOrFail($reservasi->id_reservasi);
            $lockedReservasi->update(['status_reservasi' => 'Dibatalkan']);
            $this->reservationGraceService->releaseUnitIfIdle($lockedReservasi->id_unit);
        });

        return back()->with('success', "Reservasi {$reservasi->kode_reservasi} berhasil dibatalkan.");
    }

    public function notaPdf(Pembayaran $pembayaran): Response
    {
        if ($pembayaran->status_pembayaran !== 'Lunas') {
            abort(403, 'Nota hanya dapat dicetak untuk transaksi yang sudah berstatus Lunas.');
        }

        $pembayaran->load(['reservasi.pelanggan', 'reservasi.unitPs', 'sesiSewa.unitPs', 'sesiSewa.pelanggan', 'user']);

        $pdf = Pdf::loadView('dashboard.nota-pdf', [
            'pembayaran' => $pembayaran,
        ])->setPaper([0, 0, 226.77, 420], 'portrait');

        $filename = ($pembayaran->no_nota ?? $pembayaran->kode_pembayaran) . '.pdf';

        return $pdf->download("Nota-{$filename}");
    }
}
