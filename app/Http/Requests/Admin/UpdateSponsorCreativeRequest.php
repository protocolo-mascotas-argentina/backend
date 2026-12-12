<?php

namespace App\Http\Requests\Admin;

class UpdateSponsorCreativeRequest extends StoreSponsorCreativeRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('creative')) ?? false;
    }
}
