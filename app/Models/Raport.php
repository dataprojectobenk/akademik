<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'semester_id',
    'kelas_id',
    'santri_id',
    'sakit',
    'izin',
    'tanpa_keterangan',
    'catatan_asatidz',
    'tanggapan_orang_tua',
    'jumlah_nilai',
    'rata_rata_nilai',
    'peringkat',
    'status',
    'wali_kelas_nama_snapshot',
    'finalized_at',
    'updated_by',
])]
class Raport extends Model
{
    protected function casts(): array
    {
        return [
            'sakit' => 'integer',
            'izin' => 'integer',
            'tanpa_keterangan' => 'integer',
            'jumlah_nilai' => 'decimal:2',
            'rata_rata_nilai' => 'decimal:2',
            'peringkat' => 'integer',
            'finalized_at' => 'datetime',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function raportNilais(): HasMany
    {
        return $this->hasMany(RaportNilai::class);
    }

    public function raportEkstrakurikulers(): HasMany
    {
        return $this->hasMany(RaportEkstrakurikuler::class);
    }

    public function raportSikapPerilakus(): HasMany
    {
        return $this->hasMany(RaportSikapPerilaku::class);
    }

    public function raportPrestasis(): HasMany
    {
        return $this->hasMany(RaportPrestasi::class)->orderBy('urutan');
    }
}
