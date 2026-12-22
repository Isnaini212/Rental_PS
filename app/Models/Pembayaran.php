<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'kode_pembayaran',
        'no_nota',
        'id_reservasi',
        'id_sesi',
        'id_penambahan',
        'id_user',
        'tanggal_bayar',
        'metode_bayar',
        'jumlah_bayar',
        'status_pembayaran',
        'bukti_bayar',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'datetime',
            'jumlah_bayar' => 'decimal:2',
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

    public function penambahanWaktu(): BelongsTo
    {
        return $this->belongsTo(PenambahanWaktu::class, 'id_penambahan', 'id_penambahan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
