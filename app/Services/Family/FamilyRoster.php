<?php

namespace App\Services\Family;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPostInvitation;
use App\Models\PetPostMember;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * The team's read side of post families: how many there are, which posts had
 * one (newest movement first) and the full story of one post's family.
 * Changes still go through {@see PostFamily}.
 */
class FamilyRoster
{
    private const int RECENT_DAYS = 30;

    /**
     * @return array{families: int, members: int, pendingLinks: int, pendingAccounts: int, joinedRecently: int, invitedRecently: int, acceptedRecently: int, handovers: int}
     */
    public function stats(): array
    {
        $since = now()->subDays(self::RECENT_DAYS);
        $invitedRecently = PetPostInvitation::query()->where('created_at', '>=', $since);

        return [
            'families' => $this->familiesCount(),
            'members' => PetPostMember::query()->count(),
            'pendingLinks' => PetPostInvitation::query()->pending()->whereNull('invited_email_hash')->count(),
            'pendingAccounts' => PetPostInvitation::query()->pending()->whereNotNull('invited_email_hash')->count(),
            'joinedRecently' => PetPostMember::query()->withTrashed()->whereNull('was_holder_at')->where('joined_at', '>=', $since)->count(),
            'invitedRecently' => (clone $invitedRecently)->count(),
            'acceptedRecently' => (clone $invitedRecently)->whereNotNull('accepted_at')->count(),
            'handovers' => PetPostMember::query()->withTrashed()->whereNotNull('was_holder_at')->count(),
        ];
    }

    /**
     * Posts with at least one co-manager right now.
     */
    public function familiesCount(): int
    {
        return PetPostMember::query()->distinct()->count(DB::raw("concat(post_type, ':', post_id)"));
    }

    /**
     * Posts that ever had a member or an invitation, newest movement first.
     *
     * @return LengthAwarePaginator<int, array{post: LostPet|FoundPet|null, type: string, id: int, lastAt: Carbon, members: int, pending: int}>
     */
    public function families(?string $search = null, int $perPage = 25): LengthAwarePaginator
    {
        $movements = PetPostMember::query()->withTrashed()->toBase()
            ->select('post_type', 'post_id', DB::raw('greatest(coalesce(updated_at, created_at), coalesce(deleted_at, created_at)) as at'))
            ->unionAll(PetPostInvitation::query()->toBase()->select('post_type', 'post_id', DB::raw('coalesce(updated_at, created_at) as at')));

        $page = DB::query()->fromSub($movements, 'movements')
            ->select('post_type', 'post_id', DB::raw('max(at) as last_at'))
            ->when($search !== null && trim($search) !== '', fn (QueryBuilder $query) => $this->narrow($query, trim((string) $search)))
            ->groupBy('post_type', 'post_id')
            ->orderByDesc('last_at')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($page->items());
        $posts = $this->loadPosts($rows);

        $page->setCollection($rows->map(function (object $row) use ($posts): array {
            /** @var LostPet|FoundPet|null $post */
            $post = $posts->get($row->post_type.':'.$row->post_id);

            return [
                'post' => $post,
                'type' => $this->typeSlug($row->post_type),
                'id' => (int) $row->post_id,
                'lastAt' => Carbon::parse($row->last_at),
                'members' => $post?->coManagers->count() ?? 0,
                'pending' => $post?->familyInvitations->filter(fn (PetPostInvitation $invitation): bool => $invitation->isPending())->count() ?? 0,
            ];
        }));

        return $page;
    }

    /**
     * Everything the team needs about one post's family.
     *
     * @return array{members: Collection<int, PetPostMember>, invitations: Collection<int, PetPostInvitation>, activity: Collection<int, Activity>}
     */
    public function story(LostPet|FoundPet $post): array
    {
        return [
            'members' => $post->coManagers()->withTrashed()->with('user', 'addedBy')->orderBy('joined_at')->get(),
            'invitations' => $post->familyInvitations()->with('creator', 'acceptedBy', 'invitedUser')->latest()->get(),
            'activity' => Activity::query()
                ->with('causer')
                ->where('subject_type', Pet::class)
                ->where('subject_id', $post->petable_id)
                ->where('properties->post_type', $post->getMorphClass())
                ->where('properties->post_id', $post->getKey())
                ->latest()
                ->limit(50)
                ->get(),
        ];
    }

    /**
     * Pendiente, aceptada, rechazada, anulada or vencida, for the history table.
     */
    public function invitationState(PetPostInvitation $invitation): string
    {
        return match (true) {
            $invitation->accepted_at !== null => 'Aceptada',
            $invitation->declined_at !== null => 'Rechazada',
            $invitation->revoked_at !== null => 'Anulada',
            $invitation->expires_at->isPast() => 'Vencida',
            default => 'Pendiente',
        };
    }

    public function findPost(string $type, int $id): LostPet|FoundPet|null
    {
        return match ($type) {
            'perdido' => LostPet::query()->with('petable', 'user')->find($id),
            'encontrado' => FoundPet::query()->with('petable', 'user')->find($id),
            default => null,
        };
    }

    public function typeSlug(string $morphClass): string
    {
        return $morphClass === (new FoundPet)->getMorphClass() ? 'encontrado' : 'perdido';
    }

    /**
     * MMN number (with or without the prefix) or the email of the holder or a member.
     */
    private function narrow(QueryBuilder $query, string $search): void
    {
        $keys = collect();
        $petId = Str::of($search)->upper()->replace(['MMN', ' '], '')->toString();

        if (ctype_digit($petId)) {
            foreach ([LostPet::class, FoundPet::class] as $postClass) {
                $keys = $keys->concat($postClass::query()->where('petable_id', (int) $petId)->get()->map(fn (LostPet|FoundPet $post): array => [$post->getMorphClass(), $post->getKey()]));
            }
        } else {
            $user = User::query()->where('email', Str::lower($search))->first();

            if ($user instanceof User) {
                foreach ([LostPet::class, FoundPet::class] as $postClass) {
                    $keys = $keys->concat($postClass::query()
                        ->where(fn (Builder $posts) => $posts
                            ->where('user_id', $user->id)
                            ->orWhereHas('coManagers', fn (Builder $members) => $members->withTrashed()->where('user_id', $user->id)))
                        ->get()
                        ->map(fn (LostPet|FoundPet $post): array => [$post->getMorphClass(), $post->getKey()]));
                }
            }
        }

        if ($keys->isEmpty()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function (QueryBuilder $pairs) use ($keys): void {
            foreach ($keys as [$type, $id]) {
                $pairs->orWhere(fn (QueryBuilder $pair) => $pair->where('post_type', $type)->where('post_id', $id));
            }
        });
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return Collection<string, LostPet|FoundPet>
     */
    private function loadPosts(Collection $rows): Collection
    {
        $posts = collect();

        foreach ([LostPet::class, FoundPet::class] as $postClass) {
            $morph = (new $postClass)->getMorphClass();
            $ids = $rows->where('post_type', $morph)->pluck('post_id')->all();

            if ($ids === []) {
                continue;
            }

            $postClass::query()
                ->with('petable', 'user', 'coManagers', 'familyInvitations')
                ->whereKey($ids)
                ->get()
                ->each(fn (LostPet|FoundPet $post) => $posts->put($morph.':'.$post->getKey(), $post));
        }

        return $posts;
    }
}
