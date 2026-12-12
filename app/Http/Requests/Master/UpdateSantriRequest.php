<?php

namespace App\Http\Requests\Master;

class UpdateSantriRequest extends StoreSantriRequest
{
    protected function targetSantriId(): ?int
    {
        return $this->route('santri')?->id;
    }
}
