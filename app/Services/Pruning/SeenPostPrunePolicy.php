<?php

namespace App\Services\Pruning;

use App\Enums\MatchAlertReason;
use App\Enums\PetPostKind;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPhotoSimilarity;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\ReviewListEntry;
use App\Models\SeenPet;
use App\Models\Vote;
use App\Settings\MatchingSettings;
use App\Settings\PruningSettings;
use App\Utils\Enums\PostStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * Seen posts stop helping once the animal has surely moved on. One goes when
 * it has been quiet for PruningSettings::seenAfterDays and no pair of it is
 * still open: a strong pair with a lost post still searching, or any pair a
 * person acted on (photo escalation, rescue, a sighter's "¡es este!", a live
 * review list). Reunions are kept forever.
 */
class SeenPostPrunePolicy implements PrunePolicy
{
    public function __construct(private PruningSettings $settings, private MatchingSettings $matching) {}

    public function kind(): PetPostKind
    {
        return PetPostKind::Seen;
    }

    public function afterDays(): int
    {
        return $this->settings->seenAfterDays;
    }

    /**
     * @return Builder<SeenPet>
     */
    public function candidates(CarbonInterface $cutoff): Builder
    {
        return SeenPet::query()
            ->whereNull('reunited_pet_id')
            ->where('status', '!=', PostStatus::REUNITED->value)
            ->where('created_at', '<', $cutoff)
            ->where(fn (Builder $query) => $query->whereNull('bumped_at')->orWhere('bumped_at', '<', $cutoff))
            ->orderBy('id');
    }

    public function verdict(LostPet|FoundPet|SeenPet $post, CarbonInterface $cutoff): PruneVerdict
    {
        $post = $this->seen($post);

        if ($this->petHasAnotherPost($post)) {
            return PruneVerdict::SharedPet;
        }

        if ($this->hasRecentVotes($post, $cutoff)) {
            return PruneVerdict::RecentActivity;
        }

        if ($this->hasOpenPair($post)) {
            return PruneVerdict::OpenPair;
        }

        return PruneVerdict::Prunable;
    }

    public function tombstoneAttributes(LostPet|FoundPet|SeenPet $post): array
    {
        $source = $this->sourceSightings($this->seen($post))->first();

        return [
            'quick_sightseeing_id' => $source?->id,
            'app_author_key' => $source?->app_author_key,
            'app_case_id' => $source?->app_case_id,
        ];
    }

    public function purgeOwnRelations(LostPet|FoundPet|SeenPet $post): array
    {
        $post = $this->seen($post);

        // One by one: each pair detaches its voters on delete; verdicts cascade.
        PetSightseeing::query()->where('seen_pet_id', $post->id)->get()->each->delete();

        PetPhotoSimilarity::query()
            ->where('counterpart_type', $post->getMorphClass())
            ->where('counterpart_id', $post->id)
            ->delete();

        $directories = [];

        foreach ($this->sourceSightings($post) as $sighting) {
            $submission = FormSubmission::withTrashed()->find($sighting->form_submission_id);

            if ($submission?->event_id) {
                $directories[] = 'uploads/'.$submission->event_id;
            }

            // Its media goes with it (InteractsWithMedia).
            $sighting->delete();
            $submission?->forceDelete();
        }

        return $directories;
    }

    /**
     * @return Collection<int, QuickSightseeing>
     */
    private function sourceSightings(SeenPet $post): Collection
    {
        return QuickSightseeing::query()
            ->where('linked_post_type', $post->getMorphClass())
            ->where('linked_post_id', $post->id)
            ->orderBy('id')
            ->get();
    }

    private function petHasAnotherPost(SeenPet $post): bool
    {
        if ($post->petable_type !== Pet::class) {
            return false;
        }

        return LostPet::query()->where('petable_type', Pet::class)->where('petable_id', $post->petable_id)->exists()
            || FoundPet::query()->where('petable_type', Pet::class)->where('petable_id', $post->petable_id)->exists()
            || SeenPet::query()->where('petable_type', Pet::class)->where('petable_id', $post->petable_id)->whereKeyNot($post->id)->exists();
    }

    private function hasRecentVotes(SeenPet $post, CarbonInterface $cutoff): bool
    {
        return Vote::query()
            ->where('votable_type', (new PetSightseeing)->getMorphClass())
            ->whereIn('votable_id', PetSightseeing::query()->select('id')->where('seen_pet_id', $post->id))
            ->where('created_at', '>=', $cutoff)
            ->exists();
    }

    private function hasOpenPair(SeenPet $post): bool
    {
        $strongEnough = $this->matching->matchThreshold * 0.8;

        $acted = PetSightseeing::query()
            ->where('seen_pet_id', $post->id)
            ->where(fn (Builder $query) => $query
                ->where('alert_reason', MatchAlertReason::Photo->value)
                ->orWhereNotNull('rescued_at')
                ->orWhereHas('sighterVerdicts')
                ->orWhere(fn (Builder $strong) => $strong
                    ->where('match', '>=', $strongEnough)
                    ->whereHas('lostPet', fn (Builder $lost) => $lost->where('status', PostStatus::ACTIVE->value))))
            ->exists();

        if ($acted) {
            return true;
        }

        return ReviewListEntry::query()
            ->where('pairable_type', (new PetSightseeing)->getMorphClass())
            ->whereIn('pairable_id', PetSightseeing::query()->select('id')->where('seen_pet_id', $post->id))
            ->whereHas('reviewList', fn (Builder $list) => $list->where(fn (Builder $open) => $open
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now())))
            ->exists();
    }

    private function seen(LostPet|FoundPet|SeenPet $post): SeenPet
    {
        if (! $post instanceof SeenPet) {
            throw new InvalidArgumentException('SeenPostPrunePolicy only prunes seen posts.');
        }

        return $post;
    }
}
