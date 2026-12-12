<?php

namespace App\Services\Prayers;

use App\Models\LostPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PrayersListQuery
{
    public function activeOptedIn(): Collection
    {
        $today = Carbon::today();

        return LostPet::query()
            ->where('status', PostStatus::ACTIVE)
            ->where('prayers_optin', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', $today);
            })
            ->orderBy('lost_at', 'desc')
            ->with(['petable', 'location'])
            ->get();
    }
}
