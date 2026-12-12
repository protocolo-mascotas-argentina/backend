<?php

namespace App\Http\Requests\Admin;

class UpdateSponsorRequest extends StoreSponsorRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('sponsor')) ?? false;
    }
}
