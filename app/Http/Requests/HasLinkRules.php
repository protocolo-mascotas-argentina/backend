<?php

namespace App\Http\Requests;

use App\Rules\SafeExternalUrl;
use Illuminate\Contracts\Validation\ValidationRule;

trait HasLinkRules
{
    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function linkRules(): array
    {
        $rules = ['nullable', 'string', 'max:500', new SafeExternalUrl];

        return [
            'link_instagram' => $rules,
            'link_facebook' => $rules,
            'link_other' => $rules,
        ];
    }
}
