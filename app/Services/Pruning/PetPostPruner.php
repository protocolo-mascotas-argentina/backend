<?php

namespace App\Services\Pruning;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\Link;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\PageHit;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\PetPhotoEmbedding;
use App\Models\PetPhotoSimilarityRun;
use App\Models\PetPostTombstone;
use App\Models\PetSearchDocument;
use App\Models\PetSupport;
use App\Models\PostCheckin;
use App\Models\SeenPet;
use App\Models\WebSearchHit;
use App\Models\WebSearchImage;
use App\Models\WebSearchRun;
use App\Models\WebSearchSchedule;
use App\Services\Exchange\ExchangeChangeRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Throwable;

/**
 * Compacts an old post into a PetPostTombstone and deletes it with everything
 * linked to it: pet, photos, pairs, source records, conversations, logs, search
 * data, and the contact and location when no other post uses them. Ledgers
 * (reputation, AI credits, ownership offers) are never touched: their rows keep
 * the old ids, which the tombstone still resolves. Kind rules live in a PrunePolicy.
 */
class PetPostPruner
{
    public function __construct(
        private TombstonePhoto $photo,
        private ExchangeChangeRecorder $exchange,
    ) {}

    public function prune(PrunePolicy $policy, LostPet|FoundPet|SeenPet $post): PetPostTombstone
    {
        $post->loadMissing(['petable', 'location']);
        $pet = $post->petable instanceof Pet ? $post->petable : null;
        $photoPath = $this->photo->keep($post, $pet);
        $directories = [];

        try {
            $tombstone = DB::transaction(function () use ($policy, $post, $pet, $photoPath, &$directories): PetPostTombstone {
                $tombstone = PetPostTombstone::query()->create([
                    'kind' => $policy->kind(),
                    'post_id' => $post->getKey(),
                    'pet_id' => $pet?->id,
                    'species' => $pet->species ?? $post->species,
                    'gender' => $pet->gender ?? $post->gender,
                    'province' => $this->blankToNull($post->location->state),
                    'city' => $this->blankToNull($post->location->city),
                    'status' => $post->status,
                    'source' => $post->source?->value,
                    'occurred_at' => $post->occurredAt(),
                    'reported_at' => $post->reported_at,
                    'post_created_at' => $post->created_at,
                    'photo_path' => $photoPath,
                    'pruned_at' => now(),
                    ...$policy->tombstoneAttributes($post),
                ]);

                $this->exchange->record($post, deleted: true);

                $directories = [
                    ...$policy->purgeOwnRelations($post),
                    ...$this->purgePostRelations($post),
                ];

                if ($pet !== null) {
                    $this->purgePetRelations($pet);
                }

                $contactId = $post->contact_id;
                $locationId = $post->location_id;

                $post->forceDelete();
                $pet?->forceDelete();

                $this->purgeOrphanContact($contactId);
                $this->purgeOrphanLocation($locationId);

                return $tombstone;
            });
        } catch (Throwable $e) {
            $this->photo->forget($photoPath);

            throw $e;
        }

        $disk = Storage::disk('public');

        foreach ([...$directories, 'uploads/'.$post->token] as $directory) {
            if ($directory !== 'uploads/' && $disk->directoryExists($directory)) {
                $disk->deleteDirectory($directory);
            }
        }

        Log::info("PRUNE: {$policy->kind()->value} post #{$post->getKey()} archived as tombstone #{$tombstone->id}");

        return $tombstone;
    }

    /**
     * @return list<string> upload directories to delete after commit
     */
    private function purgePostRelations(LostPet|FoundPet|SeenPet $post): array
    {
        $type = $post->getMorphClass();
        $id = $post->getKey();
        $directories = [];

        FormSubmission::withTrashed()
            ->where('reportable_type', $type)
            ->where('reportable_id', $id)
            ->get()
            ->each(function (FormSubmission $submission) use (&$directories): void {
                if ($submission->event_id) {
                    $directories[] = 'uploads/'.$submission->event_id;
                }

                $submission->forceDelete();
            });

        $post->messages()->get()->each->delete();
        Conversation::query()->where('subject_type', $type)->where('subject_id', $id)->get()->each->delete();
        Link::withTrashed()->where('linkable_type', $type)->where('linkable_id', $id)->forceDelete();
        PetSupport::query()->where('supportable_type', $type)->where('supportable_id', $id)->delete();
        PostCheckin::query()->where('post_type', $type)->where('post_id', $id)->delete();
        PetPhotoSimilarityRun::query()->where('post_type', $type)->where('post_id', $id)->delete();
        WebSearchRun::query()->where('post_type', $type)->where('post_id', $id)->delete();
        WebSearchSchedule::query()->where('post_type', $type)->where('post_id', $id)->delete();
        Activity::query()->where('subject_type', $type)->where('subject_id', $id)->delete();

        return $directories;
    }

    private function purgePetRelations(Pet $pet): void
    {
        $pet->comments()->get()->each->delete();
        $pet->credential?->delete();
        $pet->externalPost?->delete();

        PetSearchDocument::query()->where('pet_id', $pet->id)->delete();
        PetPhotoEmbedding::query()->where('pet_id', $pet->id)->delete();
        WebSearchHit::query()->where('pet_id', $pet->id)->delete();
        WebSearchImage::query()->where('pet_id', $pet->id)->delete();
        PageHit::query()->where('identifier', "pet_profile_{$pet->id}")->delete();
        Activity::query()->where('subject_type', $pet->getMorphClass())->where('subject_id', $pet->id)->delete();
    }

    private function purgeOrphanContact(?int $contactId): void
    {
        if ($contactId === null || $this->isUsedByAnotherPost('contact_id', $contactId)) {
            return;
        }

        Contact::withTrashed()->whereKey($contactId)->first()?->forceDelete();
    }

    private function purgeOrphanLocation(?int $locationId): void
    {
        if ($locationId === null || $this->isUsedByAnotherPost('location_id', $locationId)) {
            return;
        }

        Location::query()->whereKey($locationId)->first()?->forceDelete();
    }

    private function isUsedByAnotherPost(string $column, int $id): bool
    {
        return LostPet::query()->where($column, $id)->exists()
            || FoundPet::query()->where($column, $id)->exists()
            || SeenPet::query()->where($column, $id)->exists()
            || PetCredential::query()->where($column, $id)->exists();
    }

    private function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
