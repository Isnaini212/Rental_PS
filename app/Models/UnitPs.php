<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitPs extends Model
{
    use HasFactory;

    protected $table = 'unit_ps';

    protected $primaryKey = 'id_unit';

    protected $fillable = [
        'nama_unit',
        'jenis_unit',
        'tarif_per_jam',
        'status_unit',
    ];

    protected function casts(): array
    {
        return [
            'tarif_per_jam' => 'decimal:2',
        ];
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_unit', 'id_unit');
    }

    public function sesiSewa(): HasMany
    {
        return $this->hasMany(SesiSewa::class, 'id_unit', 'id_unit');
    }
}
