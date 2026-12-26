<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'semester_id',
    'kelas_id',
    'kegiatan_id',
    'tanggal',
    'total_santri_aktif',
    'jumlah_hadir',
    'jumlah_tidak_hadir',
    'jumlah_terlambat',
    'catatan',
    'dicatat_oleh',
    'updated_by',
])]
class PesantrenAbsensiSesi extends Model
{
    protected $table = 'pesantren_absensi_sesis';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'total_santri_aktif' => 'integer',
            'jumlah_hadir' => 'integer',
            'jumlah_tidak_hadir' => 'integer',
            'jumlah_terlambat' => 'integer',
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

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(PesantrenAbsensiKegiatan::class, 'kegiatan_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function ketidakhadirans(): HasMany
    {
        return $this->hasMany(PesantrenAbsensiKetidakhadiran::class, 'pesantren_absensi_sesi_id');
    }
}
