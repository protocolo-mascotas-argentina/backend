<?php

namespace App\Services\LocalNetwork;

use App\Models\LocalNetwork;
use App\Models\LocalNetworkMissionCheckin;
use App\Utils\Enums\LocalNetworkMemberStatus;

class NetworkHealth
{
    /**
     * The network's north star: share of active members who took at least one
     * action (a mission check-in) in the recent window.
     *
     * @return array{active_members: int, pending_members: int, acting_members: int, active_ratio: ?float, checkins: int}
     */
    public function handle(LocalNetwork $network): array
    {
        $since = now()->subDays((int) config('biz.local_network.active_window_days'));

        $activeMemberIds = $network->members()
            ->where('status', LocalNetworkMemberStatus::Active->value)
            ->pluck('user_id');

        $checkins = LocalNetworkMissionCheckin::query()
            ->whereHas('mission', fn ($query) => $query->where('local_network_id', $network->id))
            ->where('created_at', '>=', $since);

        $actingMembers = (clone $checkins)
            ->whereIn('user_id', $activeMemberIds)
            ->distinct()
            ->count('user_id');

        return [
            'active_members' => $activeMemberIds->count(),
            'pending_members' => $network->members()->where('status', LocalNetworkMemberStatus::Pending->value)->count(),
            'acting_members' => $actingMembers,
            'active_ratio' => $activeMemberIds->isEmpty() ? null : round($actingMembers / $activeMemberIds->count() * 100, 1),
            'checkins' => $checkins->count(),
        ];
    }
}
