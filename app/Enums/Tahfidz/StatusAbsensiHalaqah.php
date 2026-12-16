<?php

namespace App\Enums\Tahfidz;

enum StatusAbsensiHalaqah: string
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

    public function isKetidakhadiran(bool $terlambatDihitungHadir = true): bool
    {
        if ($this === self::Terlambat) {
            return ! $terlambatDihitungHadir;
        }

        return true;
    }

    public function shortCode(): string
    {
        return match ($this) {
            self::Sakit => 'S',
            self::Izin => 'I',
            self::Alpa => 'A',
            self::Terlambat => 'T',
        };
    }
}
