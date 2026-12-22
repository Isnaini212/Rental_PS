<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservasi', function (Blueprint $table) {
            $table->id('id_reservasi');
            $table->string('kode_reservasi')->unique();
            $table->foreignId('id_pelanggan')->constrained('pelanggan', 'id_pelanggan')->cascadeOnDelete();
            $table->foreignId('id_unit')->constrained('unit_ps', 'id_unit')->cascadeOnDelete();
            $table->date('tanggal_booking');
            $table->dateTime('jadwal_mulai');
            $table->integer('durasi_jam');
            $table->enum('status_reservasi', ['Menunggu Check-in', 'Siap Check-in', 'Sudah Check-in', 'Batal Otomatis'])->default('Menunggu Check-in');
            $table->dateTime('waktu_checkin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasi');
    }
};
