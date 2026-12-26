<?php

namespace App\Enums\Pesantren;

enum KategoriKegiatanHarian: string
{
    case Shalat = 'shalat';
    case Asrama = 'asrama';
    case Umum = 'umum';

    public function label(): string
    {
        return match ($this) {
            self::Shalat => 'Shalat Wajib',
            self::Asrama => 'Asrama',
            self::Umum => 'Kegiatan Umum',
        };
    }
}
