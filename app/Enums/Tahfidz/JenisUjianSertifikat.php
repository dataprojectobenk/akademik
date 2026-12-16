<?php

namespace App\Enums\Tahfidz;

enum JenisUjianSertifikat: string
{
    case Ptm = 'PTM';
    case Pam = 'PAM';

    public function label(): string
    {
        return match ($this) {
            self::Ptm => 'Penilaian Tengah Mustawa (PTM - 3 Juz)',
            self::Pam => 'Penilaian Akhir Mustawa (PAM - 6 Juz)',
        };
    }

    public function targetJuzCount(): int
    {
        return match ($this) {
            self::Ptm => 3,
            self::Pam => 6,
        };
    }
}
