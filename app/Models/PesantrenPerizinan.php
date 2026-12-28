<?php

namespace App\Models;

use App\Enums\Pesantren\JenisPerizinan;
use App\Enums\Pesantren\StatusPerizinan;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Filter izin yang masih aktif berada di luar pondok / belum kembali pada tanggal tertentu.
     */
    public function scopeBelumKembaliPadaTanggal(Builder $query, string $tanggal): Builder
    {
        return $query
            ->whereNull('tanggal_kembali_aktual')
            ->whereDate('tanggal_keluar', '<=', $tanggal)
            ->where(function (Builder $q) use ($tanggal): void {
                $q->where('status', StatusPerizinan::Keluar->value)
                    ->orWhere(function (Builder $sub) use ($tanggal): void {
                        $sub->where('status', StatusPerizinan::Disetujui->value)
                            ->whereDate('estimasi_kembali', '>=', $tanggal);
                    });
            });
    }

    public function resolveDeadline(): Carbon
    {
        $dateStr = $this->estimasi_kembali instanceof CarbonInterface
            ? $this->estimasi_kembali->format('Y-m-d')
            : (string) $this->estimasi_kembali;

        $timeStr = trim((string) ($this->jam_estimasi_kembali ?? ''));
        if ($timeStr !== '' && preg_match('/^\d{1,2}:\d{2}$/', $timeStr) === 1) {
            return Carbon::parse("{$dateStr} {$timeStr}:00");
        }

        return Carbon::parse("{$dateStr} 23:59:59");
    }

    public function isOverduePadaReferensi(?CarbonInterface $reference = null): bool
    {
        if ($this->status !== StatusPerizinan::Keluar || $this->tanggal_kembali_aktual !== null) {
            return false;
        }

        $ref = $reference ?? now();

        return $ref->greaterThan($this->resolveDeadline());
    }

    public function isOverduePadaTanggal(string $tanggal): bool
    {
        if ($this->status !== StatusPerizinan::Keluar || $this->tanggal_kembali_aktual !== null) {
            return false;
        }

        if ($tanggal === Carbon::today()->toDateString()) {
            return $this->isOverduePadaReferensi(now());
        }

        $estimasi = $this->estimasi_kembali instanceof CarbonInterface
            ? $this->estimasi_kembali->format('Y-m-d')
            : (string) $this->estimasi_kembali;

        return $estimasi !== '' && $tanggal > $estimasi;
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
