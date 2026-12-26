<?php

namespace App\Enums\Pesantren;

enum JenisPerizinan: string
{
    case KeluarPondok = 'keluar_pondok';
    case Pulang = 'pulang';
    case KegiatanLuar = 'kegiatan_luar';
    case SakitPulang = 'sakit_pulang';

    public function label(): string
    {
        return match ($this) {
            self::KeluarPondok => 'Izin Keluar Pondok',
            self::Pulang => 'Izin Pulang',
            self::KegiatanLuar => 'Kegiatan / Lomba Luar',
            self::SakitPulang => 'Pulang (Sakit)',
        };
    }
}
