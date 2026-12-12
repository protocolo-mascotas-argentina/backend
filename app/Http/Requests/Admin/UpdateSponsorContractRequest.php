<?php

namespace App\Http\Requests\Admin;

class UpdateSponsorContractRequest extends StoreSponsorContractRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('contract')) ?? false;
    }
}
