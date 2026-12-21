<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tahun_ajaran_id',
    'nama',
    'kode_angka',
    'titimangsa_raport',
    'kota_titimangsa',
    'mudir_nama_snapshot',
    'is_active',
    'is_locked',
])]
class Semester extends Model
{
    protected function casts(): array
    {
        return [
            'kode_angka' => 'integer',
            'titimangsa_raport' => 'date',
            'is_active' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function kelasMataPelajarans(): HasMany
    {
        return $this->hasMany(KelasMataPelajaran::class);
    }

    public function raports(): HasMany
    {
        return $this->hasMany(Raport::class);
    }

    public function tahfidzSetorans(): HasMany
    {
        return $this->hasMany(TahfidzSetoran::class);
    }

    public function tahfidzRaports(): HasMany
    {
        return $this->hasMany(TahfidzRaport::class);
    }

    public function kbmJurnalPertemuans(): HasMany
    {
        return $this->hasMany(KbmJurnalPertemuan::class);
    }

    public function kesehatanPerawatans(): HasMany
    {
        return $this->hasMany(KesehatanPerawatan::class);
    }
}
