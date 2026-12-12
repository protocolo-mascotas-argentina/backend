<?php

namespace App\Filters\UserPresets;

use Illuminate\Support\Collection;

class UserPresetsRegistry
{
    /** @return Collection<UserPreset> */
    public static function all(): Collection
    {
        return collect([
            new RecentUsersPreset,
            new RecentlyActiveUsersPreset,
            new InactiveUsersPreset,
            new NeverLoggedInPreset,
            new WithRolesPreset,
            new WithProfilePreset,
            new TopContributorsPreset,
            // Add others like: new InactiveUsersPreset(), new AdminUsersPreset() etc.
        ]);
    }

    public static function findByKey(string $key): ?UserPreset
    {
        return self::all()->firstWhere(fn (UserPreset $preset) => $preset->key() === $key);
    }
}
