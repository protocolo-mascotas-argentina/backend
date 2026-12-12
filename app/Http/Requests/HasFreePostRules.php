<?php

namespace App\Http\Requests;

use App\Services\Posts\FreeLostPostPolicy;
use Illuminate\Validation\Validator;

trait HasFreePostRules
{
    /**
     * Every lost pet post is published for free, but each account gets one
     * case for life so the same pet is not posted twice. A family that needs
     * another one asks support, who widens the allowance.
     */
    protected function validateFreePostAllowance(Validator $validator): void
    {
        if (app(FreeLostPostPolicy::class)->allows($this->user())) {
            return;
        }

        $validator->errors()->add('free_post_allowance', FreeLostPostPolicy::EXHAUSTED_MESSAGE);
    }
}
