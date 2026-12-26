<?php

namespace App\Models;

use App\Enums\Pesantren\StatusAbsensiHarian;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pesantren_absensi_sesi_id',
    'santri_id',
    'status',
    'keterangan',
    'sumber_otomatis',
    'updated_by',
])]
class PesantrenAbsensiKetidakhadiran extends Model
{
    protected $table = 'pesantren_absensi_ketidakhadirans';

    protected function casts(): array
    {
        return [
            'status' => StatusAbsensiHarian::class,
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(PesantrenAbsensiSesi::class, 'pesantren_absensi_sesi_id');
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
