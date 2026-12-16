<?php

namespace App\Models;

use App\Enums\Tahfidz\StatusRaportTahfidz;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'semester_id',
    'santri_id',
    'mustawa_id',
    'halaqah_id',
    'muhaffizh_id',
    'muhaffizh_nama_snapshot',
    'total_juz_awal',
    'total_juz_akhir',
    'rincian_hafalan_snapshot',
    'total_halaman_ziyadah',
    'total_halaman_dauriyyah',
    'total_halaman_itqoniyyah',
    'frekuensi_setoran',
    'rata_rata_tasmi',
    'rata_rata_munaqosyah',
    'nilai_akhir',
    'predikat_akhir',
    'catatan_muhaffizh',
    'rekomendasi_kenaikan_mustawa',
    'status',
    'finalized_at',
    'updated_by',
])]
class TahfidzRaport extends Model
{
    protected $table = 'tahfidz_raports';

    protected function casts(): array
    {
        return [
            'total_juz_awal' => 'decimal:1',
            'total_juz_akhir' => 'decimal:1',
            'total_halaman_ziyadah' => 'integer',
            'total_halaman_dauriyyah' => 'integer',
            'total_halaman_itqoniyyah' => 'integer',
            'frekuensi_setoran' => 'integer',
            'rata_rata_tasmi' => 'decimal:2',
            'rata_rata_munaqosyah' => 'decimal:2',
            'nilai_akhir' => 'decimal:2',
            'rekomendasi_kenaikan_mustawa' => 'boolean',
            'status' => StatusRaportTahfidz::class,
            'finalized_at' => 'datetime',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function mustawa(): BelongsTo
    {
        return $this->belongsTo(TahfidzMustawa::class, 'mustawa_id');
    }

    public function halaqah(): BelongsTo
    {
        return $this->belongsTo(TahfidzHalaqah::class, 'halaqah_id');
    }

    public function muhaffizh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'muhaffizh_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function tahsin(): HasOne
    {
        return $this->hasOne(TahfidzRaportTahsin::class, 'tahfidz_raport_id');
    }

    public function juzs(): HasMany
    {
        return $this->hasMany(TahfidzRaportJuz::class, 'tahfidz_raport_id')->orderBy('urutan');
    }

    public function kehadirans(): HasMany
    {
        return $this->hasMany(TahfidzRaportKehadiran::class, 'tahfidz_raport_id')
            ->orderBy('tahun')
            ->orderBy('bulan');
    }
}
