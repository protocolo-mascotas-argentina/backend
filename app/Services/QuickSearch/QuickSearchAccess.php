<?php

namespace App\Services\QuickSearch;

use App\Models\User;
use App\Settings\QuickSearchSettings;

/**
 * Who reaches "Búsqueda rápida" while it is in beta. With the audience set to
 * staff only accounts with the `system` permission see it, guests included in
 * nobody; once opened, guests see the box (and are sent to log in) and
 * verified accounts search.
 */
class QuickSearchAccess
{
    public function __construct(private QuickSearchSettings $settings) {}

    public function isVisibleTo(?User $user): bool
    {
        if (! config('biz.quick_search.enabled')) {
            return false;
        }

        if ($this->settings->audience === QuickSearchSettings::AUDIENCE_VERIFIED) {
            return true;
        }

        return $user !== null && $user->can('system');
    }
}
