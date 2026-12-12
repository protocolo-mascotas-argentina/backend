<?php

namespace App\Services\Community;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Meetup;
use App\Models\PetComparison;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/**
 * Picks the faces shown next to a count of people who did something together
 * (supported a post, voted on a pair, signed up for a charla), so the number
 * reads as people rather than a statistic.
 *
 * Only public profiles are shown; everyone else still counts in the total.
 * Real pictures come before generated initials, since a row of initials
 * looks empty. The viewer is either put first ("vos y 12 más") or left out,
 * for pages that draw the viewer's own face as they act.
 */
class FacePile
{
    public const FACES = 5;

    public function __construct(private readonly CaseHelpers $caseHelpers) {}

    /**
     * Candidates fetched per face: enough to skip private profiles and
     * initials without loading everyone.
     */
    private const OVERSAMPLE = 4;

    /**
     * @return Collection<int, User>
     */
    public function supporters(LostPet|FoundPet|SeenPet $supportable, ?User $viewer, bool $excludeViewer = false): Collection
    {
        return $this->fromRelation($supportable->supporters(), $viewer, $excludeViewer);
    }

    /**
     * Who voted on a pair, never which way.
     *
     * @return Collection<int, User>
     */
    public function voters(PetComparison $votable, ?User $viewer, bool $excludeViewer = false): Collection
    {
        return $this->fromRelation(
            $votable->voters()->latest(config('vote.votes_table').'.updated_at'),
            $viewer,
            $excludeViewer,
        );
    }

    /**
     * Everyone who helped on a case, for its reunion story.
     *
     * @return Collection<int, User>
     */
    public function helpers(LostPet|FoundPet|SeenPet $post, ?User $viewer): Collection
    {
        return $this->fromRelation($this->caseHelpers->query($post)->orderByDesc('last_seen'), $viewer);
    }

    /**
     * Who to credit for a sighting ("visto por @x"): only when the sighting
     * post is public and so is its author's profile.
     */
    public function reporter(SeenPet $seenPet): ?User
    {
        if ($seenPet->user_id === null || (int) $seenPet->privacy_level !== 1) {
            return null;
        }

        /** @var User|null $user deleted accounts leave the id behind */
        $user = $seenPet->user;

        return $user !== null && filled($user->username) && $user->hasPublicProfile() ? $user : null;
    }

    /**
     * @return Collection<int, User>
     */
    public function attendees(Meetup $meetup, ?User $viewer): Collection
    {
        if ($meetup->relationLoaded('attendees')) {
            return $this->pick($meetup->attendees, $viewer);
        }

        return $this->fromRelation($meetup->attendees()->latest('meetup_attendees.created_at'), $viewer);
    }

    /**
     * The limited eager load a listing of charlas needs to call
     * {@see self::attendees()} without one query per card.
     *
     * @return array<string, \Closure>
     */
    public static function attendeesEagerLoad(): array
    {
        return [
            'attendees' => fn (BelongsToMany $query) => $query
                ->with('profile.media')
                ->latest('meetup_attendees.created_at')
                ->limit(self::FACES * self::OVERSAMPLE),
        ];
    }

    /**
     * @param  iterable<int, User>  $users
     * @return Collection<int, User>
     */
    public function pick(iterable $users, ?User $viewer, bool $excludeViewer = false): Collection
    {
        $users = collect($users)->unique('id');
        $isViewer = fn (User $user): bool => $viewer !== null && $user->id === $viewer->id;

        $viewerFace = $excludeViewer ? collect() : $users->filter($isViewer);

        $others = $users
            ->reject($isViewer)
            ->filter(fn (User $user): bool => $user->hasPublicProfile())
            ->sortBy(fn (User $user): int => $user->hasOwnPicture() ? 0 : 1);

        return $viewerFace->concat($others)->take(self::FACES)->values();
    }

    /**
     * @param  BelongsToMany<User, covariant Model>|Builder<User>  $relation
     * @return Collection<int, User>
     */
    private function fromRelation(BelongsToMany|Builder $relation, ?User $viewer, bool $excludeViewer = false): Collection
    {
        $viewerTookPart = ! $excludeViewer && $viewer !== null
            && (clone $relation)->where('users.id', $viewer->id)->exists();

        /** @var \Illuminate\Database\Eloquent\Collection<int, User> $users */
        $users = $relation
            ->when($viewer !== null, fn ($query) => $query->where('users.id', '!=', $viewer->id))
            ->with('profile.media')
            ->limit(self::FACES * self::OVERSAMPLE)
            ->get();

        if ($viewerTookPart) {
            $users->prepend($viewer);
        }

        return $this->pick($users, $viewer, $excludeViewer);
    }
}
