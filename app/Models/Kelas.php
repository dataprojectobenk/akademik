<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tahun_ajaran_id',
    'jenjang',
    'tingkat_kelas',
    'nama_kelas',
    'jenis_kelamin',
    'wali_kelas_id',
    'kkm_default',
])]
class Kelas extends Model
{
    protected $table = 'kelas';

    protected function casts(): array
    {
        return [
            'tingkat_kelas' => 'integer',
            'kkm_default' => 'decimal:2',
        ];
    }

    public function genderLabel(): string
    {
        return $this->jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan';
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_kelas_id');
    }

    public function kelasSantris(): HasMany
    {
        return $this->hasMany(KelasSantri::class);
    }

    public function santris(): BelongsToMany
    {
        return $this->belongsToMany(Santri::class, 'kelas_santris')
            ->withPivot(['no_urut', 'status'])
            ->withTimestamps();
    }

    public function kelasMataPelajarans(): HasMany
    {
        return $this->hasMany(KelasMataPelajaran::class);
    }

    public function raports(): HasMany
    {
        return $this->hasMany(Raport::class);
    }

    public function kbmJurnalPertemuans(): HasMany
    {
        return $this->hasMany(KbmJurnalPertemuan::class);
    }
}
