<?php

namespace App\Enums\Tahfidz;

enum JenisSetoranTahfidz: string
{
    case Ziyadah = 'ziyadah';
    case Dauriyyah = 'dauriyyah';
    case Itqoniyyah = 'itqoniyyah';

    public function label(): string
    {
        return match ($this) {
            self::Ziyadah => 'Ziyadah',
            self::Dauriyyah => 'Dauriyyah',
            self::Itqoniyyah => 'Itqoniyyah',
        };
    }
}
