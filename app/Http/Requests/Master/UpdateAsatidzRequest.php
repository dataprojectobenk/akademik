<?php

namespace App\Http\Requests\Master;

use App\Models\User;

class UpdateAsatidzRequest extends StoreAsatidzRequest
{
    public function authorize(): bool
    {
        if (! parent::authorize()) {
            return false;
        }

        $target = $this->route('asatidz');
        if ($target instanceof User && $target->role === 'super_admin' && $this->user()?->role !== 'super_admin') {
            return false;
        }

        return true;
    }

    protected function targetUserId(): ?int
    {
        return $this->route('asatidz')?->id;
    }
}
