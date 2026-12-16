<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'semester_id',
    'halaqah_id',
    'tanggal',
    'waktu_sesi',
    'total_santri_aktif',
    'jumlah_tidak_hadir',
    'jumlah_terlambat',
    'jumlah_hadir',
    'catatan_sesi',
    'dicatat_oleh',
])]
class TahfidzAbsensiSesi extends Model
{
    protected $table = 'tahfidz_absensi_sesis';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'total_santri_aktif' => 'integer',
            'jumlah_tidak_hadir' => 'integer',
            'jumlah_terlambat' => 'integer',
            'jumlah_hadir' => 'integer',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function halaqah(): BelongsTo
    {
        return $this->belongsTo(TahfidzHalaqah::class, 'halaqah_id');
    }

    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function ketidakhadirans(): HasMany
    {
        return $this->hasMany(TahfidzAbsensiKetidakhadiran::class, 'tahfidz_absensi_sesi_id');
    }
}
