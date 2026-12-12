<?php

namespace App\Services\Velitas;

use App\Enums\PetPostAbility;
use App\Enums\VelitaVerdict;
use App\Events\PostRenewed;
use App\Models\AppCarryReceipt;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostCheckin;
use App\Models\PostNetworkBump;
use App\Models\PostVelita;
use App\Models\User;
use App\Services\Checkin\RecordCheckinAnswer;
use App\Services\Renewal\RenewalEligibility;
use App\Settings\VelitaSettings;
use App\Utils\Enums\PostCheckinAnswer;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every rule about velitas: who lights them, how often, and what lighting one
 * does to the post. A velita is the family saying "we're still searching", so
 * it counts as a renewal when the post is due one, as the answer to a pending
 * check-in, and moves the case up the wall at most once per bump window.
 */
class Velitas
{
    /**
     * Statuses a family can still light a velita on. An expired post is
     * included because a velita renews it when it is freely renewable.
     *
     * @var array<int, string>
     */
    private const LIGHTABLE_STATUSES = [
        PostStatus::ACTIVE->value,
        PostStatus::EXPIRED->value,
    ];

    public function __construct(
        private VelitaSettings $settings,
        private RenewalEligibility $eligibility,
        private RecordCheckinAnswer $checkins,
    ) {}

    public function enabled(): bool
    {
        return $this->settings->enabled;
    }

    public function verdict(?User $user, Model $post): VelitaVerdict
    {
        if (! $this->enabled()) {
            return VelitaVerdict::Disabled;
        }

        if (! $post instanceof LostPet && ! $post instanceof FoundPet) {
            return VelitaVerdict::WrongKind;
        }

        if ($user === null || ! $user->can(PetPostAbility::Manage, $post)) {
            return VelitaVerdict::NotFamily;
        }

        if (! in_array($post->status, self::LIGHTABLE_STATUSES, true)) {
            return VelitaVerdict::Closed;
        }

        if ($this->nextLightAt($user, $post) !== null) {
            return VelitaVerdict::CoolingDown;
        }

        return VelitaVerdict::Allowed;
    }

    /**
     * Lights a velita when the person may, and returns null otherwise. The post
     * row is locked so a double tap can't light two.
     */
    public function light(User $user, LostPet|FoundPet $post): ?PostVelita
    {
        return DB::transaction(function () use ($user, $post): ?PostVelita {
            $post->newQuery()->whereKey($post->getKey())->lockForUpdate()->first();

            if ($this->verdict($user, $post) !== VelitaVerdict::Allowed) {
                return null;
            }

            $velita = PostVelita::create([
                'post_type' => $post->getMorphClass(),
                'post_id' => $post->getKey(),
                'user_id' => $user->id,
                'lit_at' => now(),
                'burns_out_at' => now()->addHours($this->settings->burnHours),
            ]);

            $this->sayStillOpen($user, $post);

            activity()
                ->causedBy($user)
                ->performedOn($post)
                ->withProperties(['type' => 'info', 'pet_id' => $post->petable_id, 'velita_id' => $velita->id])
                ->log('encendió una velita por '.($post->pet_name ?: 'la mascota'));

            return $velita;
        });
    }

    /**
     * Everything a velita does to the post, without the velita: renews it when
     * due (or bumps it at most once per window) and answers pending check-ins.
     * For a family saying "still searching" from somewhere that can't light
     * one right now, such as the phone app inside the cooldown or with velitas
     * switched off. Does nothing on a closed post.
     */
    public function keepAlive(User $user, LostPet|FoundPet $post): bool
    {
        return DB::transaction(function () use ($user, $post): bool {
            $post->newQuery()->whereKey($post->getKey())->lockForUpdate()->first();
            $post->refresh();

            if (! in_array($post->status, self::LIGHTABLE_STATUSES, true)) {
                return false;
            }

            $this->sayStillOpen($user, $post);

            return true;
        });
    }

    /**
     * When this person may add their next velita to the post, or null if they
     * may now.
     */
    public function nextLightAt(User $user, LostPet|FoundPet $post): ?Carbon
    {
        $last = PostVelita::query()
            ->forPost($post)
            ->where('user_id', $user->id)
            ->latest('lit_at')
            ->value('lit_at');

        if ($last === null) {
            return null;
        }

        $next = Carbon::parse($last)->addHours($this->settings->cooldownHours);

        return $next->isFuture() ? $next : null;
    }

    /**
     * Velitas still burning, the oldest (shortest) first.
     *
     * @return Collection<int, PostVelita>
     */
    public function lit(LostPet|FoundPet $post): Collection
    {
        return PostVelita::query()->forPost($post)->lit()->orderBy('lit_at')->get();
    }

    public function totalFor(LostPet|FoundPet $post): int
    {
        return PostVelita::query()->forPost($post)->count();
    }

    /**
     * Velitas burning for each of the given posts, keyed "{morph class}:{id}",
     * in one query per post type. Posts without any are left out.
     *
     * @param  iterable<Model>  $posts
     * @return array<string, int>
     */
    public function litCounts(iterable $posts): array
    {
        if (! $this->enabled()) {
            return [];
        }

        $counts = [];

        foreach (collect($posts)->filter(fn ($post): bool => $post instanceof LostPet || $post instanceof FoundPet)->groupBy(fn (Model $post): string => $post->getMorphClass()) as $type => $group) {
            PostVelita::query()
                ->lit()
                ->where('post_type', $type)
                ->whereIn('post_id', $group->map->getKey()->all())
                ->groupBy('post_id')
                ->selectRaw('post_id, count(*) as lit_count')
                ->pluck('lit_count', 'post_id')
                ->each(function ($count, $postId) use (&$counts, $type): void {
                    $counts[$type.':'.$postId] = (int) $count;
                });
        }

        return $counts;
    }

    public static function key(Model $post): string
    {
        return $post->getMorphClass().':'.$post->getKey();
    }

    /**
     * What a page needs to show the velitas of a post to this viewer.
     */
    public function summary(LostPet|FoundPet $post, ?User $viewer): VelitaSummary
    {
        $canManage = $viewer !== null && $viewer->can(PetPostAbility::Manage, $post);

        return new VelitaSummary(
            post: $post,
            lit: $this->lit($post),
            total: $this->totalFor($post),
            verdict: $this->verdict($viewer, $post),
            canManage: $canManage,
            nextLightAt: $canManage ? $this->nextLightAt($viewer, $post) : null,
            networkLit: $this->networkEnabled() ? $this->networkLit($post) : 0,
            networkTotal: $this->networkEnabled() ? $this->networkTotal($post) : 0,
        );
    }

    // ── network velitas (mm-mobile docs/spread.md) ───────────────

    public function networkEnabled(): bool
    {
        return $this->settings->networkEnabled;
    }

    /**
     * Lights the network velita of a carry receipt whose receiver qualified,
     * and moves the post up when enough new carriers arrived since the last
     * network bump, at most once per network window. A stranger passing the
     * case on can't say the family is still searching, so this never renews
     * the post nor answers check-ins, and only an active post takes it.
     * False when nothing was lit.
     */
    public function lightForNetwork(AppCarryReceipt $carry, LostPet|FoundPet $post): bool
    {
        if (! $this->networkEnabled()) {
            return false;
        }

        return DB::transaction(function () use ($carry, $post): bool {
            $post->newQuery()->whereKey($post->getKey())->lockForUpdate()->first();
            $post->refresh();

            if ($post->status !== PostStatus::ACTIVE->value || $carry->lit_at !== null) {
                return false;
            }

            $carry->forceFill([
                'lit_at' => now(),
                'burns_out_at' => now()->addHours($this->settings->networkBurnHours),
            ])->save();

            $this->bumpForNetwork($post);

            return true;
        });
    }

    /**
     * Network velitas burning for a post.
     */
    public function networkLit(LostPet|FoundPet $post): int
    {
        return AppCarryReceipt::query()->forPost($post)->lit()->count();
    }

    /**
     * Carriers that ever lit a network velita for a post.
     */
    public function networkTotal(LostPet|FoundPet $post): int
    {
        return AppCarryReceipt::query()->forPost($post)->whereNotNull('lit_at')->count();
    }

    /**
     * Network velitas burning for each of the given posts, keyed like
     * {@see litCounts()}, one query per post type. Posts without any are left out.
     *
     * @param  iterable<Model>  $posts
     * @return array<string, int>
     */
    public function networkLitCounts(iterable $posts): array
    {
        if (! $this->networkEnabled()) {
            return [];
        }

        $counts = [];

        foreach (collect($posts)->filter(fn ($post): bool => $post instanceof LostPet || $post instanceof FoundPet)->groupBy(fn (Model $post): string => $post->getMorphClass()) as $type => $group) {
            AppCarryReceipt::query()
                ->lit()
                ->where('post_type', $type)
                ->whereIn('post_id', $group->map->getKey()->all())
                ->groupBy('post_id')
                ->selectRaw('post_id, count(*) as lit_count')
                ->pluck('lit_count', 'post_id')
                ->each(function ($count, $postId) use (&$counts, $type): void {
                    $counts[$type.':'.$postId] = (int) $count;
                });
        }

        return $counts;
    }

    private function bumpForNetwork(LostPet|FoundPet $post): void
    {
        $last = PostNetworkBump::query()->where('post_type', $post->getMorphClass())->where('post_id', $post->getKey())->first();

        if ($last !== null && $last->bumped_at->gt(now()->subHours($this->settings->networkBumpHours))) {
            return;
        }

        $fresh = AppCarryReceipt::query()
            ->forPost($post)
            ->whereNotNull('lit_at')
            ->when($last !== null, fn ($q) => $q->where('lit_at', '>', $last->bumped_at))
            ->count();

        if ($fresh < $this->settings->networkThreshold) {
            return;
        }

        $post->recordBump();

        PostNetworkBump::query()->updateOrCreate(
            ['post_type' => $post->getMorphClass(), 'post_id' => $post->getKey()],
            ['bumped_at' => now()],
        );

        activity()
            ->performedOn($post)
            ->withProperties(['type' => 'info', 'pet_id' => $post->petable_id, 'carriers' => $fresh])
            ->log('la red de teléfonos subió el caso en el muro');
    }

    private function sayStillOpen(User $user, LostPet|FoundPet $post): void
    {
        if (! $this->renewIfDue($user, $post)) {
            $this->bumpIfDue($post);
        }

        $this->answerPendingCheckins($post);
    }

    /**
     * A velita is a renewal whenever the post is due one; quiet, so the staff
     * chat isn't told every day.
     */
    private function renewIfDue(User $user, LostPet|FoundPet $post): bool
    {
        if (! $this->eligibility->verdict($post)->allows()) {
            return false;
        }

        event(new PostRenewed($user, $post->petable, $post, quiet: true));

        return true;
    }

    private function bumpIfDue(LostPet|FoundPet $post): void
    {
        if ($post->bumped_at === null || $post->bumped_at->lte(now()->subHours($this->settings->bumpHours))) {
            $post->bump();
        }

        $post->registerHeartbeat()->save();
    }

    private function answerPendingCheckins(LostPet|FoundPet $post): void
    {
        PostCheckin::query()
            ->where('post_type', $post->getMorphClass())
            ->where('post_id', $post->getKey())
            ->awaitingAnswer()
            ->get()
            ->each(fn (PostCheckin $checkin) => $this->checkins->handle($checkin, PostCheckinAnswer::StillOpen, 'Encendió una velita.'));
    }
}
