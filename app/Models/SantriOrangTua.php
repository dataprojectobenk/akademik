<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'santri_id',
    'nama_ayah',
    'profesi_ayah',
    'alamat_ayah',
    'nama_ibu',
    'profesi_ibu',
    'alamat_ibu',
    'nama_wali',
    'profesi_wali',
    'alamat_wali',
    'no_hp_orang_tua',
])]
class SantriOrangTua extends Model
{
    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }
}
