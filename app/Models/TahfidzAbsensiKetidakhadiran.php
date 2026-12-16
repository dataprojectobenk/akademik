<?php

namespace App\Models;

use App\Enums\Tahfidz\StatusAbsensiHalaqah;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahfidz_absensi_sesi_id',
    'santri_id',
    'status',
    'keterangan',
    'updated_by',
])]
class TahfidzAbsensiKetidakhadiran extends Model
{
    protected $table = 'tahfidz_absensi_ketidakhadirans';

    protected function casts(): array
    {
        return [
            'status' => StatusAbsensiHalaqah::class,
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(TahfidzAbsensiSesi::class, 'tahfidz_absensi_sesi_id');
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
