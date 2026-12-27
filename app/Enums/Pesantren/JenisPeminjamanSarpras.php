<?php

namespace App\Enums\Pesantren;

enum JenisPeminjamanSarpras: string
{
    case PeminjamanAset = 'peminjaman_aset';
    case PermintaanBarang = 'permintaan_barang';

    public function label(): string
    {
        return match ($this) {
            self::PeminjamanAset => 'Peminjaman Alat / Ruangan',
            self::PermintaanBarang => 'Permintaan Perlengkapan',
        };
    }
}
