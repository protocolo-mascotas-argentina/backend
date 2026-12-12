<?php

namespace App\Services\Community;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Who counts as a member of the community, for the "miembros" line on the
 * wall. A member is a user who verified their email: unconfirmed signups and
 * bots never inflate the number, and /comunidad lists the same people.
 *
 * The faces shown next to the count mix growth and activity: the newest
 * member first, then the most recently seen. Only members with a public
 * profile and a picture of their own qualify, so no placeholder silhouettes
 * and no private accounts.
 */
class CommunityMembers
{
    public const FACES = 7;

    public const COUNT_CACHE_KEY = 'community.members.count';

    public const FACES_CACHE_KEY = 'community.members.faces';

    public function count(): int
    {
        return Cache::remember(self::COUNT_CACHE_KEY, now()->addHour(), fn (): int => self::query()->count());
    }

    /**
     * Avatars for the stack next to the count; empty when fewer than
     * {@see self::FACES} members qualify, so the line falls back to text.
     *
     * @return list<array{avatar:string, username:string}>
     */
    public function faces(): array
    {
        return Cache::remember(self::FACES_CACHE_KEY, now()->addHour(), fn (): array => $this->pickFaces());
    }

    /**
     * @return Builder<User>
     */
    public static function query(): Builder
    {
        return User::query()->whereNotNull('email_verified_at');
    }

    /**
     * @return list<array{avatar:string, username:string}>
     */
    private function pickFaces(): array
    {
        $newest = $this->withFace()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if ($newest === null) {
            return [];
        }

        $active = $this->withFace()
            ->whereKeyNot($newest->id)
            ->whereNotNull('last_seen')
            ->orderByDesc('last_seen')
            ->orderByDesc('id')
            ->limit(self::FACES - 1)
            ->get();

        $faces = collect([$newest])->concat($active);

        if ($faces->count() < self::FACES) {
            return [];
        }

        return $faces
            ->map(fn (User $user): array => [
                'avatar' => $user->avatarUrl(),
                'username' => (string) $user->username,
            ])
            ->values()
            ->all();
    }

    /**
     * @return Builder<User>
     */
    private function withFace(): Builder
    {
        return self::query()
            ->with(['profile.media'])
            ->whereHas('profile', fn (Builder $profile) => $profile->where('is_public', true))
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $oauth) => $oauth->whereNotNull('avatar')->where('avatar', '!=', ''))
                ->orWhereHas('profile.media', fn (Builder $media) => $media->where('collection_name', 'avatar')));
    }
}
