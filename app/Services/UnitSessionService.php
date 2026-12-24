<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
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

    /**
     * @param  array{nama_pelanggan: string, no_whatsapp?: ?string}  $customerData
     * @return array{sesi: SesiSewa, pembayaran: Pembayaran}
     */
    public function startWalkInWithPayment(
        UnitPs $unit,
        array $customerData,
        int $durasiJam,
        string $metodeBayar,
        User $operator,
        PaymentReceiptService $paymentService
    ): array {
        if ($durasiJam <= 0) {
            throw new InvalidArgumentException('Durasi bermain harus lebih dari 0 jam.');
        }

        return DB::transaction(function () use ($unit, $customerData, $durasiJam, $metodeBayar, $operator, $paymentService) {
            $lockedUnit = UnitPs::lockForUpdate()->findOrFail($unit->id_unit);

            if ($lockedUnit->status_unit !== 'Tersedia') {
                throw new InvalidArgumentException("Unit {$lockedUnit->nama_unit} sedang tidak tersedia.");
            }

            $now = Carbon::now('Asia/Jakarta');
            $durasiMenit = $durasiJam * 60;
            $totalBiaya = round($durasiJam * (float) $lockedUnit->tarif_per_jam, 2);

            $pelanggan = Pelanggan::create([
                'nama_pelanggan' => trim($customerData['nama_pelanggan']),
                'no_whatsapp' => trim((string) ($customerData['no_whatsapp'] ?? '')) ?: '-',
            ]);

            $sesi = SesiSewa::create([
                'id_unit' => $lockedUnit->id_unit,
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'id_reservasi' => null,
                'id_user' => $operator->id_user,
                'waktu_mulai_aktual' => $now,
                'durasi_menit' => $durasiMenit,
                'sisa_menit' => $durasiMenit,
                'status_sesi' => 'Berjalan',
            ]);

            $pembayaran = Pembayaran::create([
                'kode_pembayaran' => $paymentService->generatePaymentCode($now),
                'no_nota' => $paymentService->generateReceiptNumber($now),
                'id_reservasi' => null,
                'id_sesi' => $sesi->id_sesi,
                'id_penambahan' => null,
                'id_user' => $operator->id_user,
                'tanggal_bayar' => $now,
                'metode_bayar' => $metodeBayar,
                'jumlah_bayar' => $totalBiaya,
                'status_pembayaran' => 'Lunas',
                'bukti_bayar' => null,
            ]);

            $lockedUnit->update(['status_unit' => 'Sedang Digunakan']);

            return [
                'sesi' => $sesi,
                'pembayaran' => $pembayaran,
            ];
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

    /**
     * @return array{penambahan: PenambahanWaktu, pembayaran: Pembayaran}
     */
    public function extendSessionWithPayment(
        SesiSewa $sesi,
        int $tambahanMenit,
        string $metodeBayar,
        User $operator,
        PaymentReceiptService $paymentService
    ): array {
        if ($tambahanMenit <= 0) {
            throw new InvalidArgumentException('Tambahan durasi harus lebih dari 0 menit.');
        }

        return DB::transaction(function () use ($sesi, $tambahanMenit, $metodeBayar, $operator, $paymentService) {
            $lockedSesi = SesiSewa::with('unitPs')->lockForUpdate()->findOrFail($sesi->id_sesi);

            if ($lockedSesi->status_sesi !== 'Berjalan') {
                throw new InvalidArgumentException('Hanya sesi yang sedang berjalan yang dapat ditambah waktunya.');
            }

            $currentEnd = $lockedSesi->waktu_mulai_aktual->copy()->addMinutes($lockedSesi->durasi_menit);
            $extendedEnd = $currentEnd->copy()->addMinutes($tambahanMenit);

            // Mandatory conflict check against active reservations on the same unit
            $conflictingReservation = Reservasi::where('id_unit', $lockedSesi->id_unit)
                ->whereDate('tanggal_booking', $currentEnd->toDateString())
                ->whereIn('status_reservasi', ['Menunggu Check-in', 'Siap Check-in', 'Sudah Check-in'])
                ->when($lockedSesi->id_reservasi, fn ($q) => $q->where('id_reservasi', '!=', $lockedSesi->id_reservasi))
                ->get()
                ->first(function (Reservasi $res) use ($currentEnd, $extendedEnd) {
                    $resStart = $res->jadwal_mulai;
                    $resEnd = $resStart->copy()->addHours($res->durasi_jam);

                    return $currentEnd->lt($resEnd) && $extendedEnd->gt($resStart);
                });

            if ($conflictingReservation) {
                $resStart = $conflictingReservation->jadwal_mulai->format('H:i');
                $resEnd = $conflictingReservation->jadwal_mulai->copy()->addHours($conflictingReservation->durasi_jam)->format('H:i');
                throw new InvalidArgumentException("Tidak dapat menambah waktu karena unit sudah dipesan pada jadwal {$resStart} - {$resEnd} WIB ({$conflictingReservation->kode_reservasi}).");
            }

            $now = Carbon::now('Asia/Jakarta');
            $tarifPerJam = (float) $lockedSesi->unitPs->tarif_per_jam;
            $biayaTambahan = round(($tambahanMenit / 60) * $tarifPerJam, 2);

            $penambahan = PenambahanWaktu::create([
                'id_reservasi' => $lockedSesi->id_reservasi,
                'id_sesi' => $lockedSesi->id_sesi,
                'tambahan_menit' => $tambahanMenit,
                'biaya_tambahan' => $biayaTambahan,
            ]);

            $lockedSesi->update([
                'durasi_menit' => $lockedSesi->durasi_menit + $tambahanMenit,
                'sisa_menit' => $this->calculateRemainingMinutes($lockedSesi) + $tambahanMenit,
            ]);

            $pembayaran = Pembayaran::create([
                'kode_pembayaran' => $paymentService->generatePaymentCode($now),
                'no_nota' => $paymentService->generateReceiptNumber($now),
                'id_reservasi' => $lockedSesi->id_reservasi,
                'id_sesi' => $lockedSesi->id_sesi,
                'id_penambahan' => $penambahan->id_penambahan,
                'id_user' => $operator->id_user,
                'tanggal_bayar' => $now,
                'metode_bayar' => $metodeBayar,
                'jumlah_bayar' => $biayaTambahan,
                'status_pembayaran' => 'Lunas',
                'bukti_bayar' => null,
            ]);

            return [
                'penambahan' => $penambahan,
                'pembayaran' => $pembayaran,
            ];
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

    public function lanjutkanSesi(SesiSewa $sesiLama, UnitPs $unitTujuan, User $operator): SesiSewa
    {
        return DB::transaction(function () use ($sesiLama, $unitTujuan, $operator) {
            $lockedOldSession = SesiSewa::lockForUpdate()->findOrFail($sesiLama->id_sesi);

            if ($lockedOldSession->status_sesi !== 'Berhenti Awal' || $lockedOldSession->sisa_menit <= 0) {
                throw new InvalidArgumentException('Sisa waktu tidak tersedia atau sudah pernah dilanjutkan.');
            }

            $lockedUnit = UnitPs::lockForUpdate()->findOrFail($unitTujuan->id_unit);

            if ($lockedUnit->status_unit !== 'Tersedia') {
                throw new InvalidArgumentException("Unit {$lockedUnit->nama_unit} sedang tidak tersedia.");
            }

            $now = Carbon::now('Asia/Jakarta');
            $durasiMenit = (int) $lockedOldSession->sisa_menit;

            $lockedOldSession->update([
                'status_sesi' => 'Dilanjutkan',
            ]);

            $sesiBaru = SesiSewa::create([
                'id_unit' => $lockedUnit->id_unit,
                'id_pelanggan' => $lockedOldSession->id_pelanggan,
                'id_reservasi' => null,
                'id_user' => $operator->id_user,
                'waktu_mulai_aktual' => $now,
                'durasi_menit' => $durasiMenit,
                'sisa_menit' => $durasiMenit,
                'status_sesi' => 'Berjalan',
            ]);

            $lockedUnit->update(['status_unit' => 'Sedang Digunakan']);

            return $sesiBaru;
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
