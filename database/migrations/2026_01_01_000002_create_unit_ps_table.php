<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_ps', function (Blueprint $table) {
            $table->id('id_unit');
            $table->string('nama_unit');
            $table->string('jenis_unit');
            $table->decimal('tarif_per_jam', 10, 2);
            $table->enum('status_unit', ['Tersedia', 'Dipesan', 'Sedang Digunakan'])->default('Tersedia');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_ps');
    }
};
