<?php

namespace App\Console\Commands;

use App\Services\ReservationGraceService;
use Illuminate\Console\Command;

class AutoCancelReservations extends Command
{
    protected $signature = 'reservasi:auto-cancel';

    protected $description = 'Batalkan otomatis reservasi Cash yang melewati batas grace period 20 menit';

    public function handle(ReservationGraceService $reservationGraceService): int
    {
        $cancelledCount = $reservationGraceService->batalkanReservasiOtomatis();

        $this->info("Selesai memeriksa grace period. {$cancelledCount} reservasi dibatalkan otomatis.");

        return self::SUCCESS;
    }
}
