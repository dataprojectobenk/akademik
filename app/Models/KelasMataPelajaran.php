<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kelas_id',
    'semester_id',
    'mata_pelajaran_id',
    'guru_pengampu_id',
    'kkm',
    'bobot_uh',
    'bobot_pts',
    'bobot_pas',
    'urutan',
    'status_input',
    'submitted_at',
    'submitted_by',
])]
class KelasMataPelajaran extends Model
{
    protected function casts(): array
    {
        return [
            'kkm' => 'decimal:2',
            'bobot_uh' => 'integer',
            'bobot_pts' => 'integer',
            'bobot_pas' => 'integer',
            'urutan' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    public function guruPengampu(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_pengampu_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function raportNilais(): HasMany
    {
        return $this->hasMany(RaportNilai::class);
    }

    public function kbmJurnalPertemuans(): HasMany
    {
        return $this->hasMany(KbmJurnalPertemuan::class);
    }
}
