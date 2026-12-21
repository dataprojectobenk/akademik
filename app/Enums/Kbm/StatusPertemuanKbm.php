<?php

namespace App\Enums\Kbm;

enum StatusPertemuanKbm: string
{
    case Terlaksana = 'terlaksana';
    case Diganti = 'diganti';
    case Kosong = 'kosong';

    public function label(): string
    {
        return match ($this) {
            self::Terlaksana => 'Terlaksana',
            self::Diganti => 'Jam Pengganti',
            self::Kosong => 'Kelas Kosong',
        };
    }
}
