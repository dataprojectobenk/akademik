<?php

namespace App\Models;

use App\Enums\Pesantren\KategoriKegiatanHarian;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode',
    'nama',
    'kategori',
    'jam_target',
    'is_active',
    'urutan',
])]
class PesantrenAbsensiKegiatan extends Model
{
    protected $table = 'pesantren_absensi_kegiatans';

    protected function casts(): array
    {
        return [
            'kategori' => KategoriKegiatanHarian::class,
            'is_active' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function sesis(): HasMany
    {
        return $this->hasMany(PesantrenAbsensiSesi::class, 'kegiatan_id');
    }
}
