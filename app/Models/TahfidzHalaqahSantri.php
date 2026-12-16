<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahun_ajaran_id',
    'halaqah_id',
    'santri_id',
    'tanggal_gabung',
    'tanggal_keluar',
    'is_active',
])]
class TahfidzHalaqahSantri extends Model
{
    protected $table = 'tahfidz_halaqah_santris';

    protected function casts(): array
    {
        return [
            'tanggal_gabung' => 'date',
            'tanggal_keluar' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function halaqah(): BelongsTo
    {
        return $this->belongsTo(TahfidzHalaqah::class, 'halaqah_id');
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }
}
