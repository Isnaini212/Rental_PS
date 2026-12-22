<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\PenambahanWaktu;
use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UnitSessionService
{
    public function startWalkInSession(UnitPs $unit, ?Pelanggan $pelanggan, int $durasiMenit, User $operator): SesiSewa
    {
        if ($durasiMenit <= 0) {
            throw new InvalidArgumentException('Durasi sewa harus lebih dari 0 menit.');
        }

        if ($unit->status_unit !== 'Tersedia') {
            throw new InvalidArgumentException("Unit {$unit->nama_unit} sedang tidak tersedia.");
        }

        return DB::transaction(function () use ($unit, $pelanggan, $durasiMenit, $operator) {
            $sesi = SesiSewa::create([
                'id_unit' => $unit->id_unit,
                'id_pelanggan' => $pelanggan?->id_pelanggan,
                'id_reservasi' => null,
                'id_user' => $operator->id_user,
                'waktu_mulai_aktual' => Carbon::now('Asia/Jakarta'),
                'durasi_menit' => $durasiMenit,
                'sisa_menit' => $durasiMenit,
                'status_sesi' => 'Berjalan',
            ]);

            $unit->update(['status_unit' => 'Sedang Digunakan']);

            return $sesi;
        });
    }

    public function startSessionFromReservation(Reservasi $reservasi, User $operator): SesiSewa
    {
        if (! in_array($reservasi->status_reservasi, ['Menunggu Check-in', 'Siap Check-in'], true)) {
            throw new InvalidArgumentException('Reservasi tidak dalam status yang dapat di-check-in.');
        }

        return DB::transaction(function () use ($reservasi, $operator) {
            $now = Carbon::now('Asia/Jakarta');
            $durasiMenit = $reservasi->durasi_jam * 60;

            $sesi = SesiSewa::create([
                'id_unit' => $reservasi->id_unit,
                'id_pelanggan' => $reservasi->id_pelanggan,
                'id_reservasi' => $reservasi->id_reservasi,
                'id_user' => $operator->id_user,
                'waktu_mulai_aktual' => $now,
                'durasi_menit' => $durasiMenit,
                'sisa_menit' => $durasiMenit,
                'status_sesi' => 'Berjalan',
            ]);

            $reservasi->update([
                'status_reservasi' => 'Sudah Check-in',
                'waktu_checkin' => $now,
            ]);

            $reservasi->unitPs()->update(['status_unit' => 'Sedang Digunakan']);

            return $sesi;
        });
    }

    public function extendSession(SesiSewa $sesi, int $tambahanMenit): PenambahanWaktu
    {
        if ($sesi->status_sesi !== 'Berjalan') {
            throw new InvalidArgumentException('Hanya sesi yang sedang berjalan yang dapat ditambah waktunya.');
        }

        if ($tambahanMenit <= 0) {
            throw new InvalidArgumentException('Tambahan waktu harus lebih dari 0 menit.');
        }

        return DB::transaction(function () use ($sesi, $tambahanMenit) {
            $tarifPerJam = (float) $sesi->unitPs->tarif_per_jam;
            $biayaTambahan = round(($tambahanMenit / 60) * $tarifPerJam, 2);

            $penambahan = PenambahanWaktu::create([
                'id_reservasi' => $sesi->id_reservasi,
                'id_sesi' => $sesi->id_sesi,
                'tambahan_menit' => $tambahanMenit,
                'biaya_tambahan' => $biayaTambahan,
            ]);

            $sesi->update([
                'durasi_menit' => $sesi->durasi_menit + $tambahanMenit,
                'sisa_menit' => $this->calculateRemainingMinutes($sesi) + $tambahanMenit,
            ]);

            return $penambahan;
        });
    }

    public function finishSession(SesiSewa $sesi, bool $earlyStop = false): SesiSewa
    {
        if ($sesi->status_sesi !== 'Berjalan') {
            return $sesi;
        }

        return DB::transaction(function () use ($sesi, $earlyStop) {
            $sesi->update([
                'sisa_menit' => $earlyStop ? $this->calculateRemainingMinutes($sesi) : 0,
                'status_sesi' => $earlyStop ? 'Berhenti Awal' : 'Selesai',
            ]);

            $sesi->unitPs()->update(['status_unit' => 'Tersedia']);

            return $sesi->fresh();
        });
    }

    public function syncExpiredSessions(): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $expiredCount = 0;

        $activeSessions = SesiSewa::with('unitPs')
            ->where('status_sesi', 'Berjalan')
            ->get();

        foreach ($activeSessions as $sesi) {
            $endTime = $sesi->waktu_mulai_aktual->copy()->addMinutes($sesi->durasi_menit);

            if ($now->greaterThanOrEqualTo($endTime)) {
                $this->finishSession($sesi, false);
                $expiredCount++;
            } else {
                $sesi->update(['sisa_menit' => $this->calculateRemainingMinutes($sesi)]);
            }
        }

        return $expiredCount;
    }

    public function calculateRemainingMinutes(SesiSewa $sesi): int
    {
        if ($sesi->status_sesi !== 'Berjalan') {
            return 0;
        }

        $now = Carbon::now('Asia/Jakarta');
        $endTime = $sesi->waktu_mulai_aktual->copy()->addMinutes($sesi->durasi_menit);

        return max(0, (int) $now->diffInMinutes($endTime, false));
    }
}
