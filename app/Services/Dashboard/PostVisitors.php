<?php

namespace App\Services\Dashboard;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\View\Components\UserAvatar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Activity;

/**
 * Members who opened a post's pet profile since it was published, read from
 * the `hits` activity log the profile page writes for signed-in visitors.
 * Shown to the owner on the dashboard and to everyone on the pet profile and
 * the search report.
 *
 * The owner, banned and anonymized accounts are left out. Private profiles
 * still show up, as initials with no link ({@see UserAvatar}),
 * so the owner sees how many people looked without learning who they are.
 */
class PostVisitors
{
    public const LOG_NAME = 'hits';

    public const DESCRIPTION = 'visualizó el perfil de mascota';

    public const FACES = 5;

    /**
     * How long the pet profile and the search report reuse a post's visitors:
     * the profile is busy and every signed-in view adds a hit.
     */
    public const PAGE_CACHE_SECONDS = 600;

    /**
     * Candidates fetched per face: enough to put real pictures first without
     * loading every visitor.
     */
    private const OVERSAMPLE = 4;

    /**
     * Most recent visitors first, with real public pictures ahead of initials.
     *
     * @return array{faces: Collection<int, User>, total: int}
     */
    public function for(LostPet|FoundPet|SeenPet $post): array
    {
        $visitors = $this->visitors($post);

        $total = (clone $visitors)->count();

        if ($total === 0) {
            return ['faces' => collect(), 'total' => 0];
        }

        $faces = $visitors
            ->orderByDesc($this->visits($post)
                ->selectRaw('max(created_at)')
                ->whereColumn('causer_id', 'users.id'))
            ->with('profile.media')
            ->limit(self::FACES * self::OVERSAMPLE)
            ->get()
            ->sortBy(fn (User $user): int => $user->hasPublicProfile() && $user->hasOwnPicture() ? 0 : 1)
            ->take(self::FACES)
            ->values();

        return ['faces' => $faces, 'total' => $total];
    }

    /**
     * {@see self::for()} reused for a few minutes, for pages anyone may open.
     *
     * @return array{faces: Collection<int, User>, total: int}
     */
    public function forPage(LostPet|FoundPet|SeenPet $post): array
    {
        return Cache::remember(
            'post-visitors:'.$post->getMorphClass().':'.$post->getKey(),
            self::PAGE_CACHE_SECONDS,
            fn (): array => $this->for($post),
        );
    }

    /**
     * @return Builder<User>
     */
    protected function visitors(LostPet|FoundPet|SeenPet $post): Builder
    {
        return User::query()
            ->whereIn('users.id', $this->visits($post)->select('causer_id'))
            ->when($post->user_id !== null, fn (Builder $query) => $query->where('users.id', '!=', $post->user_id))
            ->whereNull('banned_at')
            ->whereNull('anonymized_at');
    }

    /**
     * @return Builder<Activity>
     */
    protected function visits(LostPet|FoundPet|SeenPet $post): Builder
    {
        return Activity::query()
            ->where('log_name', self::LOG_NAME)
            ->where('description', self::DESCRIPTION)
            ->where('subject_type', (new Pet)->getMorphClass())
            ->where('subject_id', $post->petable_id)
            ->where('causer_type', (new User)->getMorphClass())
            ->when($post->created_at !== null, fn (Builder $query) => $query->where('created_at', '>=', $post->created_at));
    }
}
