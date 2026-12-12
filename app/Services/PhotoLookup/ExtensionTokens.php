<?php

namespace App\Services\PhotoLookup;

use App\Models\User;
use Illuminate\Support\Collection;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Tokens the browser extension uses to run photo searches for an account. A
 * token can only run and read that account's searches; credits and the monthly
 * allowance are the same as on the site.
 */
class ExtensionTokens
{
    public const ABILITY = 'photo-lookup';

    public const NAME = 'Extensión del navegador';

    public function issue(User $user): string
    {
        return $user->createToken(self::NAME, [self::ABILITY], now()->addYear())->plainTextToken;
    }

    /**
     * @return Collection<int, PersonalAccessToken>
     */
    public function of(User $user): Collection
    {
        return $user->tokens()
            ->where('name', self::NAME)
            ->latest()
            ->get();
    }

    public function revoke(User $user, int $tokenId): bool
    {
        return $user->tokens()->where('name', self::NAME)->whereKey($tokenId)->delete() > 0;
    }
}
