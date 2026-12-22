<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiSewa extends Model
{
    use HasFactory;

    protected $table = 'sesi_sewa';

    protected $primaryKey = 'id_sesi';

    protected $fillable = [
        'id_unit',
        'id_pelanggan',
        'id_reservasi',
        'id_user',
        'waktu_mulai_aktual',
        'durasi_menit',
        'sisa_menit',
        'status_sesi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai_aktual' => 'datetime',
            'durasi_menit' => 'integer',
            'sisa_menit' => 'integer',
        ];
    }

    public function unitPs(): BelongsTo
    {
        return $this->belongsTo(UnitPs::class, 'id_unit', 'id_unit');
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class, 'id_reservasi', 'id_reservasi');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function penambahanWaktu(): HasMany
    {
        return $this->hasMany(PenambahanWaktu::class, 'id_sesi', 'id_sesi');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_sesi', 'id_sesi');
    }
}
