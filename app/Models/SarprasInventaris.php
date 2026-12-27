<?php

namespace App\Models;

use App\Enums\Pesantren\KategoriBarangSarpras;
use App\Enums\Pesantren\KondisiSarpras;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'lokasi_id',
    'kode_inventaris',
    'nama_barang',
    'kategori_barang',
    'jumlah',
    'satuan',
    'kondisi',
    'catatan',
    'is_active',
])]
class SarprasInventaris extends Model
{
    protected $table = 'sarpras_inventaris';

    protected function casts(): array
    {
        return [
            'kategori_barang' => KategoriBarangSarpras::class,
            'jumlah' => 'integer',
            'kondisi' => KondisiSarpras::class,
            'is_active' => 'boolean',
        ];
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(SarprasLokasi::class, 'lokasi_id');
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(SarprasLaporan::class, 'inventaris_id');
    }

    public function peminjamans(): HasMany
    {
        return $this->hasMany(SarprasPeminjaman::class, 'inventaris_id');
    }
}
