<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'raport_id',
    'ekstrakurikuler_id',
    'nilai_minat',
    'nilai_kesungguhan',
    'nilai_inovasi',
    'updated_by',
])]
class RaportEkstrakurikuler extends Model
{
    public function raport(): BelongsTo
    {
        return $this->belongsTo(Raport::class);
    }

    public function ekstrakurikuler(): BelongsTo
    {
        return $this->belongsTo(Ekstrakurikuler::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
