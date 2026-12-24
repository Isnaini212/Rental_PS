<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi_sewa', function (Blueprint $table) {
            $table->enum('status_sesi', [
                'Berjalan',
                'Selesai',
                'Berhenti Awal',
                'Dilanjutkan',
            ])->default('Berjalan')->change();
        });
    }

    public function down(): void
    {
        Schema::table('sesi_sewa', function (Blueprint $table) {
            $table->enum('status_sesi', [
                'Berjalan',
                'Selesai',
                'Berhenti Awal',
            ])->default('Berjalan')->change();
        });
    }
};
