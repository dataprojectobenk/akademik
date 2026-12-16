<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tahun_ajaran_id',
    'mustawa_id',
    'nama_halaqah',
    'jenis_kelamin',
    'muhaffizh_id',
    'is_active',
])]
class TahfidzHalaqah extends Model
{
    protected $table = 'tahfidz_halaqahs';

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function genderLabel(): string
    {
        return $this->jenis_kelamin === 'P' ? 'Banat' : 'Banin';
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function mustawa(): BelongsTo
    {
        return $this->belongsTo(TahfidzMustawa::class, 'mustawa_id');
    }

    public function muhaffizh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'muhaffizh_id');
    }

    public function halaqahSantris(): HasMany
    {
        return $this->hasMany(TahfidzHalaqahSantri::class, 'halaqah_id');
    }

    public function santris(): BelongsToMany
    {
        return $this->belongsToMany(Santri::class, 'tahfidz_halaqah_santris', 'halaqah_id', 'santri_id')
            ->withPivot(['tahun_ajaran_id', 'tanggal_gabung', 'tanggal_keluar', 'is_active'])
            ->withTimestamps();
    }

    public function setorans(): HasMany
    {
        return $this->hasMany(TahfidzSetoran::class, 'halaqah_id');
    }

    public function absensiSesis(): HasMany
    {
        return $this->hasMany(TahfidzAbsensiSesi::class, 'halaqah_id');
    }

    public function raports(): HasMany
    {
        return $this->hasMany(TahfidzRaport::class, 'halaqah_id');
    }
}
