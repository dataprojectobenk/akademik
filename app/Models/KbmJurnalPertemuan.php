<?php

namespace App\Models;

use App\Enums\Kbm\StatusPertemuanKbm;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'semester_id',
    'kelas_id',
    'kelas_mata_pelajaran_id',
    'guru_id',
    'tanggal',
    'pertemuan_ke',
    'jam_ke_mulai',
    'jam_ke_selesai',
    'jumlah_jp',
    'status_pertemuan',
    'materi_diajarkan',
    'rencana_pertemuan_berikutnya',
    'catatan_kbm',
    'total_santri_aktif',
    'jumlah_hadir',
    'jumlah_tidak_hadir',
    'jumlah_terlambat',
    'updated_by',
])]
class KbmJurnalPertemuan extends Model
{
    protected $table = 'kbm_jurnal_pertemuans';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'pertemuan_ke' => 'integer',
            'jam_ke_mulai' => 'integer',
            'jam_ke_selesai' => 'integer',
            'jumlah_jp' => 'integer',
            'status_pertemuan' => StatusPertemuanKbm::class,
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

    public function kelasMataPelajaran(): BelongsTo
    {
        return $this->belongsTo(KelasMataPelajaran::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function ketidakhadirans(): HasMany
    {
        return $this->hasMany(KbmAbsensiKetidakhadiran::class, 'kbm_jurnal_pertemuan_id');
    }

    public function kesehatanPerawatans(): HasMany
    {
        return $this->hasMany(KesehatanPerawatan::class, 'kbm_jurnal_pertemuan_id');
    }
}
