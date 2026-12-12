<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'raport_id',
    'kelas_mata_pelajaran_id',
    'nilai_pts',
    'uh_1',
    'uh_2',
    'uh_3',
    'uh_4',
    'nilai_pas',
    'nilai_murni',
    'nilai_remedial',
    'is_remedial',
    'nilai_akademik',
    'predikat_minat',
    'kkm_snapshot',
    'updated_by',
])]
class RaportNilai extends Model
{
    protected function casts(): array
    {
        return [
            'nilai_pts' => 'decimal:2',
            'uh_1' => 'decimal:2',
            'uh_2' => 'decimal:2',
            'uh_3' => 'decimal:2',
            'uh_4' => 'decimal:2',
            'nilai_pas' => 'decimal:2',
            'nilai_murni' => 'decimal:2',
            'nilai_remedial' => 'decimal:2',
            'is_remedial' => 'boolean',
            'nilai_akademik' => 'decimal:2',
            'kkm_snapshot' => 'decimal:2',
        ];
    }

    public function raport(): BelongsTo
    {
        return $this->belongsTo(Raport::class);
    }

    public function kelasMataPelajaran(): BelongsTo
    {
        return $this->belongsTo(KelasMataPelajaran::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isTuntas(): bool
    {
        if ($this->nilai_akademik === null) {
            return false;
        }

        return (float) $this->nilai_akademik >= (float) $this->kkm_snapshot;
    }
}
