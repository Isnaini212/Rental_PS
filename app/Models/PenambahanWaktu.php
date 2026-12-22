<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PenambahanWaktu extends Model
{
    use HasFactory;

    protected $table = 'penambahan_waktu';

    protected $primaryKey = 'id_penambahan';

    protected $fillable = [
        'id_reservasi',
        'id_sesi',
        'tambahan_menit',
        'biaya_tambahan',
    ];

    protected function casts(): array
    {
        return [
            'tambahan_menit' => 'integer',
            'biaya_tambahan' => 'decimal:2',
        ];
    }

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class, 'id_reservasi', 'id_reservasi');
    }

    public function sesiSewa(): BelongsTo
    {
        return $this->belongsTo(SesiSewa::class, 'id_sesi', 'id_sesi');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'id_penambahan', 'id_penambahan');
    }
}
