<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahfidz_raport_id',
    'nilai_bacaan_halaman_acak',
    'nilai_halaman_talaqqi',
    'nilai_lainnya',
    'catatan',
    'nilai_rata_rata',
    'updated_by',
])]
class TahfidzRaportTahsin extends Model
{
    protected $table = 'tahfidz_raport_tahsins';

    protected function casts(): array
    {
        return [
            'nilai_bacaan_halaman_acak' => 'decimal:2',
            'nilai_halaman_talaqqi' => 'decimal:2',
            'nilai_lainnya' => 'decimal:2',
            'nilai_rata_rata' => 'decimal:2',
        ];
    }

    public function raport(): BelongsTo
    {
        return $this->belongsTo(TahfidzRaport::class, 'tahfidz_raport_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
