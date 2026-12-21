<?php

namespace App\Enums\Kesehatan;

enum StatusVerifikasiKesehatan: string
{
    case Approved = 'approved';
    case Pending = 'pending';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Disetujui Kesehatan',
            self::Pending => 'Menunggu Pemeriksaan Kesehatan',
            self::Rejected => 'Ditolak Kesehatan',
        };
    }
}
