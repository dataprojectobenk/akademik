<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'santri_id',
    'mustawa_aktif_id',
    'muhaffizh_aktif_id',
    'total_hafalan_juz',
    'rincian_hafalan',
    'juz_saat_ini',
    'halaman_saat_ini',
    'is_khatam',
    'catatan_umum',
    'updated_by',
])]
class TahfidzProfil extends Model
{
    protected $table = 'tahfidz_profils';

    protected function casts(): array
    {
        return [
            'total_hafalan_juz' => 'decimal:1',
            'juz_saat_ini' => 'integer',
            'halaman_saat_ini' => 'integer',
            'is_khatam' => 'boolean',
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function mustawaAktif(): BelongsTo
    {
        return $this->belongsTo(TahfidzMustawa::class, 'mustawa_aktif_id');
    }

    public function muhaffizhAktif(): BelongsTo
    {
        return $this->belongsTo(User::class, 'muhaffizh_aktif_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
