<?php

namespace App\Enums\Pesantren;

enum UrgensiLaporanSarpras: string
{
    case Rendah = 'rendah';
    case Sedang = 'sedang';
    case Tinggi = 'tinggi';

    public function label(): string
    {
        return match ($this) {
            self::Rendah => 'Rendah',
            self::Sedang => 'Sedang',
            self::Tinggi => 'Tinggi / Mendesak',
        };
    }
}
