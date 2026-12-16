<?php

namespace App\Models;

use App\Enums\Tahfidz\JenisSetoranTahfidz;
use App\Enums\Tahfidz\PredikatSetoran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'semester_id',
    'halaqah_id',
    'santri_id',
    'muhaffizh_id',
    'tanggal_setor',
    'jenis_setoran',
    'juz_mulai',
    'juz_sampai',
    'juz',
    'halaman_mulai',
    'halaman_sampai',
    'no_halaman',
    'jumlah_halaman',
    'predikat',
    'nilai_angka',
    'catatan_kendala',
    'input_by',
])]
class TahfidzSetoran extends Model
{
    use SoftDeletes;

    protected $table = 'tahfidz_setorans';

    protected function casts(): array
    {
        return [
            'tanggal_setor' => 'date',
            'jenis_setoran' => JenisSetoranTahfidz::class,
            'juz_mulai' => 'integer',
            'juz_sampai' => 'integer',
            'halaman_mulai' => 'integer',
            'halaman_sampai' => 'integer',
            'jumlah_halaman' => 'integer',
            'predikat' => PredikatSetoran::class,
            'nilai_angka' => 'decimal:2',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function halaqah(): BelongsTo
    {
        return $this->belongsTo(TahfidzHalaqah::class, 'halaqah_id');
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function muhaffizh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'muhaffizh_id');
    }

    public function inputBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by');
    }
}
