<?php

namespace App\Enums\Tahfidz;

enum StatusSertifikatTahfidz: string
{
    case Draft = 'draft';
    case Terbit = 'terbit';
    case Remedial = 'remedial';
}
