<?php

namespace App\View\Composers;

use App\Models\User;
use Illuminate\View\View;

class ImpersonationComposer
{
    public function compose(View $view): void
    {
        $impersonationData = session()->get('impersonate');

        if ($impersonationData) {
            $impersonatedUser = User::find($impersonationData['impersonated_id']);

            $view->with([
                'isImpersonating' => true,
                'impersonatedUser' => $impersonatedUser,
            ]);
        } else {
            $view->with([
                'isImpersonating' => false,
                'impersonatedUser' => null,
            ]);
        }
    }
}
