<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode',
    'angka_romawi',
    'urutan',
    'nama',
    'tipe',
    'kkm_default',
    'target_juz_min',
    'target_juz_max',
    'deskripsi',
    'is_active',
])]
class TahfidzMustawa extends Model
{
    protected $table = 'tahfidz_mustawas';

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'kkm_default' => 'decimal:2',
            'target_juz_min' => 'integer',
            'target_juz_max' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('urutan');
    }

    public function isTahsin(): bool
    {
        return $this->tipe === 'tahsin';
    }

    public function isTahfizh(): bool
    {
        return $this->tipe === 'tahfizh';
    }

    public function halaqahs(): HasMany
    {
        return $this->hasMany(TahfidzHalaqah::class, 'mustawa_id');
    }

    public function profils(): HasMany
    {
        return $this->hasMany(TahfidzProfil::class, 'mustawa_aktif_id');
    }

    public function raports(): HasMany
    {
        return $this->hasMany(TahfidzRaport::class, 'mustawa_id');
    }

    public function sertifikats(): HasMany
    {
        return $this->hasMany(TahfidzSertifikat::class, 'mustawa_id');
    }
}
