<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'nis',
    'nisn',
    'nama_lengkap',
    'tempat_lahir',
    'tanggal_lahir',
    'jenis_kelamin',
    'agama',
    'pendidikan_sebelumnya',
    'alamat',
    'jenjang_aktif',
    'tingkat_kelas_aktif',
    'status_santri',
])]
class Santri extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tingkat_kelas_aktif' => 'integer',
        ];
    }

    public function orangTua(): HasOne
    {
        return $this->hasOne(SantriOrangTua::class);
    }

    public function kelasSantris(): HasMany
    {
        return $this->hasMany(KelasSantri::class);
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'kelas_santris')
            ->withPivot(['no_urut', 'status'])
            ->withTimestamps();
    }

    public function raports(): HasMany
    {
        return $this->hasMany(Raport::class);
    }

    public function tahfidzProfil(): HasOne
    {
        return $this->hasOne(TahfidzProfil::class);
    }

    public function tahfidzHalaqahSantris(): HasMany
    {
        return $this->hasMany(TahfidzHalaqahSantri::class);
    }

    public function tahfidzSetorans(): HasMany
    {
        return $this->hasMany(TahfidzSetoran::class);
    }

    public function tahfidzSertifikats(): HasMany
    {
        return $this->hasMany(TahfidzSertifikat::class);
    }

    public function tahfidzRaports(): HasMany
    {
        return $this->hasMany(TahfidzRaport::class);
    }

    public function kbmKetidakhadirans(): HasMany
    {
        return $this->hasMany(KbmAbsensiKetidakhadiran::class);
    }

    public function kesehatanPerawatans(): HasMany
    {
        return $this->hasMany(KesehatanPerawatan::class);
    }
}
