<?php

namespace App\Listeners;

use App\Models\LocalNetworkMember;
use App\Models\User;
use App\Utils\Enums\LocalNetworkMemberStatus;
use Illuminate\Auth\Events\Verified;

/**
 * Someone who joined a Red Local before verifying their email becomes an
 * active member the moment they verify.
 */
class ActivateLocalNetworkMembershipsOnVerification
{
    public function handle(Verified $event): void
    {
        LocalNetworkMember::query()
            ->where('user_id', $event->user instanceof User ? $event->user->id : 0)
            ->where('status', LocalNetworkMemberStatus::Pending->value)
            ->update(['status' => LocalNetworkMemberStatus::Active->value]);
    }
}
