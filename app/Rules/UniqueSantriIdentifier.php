<?php

namespace App\Rules;

use App\Models\Santri;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UniqueSantriIdentifier implements ValidationRule
{
    public function __construct(
        private readonly string $column,
        private readonly string $label,
        private readonly ?int $ignoreId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $normalized = trim((string) $value);
        if ($normalized === '') {
            return;
        }

        $conflict = Santri::withTrashed()
            ->where($this->column, $normalized)
            ->when($this->ignoreId !== null, fn ($q) => $q->where('id', '!=', $this->ignoreId))
            ->first(['id', 'nama_lengkap', 'deleted_at']);

        if (! $conflict) {
            return;
        }

        if ($conflict->trashed()) {
            $fail("{$this->label} sudah terdaftar di Arsip Santri atas nama {$conflict->nama_lengkap}. Pulihkan atau hapus permanen dari tab Arsip jika ingin dipakai ulang.");

            return;
        }

        $fail("{$this->label} sudah terdaftar.");
    }
}
