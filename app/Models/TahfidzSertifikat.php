<?php

namespace App\Models;

use App\Enums\Tahfidz\JenisUjianSertifikat;
use App\Enums\Tahfidz\StatusSertifikatTahfidz;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'santri_id',
    'semester_id',
    'mustawa_id',
    'jenis_ujian',
    'paket_juz',
    'rata_rata_tasmi',
    'rata_rata_munaqosyah',
    'nilai_akhir',
    'no_sertifikat',
    'no_bulan_keluar',
    'tanggal_sertifikat',
    'status',
    'catatan',
    'updated_by',
])]
class TahfidzSertifikat extends Model
{
    protected $table = 'tahfidz_sertifikats';

    protected function casts(): array
    {
        return [
            'jenis_ujian' => JenisUjianSertifikat::class,
            'rata_rata_tasmi' => 'decimal:2',
            'rata_rata_munaqosyah' => 'decimal:2',
            'nilai_akhir' => 'decimal:2',
            'tanggal_sertifikat' => 'date',
            'status' => StatusSertifikatTahfidz::class,
        ];
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function mustawa(): BelongsTo
    {
        return $this->belongsTo(TahfidzMustawa::class, 'mustawa_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function juzs(): HasMany
    {
        return $this->hasMany(TahfidzSertifikatJuz::class, 'tahfidz_sertifikat_id')->orderBy('urutan');
    }
}
