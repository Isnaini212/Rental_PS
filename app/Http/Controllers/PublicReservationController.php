<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use App\Models\UnitPs;
use App\Services\PaymentReceiptService;
use App\Services\ReservationGraceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;

class PublicReservationController extends Controller
{
    public function __construct(
        protected ReservationGraceService $reservationGraceService,
        protected PaymentReceiptService $paymentReceiptService,
    ) {}

    public function create(Request $request): View
    {
        $units = UnitPs::orderBy('id_unit')->get();
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $validHours = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00'];

        // Determine real-time next available slot
        $nextHour = max(9, $now->hour + 1);
        $hasSlotsToday = $now->hour < 16;

        $defaultDate = $hasSlotsToday ? $today : $now->copy()->addDay()->toDateString();
        $defaultTime = $hasSlotsToday
            ? str_pad((string) $nextHour, 2, '0', STR_PAD_LEFT) . ':00'
            : '09:00';

        $selectedUnitId = $request->query('unit_id');
        if (! $selectedUnitId || ! $units->contains('id_unit', (int) $selectedUnitId)) {
            $selectedUnitId = $units->firstWhere('status_unit', 'Tersedia')?->id_unit
                ?? $units->first()?->id_unit;
        }

        $selectedDate = $request->query('tanggal', $defaultDate);
        if ($selectedDate < $today) {
            $selectedDate = $defaultDate;
        }

        $selectedTime = $request->query('jam', $defaultTime);
        if (! in_array($selectedTime, $validHours, true)) {
            $selectedTime = $defaultTime;
        }

        return view('public.reservasi', [
            'units' => $units,
            'today' => $today,
            'currentHour' => $now->hour,
            'hasSlotsToday' => $hasSlotsToday,
            'selectedUnitId' => (int) $selectedUnitId,
            'selectedDate' => $selectedDate,
            'selectedTime' => $selectedTime,
            'validHours' => $validHours,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'id_unit' => ['required', 'exists:unit_ps,id_unit'],
                'tanggal_booking' => ['required', 'date', 'after_or_equal:' . Carbon::now('Asia/Jakarta')->toDateString()],
                'jadwal_mulai' => ['required', 'date_format:H:i'],
                'durasi_jam' => ['required', 'integer', 'min:1', 'max:8'],
                'nama_pelanggan' => ['required', 'string', 'max:100'],
                'no_whatsapp' => ['required', 'string', 'min:9', 'max:20'],
                'metode_bayar' => ['required', 'in:Cash,QRIS'],
                'bukti_bayar' => ['required_if:metode_bayar,QRIS', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ],
            [
                'id_unit.required' => 'Silakan pilih unit PS3 terlebih dahulu.',
                'tanggal_booking.required' => 'Tanggal booking wajib diisi.',
                'tanggal_booking.after_or_equal' => 'Tanggal booking minimal hari ini.',
                'jadwal_mulai.required' => 'Jadwal mulai wajib dipilih.',
                'durasi_jam.required' => 'Durasi bermain wajib diisi.',
                'durasi_jam.min' => 'Durasi minimal 1 jam.',
                'durasi_jam.max' => 'Durasi maksimal 8 jam.',
                'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
                'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
                'no_whatsapp.min' => 'Nomor WhatsApp minimal 9 digit.',
                'metode_bayar.required' => 'Metode pembayaran wajib dipilih.',
                'bukti_bayar.required_if' => 'Bukti transfer QRIS wajib diunggah apabila memilih metode QRIS.',
                'bukti_bayar.image' => 'Bukti transfer harus berupa file gambar yang valid.',
                'bukti_bayar.mimes' => 'Format bukti transfer harus JPG, PNG, atau WEBP.',
                'bukti_bayar.max' => 'Ukuran file bukti transfer maksimal 2 MB.',
            ]
        );

        try {
            $reservasi = $this->reservationGraceService->createPublicReservation(
                $validated,
                $this->paymentReceiptService,
                $request->file('bukti_bayar')
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['jadwal_mulai' => $e->getMessage()]);
        }

        return redirect()->route('bukti-pembayaran.show', [
            'kode_reservasi' => $reservasi->kode_reservasi,
        ]);
    }

    public function showReceipt(string $kode_reservasi): View
    {
        $reservasi = Reservasi::with(['pelanggan', 'unitPs', 'pembayaran'])
            ->where('kode_reservasi', $kode_reservasi)
            ->first();

        return view('public.bukti-pembayaran', [
            'kodeReservasi' => $kode_reservasi,
            'reservasi' => $reservasi,
            'pembayaran' => $reservasi?->pembayaran->first(),
        ]);
    }

    public function downloadReceiptPdf(string $kode_reservasi): Response
    {
        $reservasi = Reservasi::with(['pelanggan', 'unitPs', 'pembayaran'])
            ->where('kode_reservasi', $kode_reservasi)
            ->firstOrFail();

        $pembayaran = $reservasi->pembayaran->first();

        $pdf = Pdf::loadView('public.bukti-pembayaran-pdf', [
            'reservasi' => $reservasi,
            'pembayaran' => $pembayaran,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Bukti-{$reservasi->kode_reservasi}.pdf");
    }
}
