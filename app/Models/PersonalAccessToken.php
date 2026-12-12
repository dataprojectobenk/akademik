<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Token API dengan masa berlaku maksimal 1 hari dan penghapusan otomatis untuk token usang/tidak terpakai.
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    use MassPrunable;

    /**
     * Tentukan query token yang dihapus otomatis oleh `model:prune`.
     */
    public function prunable(): Builder
    {
        $cutoff = now()->subDay();

        return static::query()->where(function (Builder $query) use ($cutoff): void {
            $query->where('expires_at', '<=', now())
                ->orWhere(function (Builder $q) use ($cutoff): void {
                    $q->whereNotNull('last_used_at')
                        ->where('last_used_at', '<=', $cutoff);
                })
                ->orWhere(function (Builder $q) use ($cutoff): void {
                    $q->whereNull('last_used_at')
                        ->where('created_at', '<=', $cutoff);
                });
        });
    }

    /**
     * Periksa apakah token sudah tidak dipakai lebih dari 1 hari (24 jam).
     */
    public function isInactiveForOneDay(): bool
    {
        $cutoff = now()->subDay();

        if ($this->last_used_at !== null) {
            return $this->last_used_at->lte($cutoff);
        }

        return $this->created_at !== null && $this->created_at->lte($cutoff);
    }
}
