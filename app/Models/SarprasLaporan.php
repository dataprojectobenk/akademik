<?php

namespace App\Models;

use App\Enums\Pesantren\StatusLaporanSarpras;
use App\Enums\Pesantren\UrgensiLaporanSarpras;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kode_tiket',
    'semester_id',
    'lokasi_id',
    'inventaris_id',
    'pelapor_id',
    'urgensi',
    'judul',
    'uraian',
    'jumlah_terdampak',
    'status',
    'petugas_id',
    'tindakan_perbaikan',
    'catatan_penolakan',
    'tanggal_lapor',
    'tanggal_selesai',
])]
class SarprasLaporan extends Model
{
    protected $table = 'sarpras_laporans';

    protected function casts(): array
    {
        return [
            'urgensi' => UrgensiLaporanSarpras::class,
            'jumlah_terdampak' => 'integer',
            'status' => StatusLaporanSarpras::class,
            'tanggal_lapor' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(SarprasLokasi::class, 'lokasi_id');
    }

    public function inventaris(): BelongsTo
    {
        return $this->belongsTo(SarprasInventaris::class, 'inventaris_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
