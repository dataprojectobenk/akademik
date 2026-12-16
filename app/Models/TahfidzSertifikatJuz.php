<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahfidz_sertifikat_id',
    'juz_ke',
    'urutan',
    'nilai_tasmi',
    'nilai_munaqosyah',
    'penguji_id',
    'penguji_nama_snapshot',
    'tanggal_ujian',
])]
class TahfidzSertifikatJuz extends Model
{
    protected $table = 'tahfidz_sertifikat_juzs';

    protected function casts(): array
    {
        return [
            'juz_ke' => 'integer',
            'urutan' => 'integer',
            'nilai_tasmi' => 'decimal:2',
            'nilai_munaqosyah' => 'decimal:2',
            'tanggal_ujian' => 'date',
        ];
    }

    public function sertifikat(): BelongsTo
    {
        return $this->belongsTo(TahfidzSertifikat::class, 'tahfidz_sertifikat_id');
    }

    public function penguji(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penguji_id');
    }
}
