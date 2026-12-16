<?php

namespace App\Models;

use App\Enums\Tahfidz\PredikatKehadiranHalaqah;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahfidz_raport_id',
    'bulan',
    'tahun',
    'total_sesi',
    'jumlah_hadir',
    'jumlah_sakit',
    'jumlah_izin',
    'jumlah_alpa',
    'jumlah_terlambat',
    'sumber_data',
    'predikat',
    'catatan',
    'updated_by',
])]
class TahfidzRaportKehadiran extends Model
{
    protected $table = 'tahfidz_raport_kehadirans';

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'total_sesi' => 'integer',
            'jumlah_hadir' => 'integer',
            'jumlah_sakit' => 'integer',
            'jumlah_izin' => 'integer',
            'jumlah_alpa' => 'integer',
            'jumlah_terlambat' => 'integer',
            'predikat' => PredikatKehadiranHalaqah::class,
        ];
    }

    public function raport(): BelongsTo
    {
        return $this->belongsTo(TahfidzRaport::class, 'tahfidz_raport_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
