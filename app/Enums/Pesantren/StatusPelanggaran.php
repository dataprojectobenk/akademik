<?php

namespace App\Enums\Pesantren;

enum StatusPelanggaran: string
{
    case Tercatat = 'tercatat';
    case Pembinaan = 'pembinaan';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Tercatat => 'Tercatat',
            self::Pembinaan => 'Dalam Pembinaan',
            self::Selesai => 'Selesai',
        };
    }
}
