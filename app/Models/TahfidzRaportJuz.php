<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahfidz_raport_id',
    'juz_ke',
    'urutan',
    'nilai_tasmi',
    'nilai_munaqosyah',
    'nilai_akhir_juz',
    'penguji_id',
    'penguji_nama_snapshot',
    'tanggal_ujian',
    'is_remedial',
    'catatan',
    'updated_by',
])]
class TahfidzRaportJuz extends Model
{
    protected $table = 'tahfidz_raport_juzs';

    protected function casts(): array
    {
        return [
            'juz_ke' => 'integer',
            'urutan' => 'integer',
            'nilai_tasmi' => 'decimal:2',
            'nilai_munaqosyah' => 'decimal:2',
            'nilai_akhir_juz' => 'decimal:2',
            'tanggal_ujian' => 'date',
            'is_remedial' => 'boolean',
        ];
    }

    public function raport(): BelongsTo
    {
        return $this->belongsTo(TahfidzRaport::class, 'tahfidz_raport_id');
    }

    public function penguji(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penguji_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
