<?php

namespace App\Models;

use App\Enums\Kbm\StatusAbsensiKbm;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kbm_jurnal_pertemuan_id',
    'santri_id',
    'status',
    'status_verifikasi_kesehatan',
    'kesehatan_perawatan_id',
    'keterangan',
    'updated_by',
])]
class KbmAbsensiKetidakhadiran extends Model
{
    protected $table = 'kbm_absensi_ketidakhadirans';

    protected function casts(): array
    {
        return [
            'status' => StatusAbsensiKbm::class,
            'status_verifikasi_kesehatan' => StatusVerifikasiKesehatan::class,
        ];
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(KbmJurnalPertemuan::class, 'kbm_jurnal_pertemuan_id');
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function kesehatanPerawatan(): BelongsTo
    {
        return $this->belongsTo(KesehatanPerawatan::class, 'kesehatan_perawatan_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
