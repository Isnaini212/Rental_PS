<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentReceiptService
{
    public function generatePaymentCode(?Carbon $date = null): string
    {
        $targetDate = ($date ?? Carbon::now('Asia/Jakarta'))->format('Ymd');
        $prefix = "PAY-{$targetDate}-";

        $lastCode = Pembayaran::where('kode_pembayaran', 'like', "{$prefix}%")
            ->orderByDesc('kode_pembayaran')
            ->value('kode_pembayaran');

        $nextSequence = $lastCode ? ((int) substr($lastCode, -3)) + 1 : 1;

        return $prefix . str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
    }

    public function generateReceiptNumber(?Carbon $date = null): string
    {
        $targetDate = ($date ?? Carbon::now('Asia/Jakarta'))->format('Ymd');
        $prefix = "NOTA-{$targetDate}-";

        $lastNota = Pembayaran::where('no_nota', 'like', "{$prefix}%")
            ->orderByDesc('no_nota')
            ->value('no_nota');

        $nextSequence = $lastNota ? ((int) substr($lastNota, -3)) + 1 : 1;

        return $prefix . str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
    }

    public function recordCashPayment(array $attributes, User $operator): Pembayaran
    {
        return DB::transaction(function () use ($attributes, $operator) {
            $now = Carbon::now('Asia/Jakarta');

            return Pembayaran::create([
                'kode_pembayaran' => $this->generatePaymentCode($now),
                'no_nota' => $this->generateReceiptNumber($now),
                'id_reservasi' => $attributes['id_reservasi'] ?? null,
                'id_sesi' => $attributes['id_sesi'] ?? null,
                'id_penambahan' => $attributes['id_penambahan'] ?? null,
                'id_user' => $operator->id_user,
                'tanggal_bayar' => $now,
                'metode_bayar' => 'Cash',
                'jumlah_bayar' => $attributes['jumlah_bayar'],
                'status_pembayaran' => 'Lunas',
                'bukti_bayar' => null,
            ]);
        });
    }

    public function submitQrisPayment(array $attributes, ?string $buktiBayarPath = null): Pembayaran
    {
        return DB::transaction(function () use ($attributes, $buktiBayarPath) {
            $now = Carbon::now('Asia/Jakarta');

            return Pembayaran::create([
                'kode_pembayaran' => $this->generatePaymentCode($now),
                'no_nota' => null,
                'id_reservasi' => $attributes['id_reservasi'] ?? null,
                'id_sesi' => $attributes['id_sesi'] ?? null,
                'id_penambahan' => $attributes['id_penambahan'] ?? null,
                'id_user' => $attributes['id_user'] ?? null,
                'tanggal_bayar' => $now,
                'metode_bayar' => 'QRIS',
                'jumlah_bayar' => $attributes['jumlah_bayar'],
                'status_pembayaran' => 'Menunggu Verifikasi',
                'bukti_bayar' => $buktiBayarPath,
            ]);
        });
    }

    public function verifyQrisPayment(Pembayaran $pembayaran, User $operator, bool $approved): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $operator, $approved) {
            $now = Carbon::now('Asia/Jakarta');

            $pembayaran->update([
                'id_user' => $operator->id_user,
                'status_pembayaran' => $approved ? 'Lunas' : 'Ditolak',
                'no_nota' => $approved && ! $pembayaran->no_nota
                    ? $this->generateReceiptNumber($now)
                    : $pembayaran->no_nota,
                'tanggal_bayar' => $pembayaran->tanggal_bayar ?? $now,
            ]);

            return $pembayaran->fresh();
        });
    }
}
