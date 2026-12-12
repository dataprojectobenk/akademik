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
])]
class PengaturanLembaga extends Model
{
    protected function casts(): array
    {
        return [
            'bobot_uh_default' => 'integer',
            'bobot_pts_default' => 'integer',
            'bobot_pas_default' => 'integer',
        ];
    }

    public function mudirAktif(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mudir_aktif_id');
    }
}
