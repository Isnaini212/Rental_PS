<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->string('kode_pembayaran')->unique();
            $table->string('no_nota')->nullable()->unique();
            $table->foreignId('id_reservasi')->nullable()->constrained('reservasi', 'id_reservasi')->nullOnDelete();
            $table->foreignId('id_sesi')->nullable()->constrained('sesi_sewa', 'id_sesi')->nullOnDelete();
            $table->foreignId('id_penambahan')->nullable()->constrained('penambahan_waktu', 'id_penambahan')->nullOnDelete();
            $table->foreignId('id_user')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->dateTime('tanggal_bayar')->nullable();
            $table->enum('metode_bayar', ['Cash', 'QRIS']);
            $table->decimal('jumlah_bayar', 10, 2);
            $table->enum('status_pembayaran', ['Belum Bayar', 'Menunggu Verifikasi', 'Lunas', 'Ditolak'])->default('Belum Bayar');
            $table->string('bukti_bayar')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
