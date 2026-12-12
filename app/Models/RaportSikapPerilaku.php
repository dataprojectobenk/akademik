<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'raport_id',
    'aspek_sikap_perilaku_id',
    'predikat',
    'updated_by',
])]
class RaportSikapPerilaku extends Model
{
    public function raport(): BelongsTo
    {
        return $this->belongsTo(Raport::class);
    }

    public function aspekSikapPerilaku(): BelongsTo
    {
        return $this->belongsTo(AspekSikapPerilaku::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
