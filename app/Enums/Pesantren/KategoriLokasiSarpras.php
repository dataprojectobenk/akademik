<?php

namespace App\Enums\Pesantren;

enum KategoriLokasiSarpras: string
{
    case Kelas = 'kelas';
    case Asrama = 'asrama';
    case Masjid = 'masjid';
    case KantorLab = 'kantor_lab';
    case Umum = 'umum';

    public function label(): string
    {
        return match ($this) {
            self::Kelas => 'Ruang Kelas',
            self::Asrama => 'Asrama / Kamar',
            self::Masjid => 'Masjid / Mushalla',
            self::KantorLab => 'Kantor / Lab / UKS',
            self::Umum => 'Area Umum',
        };
    }
}
