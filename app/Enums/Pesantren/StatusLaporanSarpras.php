<?php

namespace App\Enums\Pesantren;

enum StatusLaporanSarpras: string
{
    case Dilaporkan = 'dilaporkan';
    case Diproses = 'diproses';
    case MenungguKomponen = 'menunggu_komponen';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Dilaporkan => 'Dilaporkan',
            self::Diproses => 'Sedang Diproses',
            self::MenungguKomponen => 'Menunggu Komponen',
            self::Selesai => 'Selesai Diperbaiki',
            self::Ditolak => 'Ditolak',
        };
    }
}
