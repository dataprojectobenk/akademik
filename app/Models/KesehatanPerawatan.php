<?php

namespace App\Models;

use App\Enums\Kesehatan\StatusPerawatanKesehatan;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'semester_id',
    'santri_id',
    'tanggal_mulai',
    'tanggal_selesai',
    'status_perawatan',
    'keluhan_awal',
    'tindakan_medis',
    'sumber',
    'status_verifikasi',
    'tindak_lanjut_ditolak',
    'kbm_jurnal_pertemuan_id',
    'dilaporkan_oleh',
    'diverifikasi_oleh',
    'verified_at',
    'catatan_verifikasi',
])]
class KesehatanPerawatan extends Model
{
    protected $table = 'kesehatan_perawatans';

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'status_perawatan' => StatusPerawatanKesehatan::class,
            'status_verifikasi' => StatusVerifikasiKesehatan::class,
            'verified_at' => 'datetime',
        ];
    }

    public function scopeApprovedAktifPadaTanggal(Builder $query, string $tanggal): Builder
    {
        return $query
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Approved->value)
            ->where('status_perawatan', '!=', StatusPerawatanKesehatan::Sembuh->value)
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->where(function (Builder $q) use ($tanggal): void {
                $q->whereNull('tanggal_selesai')
                    ->orWhereDate('tanggal_selesai', '>=', $tanggal);
            });
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function jurnalPemicu(): BelongsTo
    {
        return $this->belongsTo(KbmJurnalPertemuan::class, 'kbm_jurnal_pertemuan_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dilaporkan_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function kbmKetidakhadirans(): HasMany
    {
        return $this->hasMany(KbmAbsensiKetidakhadiran::class, 'kesehatan_perawatan_id');
    }
}
