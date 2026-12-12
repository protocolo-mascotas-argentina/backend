<?php

namespace App\Http\Requests\Admin;

class UpdateZoneRequest extends StoreZoneRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('zone')) ?? false;
    }
}
