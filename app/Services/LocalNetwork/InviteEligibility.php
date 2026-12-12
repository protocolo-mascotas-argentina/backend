<?php

namespace App\Services\LocalNetwork;

use App\Models\LocalNetwork;
use App\Models\LocalNetworkInvite;
use App\Models\User;
use App\Utils\Enums\LocalNetworkInviteStatus;
use Illuminate\Support\Collection;

/**
 * The fatigue rules for invitations, in one place: nobody is invited twice a
 * month, re-invited after saying no, or invited at all after opting out.
 */
class InviteEligibility
{
    public function canInvite(LocalNetwork $network, string $email, ?int $userId): bool
    {
        $userIds = $userId === null ? [] : [$userId];

        return ! $this->blockedUserIds($network, $userIds)->contains($userId)
            && ! $this->emailIsBlocked($network, $email);
    }

    /**
     * Which of the given users must not be invited to this network right now.
     * Without a network (a preview before it exists) only the global rules apply.
     *
     * @param  array<int, int>  $userIds
     * @return Collection<int, int>
     */
    public function blockedUserIds(?LocalNetwork $network, array $userIds): Collection
    {
        if (empty($userIds)) {
            return collect();
        }

        $members = $network === null
            ? collect()
            : $network->members()->withTrashed()->whereIn('user_id', $userIds)->pluck('user_id');

        $optedOut = User::query()
            ->whereIn('id', $userIds)
            ->whereNotNull('local_network_invites_opted_out_at')
            ->pluck('id');

        $invites = LocalNetworkInvite::query()
            ->whereIn('user_id', $userIds)
            ->where(fn ($query) => $query
                ->where('sent_at', '>=', now()->subDays($this->cooldownDays()))
                ->orWhere('status', LocalNetworkInviteStatus::OptedOut->value)
                ->when($network !== null, fn ($query) => $query->orWhere(fn ($declined) => $declined
                    ->where('local_network_id', $network->id)
                    ->where('status', LocalNetworkInviteStatus::Declined->value))))
            ->pluck('user_id');

        return $members->merge($optedOut)->merge($invites)->unique()->values();
    }

    private function emailIsBlocked(LocalNetwork $network, string $email): bool
    {
        return LocalNetworkInvite::query()
            ->whereRaw('LOWER(email) = ?', [strtolower($email)])
            ->where(fn ($query) => $query
                ->where('sent_at', '>=', now()->subDays($this->cooldownDays()))
                ->orWhere('status', LocalNetworkInviteStatus::OptedOut->value)
                ->orWhere(fn ($declined) => $declined
                    ->where('local_network_id', $network->id)
                    ->where('status', LocalNetworkInviteStatus::Declined->value)))
            ->exists();
    }

    private function cooldownDays(): int
    {
        return (int) config('biz.local_network.invite_cooldown_days');
    }
}
