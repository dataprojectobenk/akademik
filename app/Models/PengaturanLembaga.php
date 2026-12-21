<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'nama_mahad',
    'kota',
    'alamat',
    'logo_path',
    'mudir_aktif_id',
    'bobot_uh_default',
    'bobot_pts_default',
    'bobot_pas_default',
    'jp_per_hari',
    'ambang_jp_tidak_masuk',
    'kbm_terlambat_dihitung_hadir',
])]
class PengaturanLembaga extends Model
{
    protected function casts(): array
    {
        return [
            'bobot_uh_default' => 'integer',
            'bobot_pts_default' => 'integer',
            'bobot_pas_default' => 'integer',
            'jp_per_hari' => 'integer',
            'ambang_jp_tidak_masuk' => 'integer',
            'kbm_terlambat_dihitung_hadir' => 'boolean',
        ];
    }

    public function mudirAktif(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mudir_aktif_id');
    }
}
