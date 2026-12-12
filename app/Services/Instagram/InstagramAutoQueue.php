<?php

namespace App\Services\Instagram;

use App\Enums\InstagramScheduleOrigin;
use App\Models\FoundPet;
use App\Models\InstagramPost;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostVelita;
use App\Settings\InstagramScheduleSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Fills the Instagram posting queue without staff, in two ways:
 *
 * - Found cases go first: once {@see InstagramScheduleSettings::$foundDelayMinutes}
 *   passed since publishing and the case is ready, it is pinned at that
 *   moment (or now, if later) and the tick sends it before anything else.
 *   A found case that is not ready yet is simply looked at again on the
 *   next run, until {@see WINDOW_HOURS} after publishing.
 * - Lost cases go last: once their family lit a velita or someone gave
 *   apoyo solidario (within {@see WINDOW_HOURS}) and the case is ready, it
 *   takes the next free posting time like any staff-queued case.
 *
 * "Ready" is {@see InstagramReadiness}, checked again when the case goes out.
 * A case is only ever auto-queued once: any earlier row (published,
 * dismissed, skipped, failed, removed by staff) leaves it to staff.
 */
class InstagramAutoQueue
{
    /**
     * How long after publishing (found) or after the velita/apoyo (lost)
     * a case may still be queued by itself.
     */
    public const WINDOW_HOURS = 48;

    /**
     * Cases looked at per kind and run, so a run stays short.
     */
    private const BATCH = 20;

    public function __construct(
        private InstagramSchedule $schedule,
        private InstagramScheduleSettings $settings,
        private InstagramReadiness $readiness,
        private InstagramPetPublishing $publishing,
        private InstagramCaption $caption,
    ) {}

    /**
     * Queue every case that became ready since the last run.
     *
     * @return list<InstagramPost>
     */
    public function run(): array
    {
        if (! $this->schedule->isRunning()) {
            return [];
        }

        return array_merge(
            $this->settings->autoQueueFound ? $this->queueFound() : [],
            $this->settings->autoQueueLost ? $this->queueLost() : [],
        );
    }

    /**
     * Found cases old enough, still inside the window and never sent.
     *
     * @return Collection<int, FoundPet>
     */
    public function foundCandidates(): Collection
    {
        $delay = max(0, $this->settings->foundDelayMinutes);

        return $this->neverSent(FoundPet::query())
            ->whereBetween('created_at', [now()->subHours(self::WINDOW_HOURS), now()->subMinutes($delay)])
            ->oldest()
            ->limit(self::BATCH)
            ->get();
    }

    /**
     * Lost cases with a velita or an apoyo inside the window, never sent.
     *
     * @return Collection<int, LostPet>
     */
    public function lostCandidates(): Collection
    {
        $since = now()->subHours(self::WINDOW_HOURS);
        $morph = (new LostPet)->getMorphClass();

        return $this->neverSent(LostPet::query())
            ->where(fn (Builder $query) => $query
                ->whereExists(fn (QueryBuilder $velitas) => $velitas
                    ->from((new PostVelita)->getTable())
                    ->whereColumn('post_velitas.post_id', 'lost_pets.id')
                    ->where('post_velitas.post_type', $morph)
                    ->where('post_velitas.lit_at', '>=', $since))
                ->orWhereHas('supports', fn (Builder $supports) => $supports->where('created_at', '>=', $since)))
            ->oldest()
            ->limit(self::BATCH)
            ->get();
    }

    /**
     * @return list<InstagramPost>
     */
    private function queueFound(): array
    {
        $queued = [];
        $delay = max(0, $this->settings->foundDelayMinutes);

        foreach ($this->foundCandidates() as $post) {
            if (! $this->readiness->evaluate($post)->ready) {
                continue;
            }

            $at = Carbon::parse($post->created_at)->addMinutes($delay)->max(now());

            if ($this->schedule->foundCountOn($at) >= max(1, $this->settings->foundDailyCap)) {
                continue;
            }

            $record = $this->attempt(fn (): InstagramPost => $this->publishing->schedule(
                $post, $this->caption->build($post), null, $at, pinned: true, origin: InstagramScheduleOrigin::AutoFound,
            ), $post);

            if ($record !== null) {
                $queued[] = $record;
            }
        }

        return $queued;
    }

    /**
     * @return list<InstagramPost>
     */
    private function queueLost(): array
    {
        $queued = [];

        foreach ($this->lostCandidates() as $post) {
            if (! $this->readiness->evaluate($post)->ready) {
                continue;
            }

            $record = $this->attempt(fn (): InstagramPost => $this->publishing->schedule(
                $post, $this->caption->build($post), null, $this->schedule->nextFreeSlot(), origin: InstagramScheduleOrigin::AutoLost,
            ), $post);

            if ($record !== null) {
                $queued[] = $record;
            }
        }

        return $queued;
    }

    /**
     * @template TPost of LostPet|FoundPet
     *
     * @param  Builder<TPost>  $query
     * @return Builder<TPost>
     */
    private function neverSent(Builder $query): Builder
    {
        return $query
            ->where('status', PostStatus::ACTIVE->value)
            ->whereNull('instagram_opted_out_at')
            ->whereHasMorph('petable', [Pet::class], fn (Builder $pet) => $pet->whereDoesntHave('instagramPosts'))
            ->with(['petable', 'location', 'contact', 'user']);
    }

    /**
     * @param  callable(): InstagramPost  $schedule
     */
    private function attempt(callable $schedule, LostPet|FoundPet $post): ?InstagramPost
    {
        try {
            return $schedule();
        } catch (RuntimeException $exception) {
            Log::warning('Could not auto-queue a case for Instagram.', ['pet_id' => $post->petable_id, 'error' => $exception->getMessage()]);

            return null;
        }
    }
}
