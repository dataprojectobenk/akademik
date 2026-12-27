<?php

namespace App\Enums\Pesantren;

enum KategoriBarangSarpras: string
{
    case MejaKursi = 'meja_kursi';
    case Elektronik = 'elektronik';
    case ListrikAir = 'listrik_air';
    case Bangunan = 'bangunan';
    case Ibadah = 'ibadah';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::MejaKursi => 'Meja, Kursi & Mebel',
            self::Elektronik => 'Elektronik & Audio/Visual',
            self::ListrikAir => 'Listrik, Lampu & Sanitasi',
            self::Bangunan => 'Bangunan, Pintu & Jendela',
            self::Ibadah => 'Perlengkapan Ibadah',
            self::Lainnya => 'Lainnya',
        };
    }
}
