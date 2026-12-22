<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_sewa', function (Blueprint $table) {
            $table->id('id_sesi');
            $table->foreignId('id_unit')->constrained('unit_ps', 'id_unit')->cascadeOnDelete();
            $table->foreignId('id_pelanggan')->nullable()->constrained('pelanggan', 'id_pelanggan')->nullOnDelete();
            $table->foreignId('id_reservasi')->nullable()->constrained('reservasi', 'id_reservasi')->nullOnDelete();
            $table->foreignId('id_user')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->dateTime('waktu_mulai_aktual');
            $table->integer('durasi_menit');
            $table->integer('sisa_menit')->default(0);
            $table->enum('status_sesi', ['Berjalan', 'Selesai', 'Berhenti Awal'])->default('Berjalan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_sewa');
    }
};
