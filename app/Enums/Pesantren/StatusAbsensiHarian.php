<?php

namespace App\Enums\Pesantren;

enum StatusAbsensiHarian: string
{
    case Sakit = 'sakit';
    case Izin = 'izin';
    case Alpa = 'alpa';
    case Terlambat = 'terlambat';

    public function label(): string
    {
        return match ($this) {
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
            self::Alpa => 'Alpa',
            self::Terlambat => 'Terlambat',
        };
    }

    public function isKetidakhadiran(): bool
    {
        return in_array($this, [self::Sakit, self::Izin, self::Alpa], true);
    }
}
