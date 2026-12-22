<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penambahan_waktu', function (Blueprint $table) {
            $table->id('id_penambahan');
            $table->foreignId('id_reservasi')->nullable()->constrained('reservasi', 'id_reservasi')->nullOnDelete();
            $table->foreignId('id_sesi')->nullable()->constrained('sesi_sewa', 'id_sesi')->nullOnDelete();
            $table->integer('tambahan_menit');
            $table->decimal('biaya_tambahan', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penambahan_waktu');
    }
};
