<?php

namespace App\Enums\Kesehatan;

enum StatusPerawatanKesehatan: string
{
    case DirawatUks = 'dirawat_uks';
    case IstirahatAsrama = 'istirahat_asrama';
    case PulangSakit = 'pulang_sakit';
    case Sembuh = 'sembuh';

    public function label(): string
    {
        return match ($this) {
            self::DirawatUks => 'Dirawat di UKS',
            self::IstirahatAsrama => 'Istirahat di Asrama',
            self::PulangSakit => 'Pulang (Sakit)',
            self::Sembuh => 'Sembuh',
        };
    }
}
