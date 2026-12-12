<?php

namespace App\Services\LocalNetwork;

use App\Models\LocalNetwork;
use App\Models\LocalNetworkMember;
use App\Models\User;
use App\Utils\Enums\LocalNetworkInviteStatus;
use App\Utils\Enums\LocalNetworkMemberRole;
use App\Utils\Enums\LocalNetworkMemberStatus;

class JoinNetwork
{
    /**
     * Make the user a member, whichever door they came through (invite, a
     * member's link, the network page). Without a verified email they stay
     * pending: they can read the missions but not act on them yet.
     */
    public function handle(LocalNetwork $network, User $user, ?string $referralCode = null): LocalNetworkMember
    {
        $existing = $network->members()->withTrashed()->where('user_id', $user->id)->first();

        if ($existing !== null && ! $existing->trashed()) {
            return $existing;
        }

        $referrer = $referralCode === null ? null : $network->members()
            ->where('referral_code', $referralCode)
            ->where('user_id', '!=', $user->id)
            ->first();

        $attributes = [
            'role' => LocalNetworkMemberRole::Member,
            'status' => $user->hasVerifiedEmail() ? LocalNetworkMemberStatus::Active : LocalNetworkMemberStatus::Pending,
            'referred_by_member_id' => $referrer?->id,
            'joined_at' => now(),
        ];

        if ($existing !== null) {
            $existing->restore();
            $existing->update($attributes);
            $member = $existing;
        } else {
            $member = $network->members()->create(['user_id' => $user->id, ...$attributes]);
        }

        $network->invites()
            ->where('status', LocalNetworkInviteStatus::Pending->value)
            ->where(fn ($query) => $query
                ->where('user_id', $user->id)
                ->orWhereRaw('LOWER(email) = ?', [strtolower($user->email)]))
            ->update([
                'status' => LocalNetworkInviteStatus::Accepted->value,
                'user_id' => $user->id,
                'accepted_at' => now(),
            ]);

        activity()
            ->performedOn($network)
            ->causedBy($user)
            ->withProperties(['referred_by_member_id' => $referrer?->id])
            ->log('se unió a una Red Local');

        return $member;
    }
}
