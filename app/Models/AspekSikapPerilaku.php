<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kategori', 'nama', 'urutan', 'is_active'])]
class AspekSikapPerilaku extends Model
{
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function raportSikapPerilakus(): HasMany
    {
        return $this->hasMany(RaportSikapPerilaku::class);
    }
}
