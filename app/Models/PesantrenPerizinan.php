<?php

namespace App\Models;

use App\Enums\Pesantren\JenisPerizinan;
use App\Enums\Pesantren\StatusPerizinan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'semester_id',
    'santri_id',
    'jenis_izin',
    'keperluan',
    'penjemput',
    'no_hp_penjemput',
    'tanggal_keluar',
    'jam_keluar',
    'estimasi_kembali',
    'jam_estimasi_kembali',
    'status',
    'tanggal_kembali_aktual',
    'catatan',
    'diajukan_oleh',
    'disetujui_oleh',
    'dicatat_kembali_oleh',
])]
class PesantrenPerizinan extends Model
{
    protected $table = 'pesantren_perizinans';

    protected function casts(): array
    {
        return [
            'jenis_izin' => JenisPerizinan::class,
            'tanggal_keluar' => 'date:Y-m-d',
            'estimasi_kembali' => 'date:Y-m-d',
            'status' => StatusPerizinan::class,
            'tanggal_kembali_aktual' => 'datetime',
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

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function pencatatKembali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_kembali_oleh');
    }
}
