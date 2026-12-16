<?php

namespace App\Enums\Tahfidz;

enum StatusRaportTahfidz: string
{
    case Draft = 'draft';
    case Final = 'final';
    case Published = 'published';
}
