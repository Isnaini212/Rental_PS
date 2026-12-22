<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReservationGraceService
{
    public const OPERATING_START_HOUR = 9;

    public const OPERATING_END_HOUR = 17;

    public function generateBookingCode(?Carbon $date = null): string
    {
        $targetDate = ($date ?? Carbon::now('Asia/Jakarta'))->format('Ymd');
        $prefix = "RSV-{$targetDate}-";

        $lastCode = Reservasi::where('kode_reservasi', 'like', "{$prefix}%")
            ->orderByDesc('kode_reservasi')
            ->value('kode_reservasi');

        $nextSequence = $lastCode ? ((int) substr($lastCode, -3)) + 1 : 1;

        return $prefix . str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
    }

    public function isWithinOperatingHours(Carbon $jadwalMulai, int $durasiJam): bool
    {
        $start = $jadwalMulai->copy()->setTimezone('Asia/Jakarta');
        $end = $start->copy()->addHours($durasiJam);

        $openTime = $start->copy()->setTime(self::OPERATING_START_HOUR, 0, 0);
        $closeTime = $start->copy()->setTime(self::OPERATING_END_HOUR, 0, 0);

        return $start->greaterThanOrEqualTo($openTime) && $end->lessThanOrEqualTo($closeTime);
    }

    public function hasScheduleConflict(int $idUnit, Carbon $jadwalMulai, int $durasiJam, ?int $excludeReservasiId = null): bool
    {
        $requestedEnd = $jadwalMulai->copy()->addHours($durasiJam);

        $existingReservations = Reservasi::where('id_unit', $idUnit)
            ->whereDate('tanggal_booking', $jadwalMulai->toDateString())
            ->whereIn('status_reservasi', ['Menunggu Check-in', 'Siap Check-in', 'Sudah Check-in'])
            ->when($excludeReservasiId, fn ($q) => $q->where('id_reservasi', '!=', $excludeReservasiId))
            ->get();

        foreach ($existingReservations as $existing) {
            $existingStart = $existing->jadwal_mulai;
            $existingEnd = $existingStart->copy()->addHours($existing->durasi_jam);

            if ($jadwalMulai->lt($existingEnd) && $requestedEnd->gt($existingStart)) {
                return true;
            }
        }

        $activeSessions = SesiSewa::where('id_unit', $idUnit)
            ->where('status_sesi', 'Berjalan')
            ->get();

        foreach ($activeSessions as $sesi) {
            $sesiStart = $sesi->waktu_mulai_aktual;
            $sesiEnd = $sesiStart->copy()->addMinutes($sesi->durasi_menit);

            if ($jadwalMulai->lt($sesiEnd) && $requestedEnd->gt($sesiStart)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPublicReservation(
        array $data,
        PaymentReceiptService $paymentService,
        ?UploadedFile $buktiQris = null
    ): Reservasi {
        $jadwalMulai = Carbon::createFromFormat(
            'Y-m-d H:i',
            $data['tanggal_booking'] . ' ' . $data['jadwal_mulai'],
            'Asia/Jakarta'
        );
        $durasiJam = (int) $data['durasi_jam'];

        if (! $this->isWithinOperatingHours($jadwalMulai, $durasiJam)) {
            throw new InvalidArgumentException('Jam selesai bermain tidak boleh melebihi jam operasional (09.00 - 17.00 WIB).');
        }

        return DB::transaction(function () use ($data, $jadwalMulai, $durasiJam, $paymentService, $buktiQris) {
            $unit = UnitPs::lockForUpdate()->findOrFail($data['id_unit']);

            if ($this->hasScheduleConflict($unit->id_unit, $jadwalMulai, $durasiJam)) {
                throw new InvalidArgumentException("Slot jadwal {$jadwalMulai->format('H:i')} - {$jadwalMulai->copy()->addHours($durasiJam)->format('H:i')} WIB pada {$unit->nama_unit} sudah terisi. Silakan pilih unit atau jam lain.");
            }

            $pelanggan = Pelanggan::create([
                'nama_pelanggan' => trim($data['nama_pelanggan']),
                'no_whatsapp' => trim($data['no_whatsapp']),
            ]);

            $now = Carbon::now('Asia/Jakarta');
            $isQris = $data['metode_bayar'] === 'QRIS';
            $buktiPath = null;

            if ($isQris && $buktiQris) {
                $buktiPath = $buktiQris->store('bukti-qris', 'public');
            }

            $reservasi = Reservasi::create([
                'kode_reservasi' => $this->generateBookingCode($now),
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'id_unit' => $unit->id_unit,
                'tanggal_booking' => $jadwalMulai->toDateString(),
                'jadwal_mulai' => $jadwalMulai,
                'durasi_jam' => $durasiJam,
                'status_reservasi' => $isQris ? 'Siap Check-in' : 'Menunggu Check-in',
                'waktu_checkin' => null,
            ]);

            $totalBiaya = round($durasiJam * (float) $unit->tarif_per_jam, 2);

            Pembayaran::create([
                'kode_pembayaran' => $paymentService->generatePaymentCode($now),
                'no_nota' => null,
                'id_reservasi' => $reservasi->id_reservasi,
                'id_sesi' => null,
                'id_penambahan' => null,
                'id_user' => null,
                'tanggal_bayar' => $isQris ? $now : null,
                'metode_bayar' => $data['metode_bayar'],
                'jumlah_bayar' => $totalBiaya,
                'status_pembayaran' => $isQris ? 'Menunggu Verifikasi' : 'Belum Bayar',
                'bukti_bayar' => $buktiPath,
            ]);

            if ($jadwalMulai->isSameDay($now) && $unit->status_unit === 'Tersedia') {
                $unit->update(['status_unit' => 'Dipesan']);
            }

            return $reservasi->load(['pelanggan', 'unitPs', 'pembayaran']);
        });
    }

    public function batalkanReservasiOtomatis(int $graceMinutes = 20): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $cancelledCount = 0;

        DB::transaction(function () use ($now, $graceMinutes, &$cancelledCount) {
            $expiredCashReservations = Reservasi::with(['unitPs', 'pembayaran'])
                ->where('status_reservasi', 'Menunggu Check-in')
                ->whereHas('pembayaran', fn ($q) => $q->where('metode_bayar', 'Cash'))
                ->get();

            foreach ($expiredCashReservations as $reservasi) {
                $expiryThreshold = $reservasi->jadwal_mulai->copy()->addMinutes($graceMinutes);

                if ($now->greaterThan($expiryThreshold)) {
                    $reservasi->update(['status_reservasi' => 'Batal Otomatis']);
                    $this->releaseUnitIfIdle($reservasi->id_unit);
                    $cancelledCount++;
                }
            }
        });

        return $cancelledCount;
    }

    public function releaseUnitIfIdle(int $idUnit): void
    {
        $unit = UnitPs::lockForUpdate()->find($idUnit);
        if (! $unit || $unit->status_unit !== 'Dipesan') {
            return;
        }

        $hasActiveSession = SesiSewa::where('id_unit', $idUnit)
            ->where('status_sesi', 'Berjalan')
            ->exists();

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $hasOtherActiveBooking = Reservasi::where('id_unit', $idUnit)
            ->whereDate('tanggal_booking', $today)
            ->whereIn('status_reservasi', ['Menunggu Check-in', 'Siap Check-in'])
            ->exists();

        if (! $hasActiveSession && ! $hasOtherActiveBooking) {
            $unit->update(['status_unit' => 'Tersedia']);
        }
    }

    public function processGraceWindows(int $graceMinutes = 20): int
    {
        $cancelled = $this->batalkanReservasiOtomatis($graceMinutes);
        $now = Carbon::now('Asia/Jakarta');
        $updatedCount = $cancelled;

        DB::transaction(function () use ($now, &$updatedCount) {
            $waitingReservations = Reservasi::where('status_reservasi', 'Menunggu Check-in')->get();

            foreach ($waitingReservations as $reservasi) {
                $readyThreshold = $reservasi->jadwal_mulai->copy()->subMinutes(15);

                if ($now->greaterThanOrEqualTo($readyThreshold) && $now->lessThanOrEqualTo($reservasi->jadwal_mulai->copy()->addMinutes(20))) {
                    // Only promote Cash to Siap Check-in? Wait: Cash stays 'Menunggu Check-in' until paid/checked-in or keep Cash 'Menunggu Check-in' so auto-cancel can still catch it!
                    // IMPORTANT: Do NOT change Cash to 'Siap Check-in' before check-in, because auto-cancel checks status_reservasi = 'Menunggu Check-in' for Cash!
                }
            }
        });

        return $updatedCount;
    }
}
