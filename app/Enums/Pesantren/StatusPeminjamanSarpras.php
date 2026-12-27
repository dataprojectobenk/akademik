<?php

namespace App\Enums\Pesantren;

enum StatusPeminjamanSarpras: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case Dipinjam = 'dipinjam';
    case Dikembalikan = 'dikembalikan';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Persetujuan',
            self::Disetujui => 'Disetujui / Siap Diambil',
            self::Dipinjam => 'Sedang Dipinjam',
            self::Dikembalikan => 'Selesai / Dikembalikan',
            self::Ditolak => 'Ditolak',
        };
    }
}
