<?php

namespace App\Models;

use App\Enums\Pesantren\KategoriLokasiSarpras;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode',
    'nama',
    'kategori',
    'kelas_id',
    'penanggung_jawab_id',
    'keterangan',
    'is_active',
])]
class SarprasLokasi extends Model
{
    protected $table = 'sarpras_lokasis';

    protected function casts(): array
    {
        return [
            'kategori' => KategoriLokasiSarpras::class,
            'is_active' => 'boolean',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penanggung_jawab_id');
    }

    public function inventaris(): HasMany
    {
        return $this->hasMany(SarprasInventaris::class, 'lokasi_id');
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(SarprasLaporan::class, 'lokasi_id');
    }

    public function peminjamans(): HasMany
    {
        return $this->hasMany(SarprasPeminjaman::class, 'lokasi_id');
    }
}
