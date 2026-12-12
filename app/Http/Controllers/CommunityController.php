<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Community\CommunityMembers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CommunityController extends Controller
{
    private const PER_PAGE = 24;

    public function index(): View
    {
        $page = (int) request()->get('page', 1);

        $users = $this->cachedMembers();

        $paginated = new LengthAwarePaginator(
            $users->forPage($page, self::PER_PAGE),
            $users->count(),
            self::PER_PAGE,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        $showDetails = Auth::check();

        $decorated = $paginated->through(fn (User $user) => $this->present($user, $showDetails));

        return view('community.index', [
            'users' => $decorated,
            'showDetails' => $showDetails,
            'totalMembers' => $users->count(),
        ]);
    }

    /**
     * Most trusted first: by paw, then by the internal reputation score, then
     * by who was around most recently, and finally the oldest accounts. A
     * restricted account sorts like one without history, so the order never
     * gives the restriction away.
     *
     * @return Collection<int, User>
     */
    private function cachedMembers(): Collection
    {
        return Cache::remember('community-users', now()->addMinutes(60), function () {
            return CommunityMembers::query()
                ->with(['profile', 'profile.media'])
                ->orderByRaw("case reputation_level when 'gold' then 3 when 'silver' then 2 when 'bronze' then 1 else 0 end desc")
                ->orderByRaw('case when reputation_score > 0 then reputation_score else 0 end desc')
                ->orderByRaw('last_seen is null, last_seen desc')
                ->orderBy('created_at')
                ->get();
        });
    }

    /**
     * Guests only get the alias and avatar; personal details are reserved for
     * authenticated members.
     */
    private function present(User $user, bool $showDetails): object
    {
        $profile = $user->profile;

        return (object) [
            'id' => $user->id,
            'name' => $showDetails ? ($profile?->fullName ?: $user->name) : null,
            'role' => $showDetails ? $profile?->role : null,
            'location' => $showDetails ? $profile?->location : null,
            'reputation' => $user->publicReputation(),
            'isOnline' => $showDetails && $user->isOnline(),
            'username' => $user->username,
            'avatar' => $user->avatarUrl(),
            'profileUrl' => ($profile && $profile->is_public && $user->username)
                ? route('user.profile.public', $user->username)
                : null,
        ];
    }
}
