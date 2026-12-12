<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'raport_id',
    'jenis_kegiatan',
    'keterangan_nilai',
    'urutan',
    'updated_by',
])]
class RaportPrestasi extends Model
{
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    public function raport(): BelongsTo
    {
        return $this->belongsTo(Raport::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
