<?php

namespace App\View\Components\Pet\V2;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * One-click "seguir este caso" for gathering admins: each gathering they run
 * gets a follow/unfollow toggle on the post. Following assigns the gathering,
 * which is what rings their bell when the family updates the case. The family
 * itself never sees it; they ask for help through the gathering selector.
 */
class GatheringVolunteer extends Component
{
    /**
     * Posts still worth following.
     *
     * @var array<int, string>
     */
    private const OPEN_STATUSES = [
        PostStatus::ACTIVE->value,
        PostStatus::EXPIRED->value,
        PostStatus::UNREACHABLE->value,
    ];

    public bool $show = false;

    public bool $isFoundCase;

    /**
     * Attach and detach URLs with a __SLUG__ placeholder for the gathering.
     */
    public ?string $attachTemplate = null;

    public ?string $detachTemplate = null;

    /**
     * @var list<array{slug: string, name: string, zone: ?string, avatar: string, following: bool}>
     */
    public array $gatherings = [];

    public function __construct(public Pet $pet)
    {
        $post = $pet->lostPet ?? $pet->foundPet;
        $this->isFoundCase = $post instanceof FoundPet;

        $user = auth()->user();

        if (! $user instanceof User || $post === null || ! $this->worthFollowing($user, $post)) {
            return;
        }

        $following = $post->activeGatherings()->pluck('gatherings.id');

        $this->gatherings = $user->gatherings()
            ->wherePivot('role', 'admin')
            ->active()
            ->orderBy('name')
            ->get()
            ->map(fn (Gathering $gathering): array => [
                'slug' => $gathering->slug,
                'name' => $gathering->name,
                'zone' => $gathering->zone,
                'avatar' => $gathering->getAvatarUrl(),
                'following' => $following->contains($gathering->id),
            ])
            ->values()
            ->all();

        $this->show = $this->gatherings !== [];

        if ($this->show) {
            $this->attachTemplate = $post->gatheringRoute('attach', '__SLUG__');
            $this->detachTemplate = $post->gatheringRoute('detach', '__SLUG__');
        }
    }

    private function worthFollowing(User $user, LostPet|FoundPet $post): bool
    {
        return in_array($post->status, self::OPEN_STATUSES, true)
            && ! $user->can(PetPostAbility::Manage, $post);
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.gathering-volunteer');
    }
}
