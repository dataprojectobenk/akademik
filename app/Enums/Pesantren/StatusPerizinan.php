<?php

namespace App\Enums\Pesantren;

enum StatusPerizinan: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Keluar = 'keluar';
    case Kembali = 'kembali';
    case Terlambat = 'terlambat';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Persetujuan',
            self::Disetujui => 'Disetujui',
            self::Keluar => 'Sedang Keluar / Pulang',
            self::Kembali => 'Sudah Kembali',
            self::Terlambat => 'Kembali Terlambat',
            self::Ditolak => 'Ditolak',
        };
    }
}
