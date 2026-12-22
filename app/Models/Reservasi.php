<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservasi extends Model
{
    use HasFactory;

    protected $table = 'reservasi';

    protected $primaryKey = 'id_reservasi';

    protected $fillable = [
        'kode_reservasi',
        'id_pelanggan',
        'id_unit',
        'tanggal_booking',
        'jadwal_mulai',
        'durasi_jam',
        'status_reservasi',
        'waktu_checkin',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_booking' => 'date',
            'jadwal_mulai' => 'datetime',
            'durasi_jam' => 'integer',
            'waktu_checkin' => 'datetime',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function unitPs(): BelongsTo
    {
        return $this->belongsTo(UnitPs::class, 'id_unit', 'id_unit');
    }

    public function sesiSewa(): HasOne
    {
        return $this->hasOne(SesiSewa::class, 'id_reservasi', 'id_reservasi');
    }

    public function penambahanWaktu(): HasMany
    {
        return $this->hasMany(PenambahanWaktu::class, 'id_reservasi', 'id_reservasi');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_reservasi', 'id_reservasi');
    }
}
