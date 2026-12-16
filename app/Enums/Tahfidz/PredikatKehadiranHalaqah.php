<?php

namespace App\Enums\Tahfidz;

enum PredikatKehadiranHalaqah: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';

    public function keterangan(): string
    {
        return match ($this) {
            self::A => 'Baik Tanpa Catatan',
            self::B => 'Cukup',
            self::C => 'Kurang dan Perlu Perbaikan',
            self::D => 'Belum Ujian Kenaikan Juz / Buruk dan Sangat Perlu Perbaikan',
        };
    }
}
