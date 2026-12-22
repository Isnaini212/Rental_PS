<?php

namespace App\Services;

use App\Models\Reservasi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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

        return false;
    }

    public function processGraceWindows(int $graceMinutes = 15): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $updatedCount = 0;

        DB::transaction(function () use ($now, $graceMinutes, &$updatedCount) {
            $pendingReservations = Reservasi::with('unitPs')
                ->whereIn('status_reservasi', ['Menunggu Check-in', 'Siap Check-in'])
                ->get();

            foreach ($pendingReservations as $reservasi) {
                $jadwalMulai = $reservasi->jadwal_mulai;
                $readyThreshold = $jadwalMulai->copy()->subMinutes(15);
                $expiryThreshold = $jadwalMulai->copy()->addMinutes($graceMinutes);

                if ($now->greaterThan($expiryThreshold)) {
                    $reservasi->update(['status_reservasi' => 'Batal Otomatis']);

                    if ($reservasi->unitPs && $reservasi->unitPs->status_unit === 'Dipesan') {
                        $reservasi->unitPs->update(['status_unit' => 'Tersedia']);
                    }

                    $updatedCount++;
                } elseif (
                    $reservasi->status_reservasi === 'Menunggu Check-in'
                    && $now->greaterThanOrEqualTo($readyThreshold)
                ) {
                    $reservasi->update(['status_reservasi' => 'Siap Check-in']);
                    $updatedCount++;
                }
            }
        });

        return $updatedCount;
    }
}
