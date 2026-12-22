<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->enum('status_reservasi', [
                'Menunggu Check-in',
                'Siap Check-in',
                'Sudah Check-in',
                'Batal Otomatis',
                'Dibatalkan',
            ])->default('Menunggu Check-in')->change();
        });
    }

    public function down(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->enum('status_reservasi', [
                'Menunggu Check-in',
                'Siap Check-in',
                'Sudah Check-in',
                'Batal Otomatis',
            ])->default('Menunggu Check-in')->change();
        });
    }
};
