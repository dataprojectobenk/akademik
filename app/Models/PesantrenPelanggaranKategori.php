<?php

namespace App\Models;

use App\Enums\Pesantren\TingkatPelanggaran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode',
    'nama',
    'tingkat',
    'poin',
    'tindakan_bawaan',
    'is_active',
    'urutan',
])]
class PesantrenPelanggaranKategori extends Model
{
    protected $table = 'pesantren_pelanggaran_kategoris';

    protected function casts(): array
    {
        return [
            'tingkat' => TingkatPelanggaran::class,
            'poin' => 'integer',
            'is_active' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function pelanggarans(): HasMany
    {
        return $this->hasMany(PesantrenPelanggaran::class, 'kategori_id');
    }
}
