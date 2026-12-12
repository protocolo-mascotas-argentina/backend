<?php

namespace App\Actions;

use App\Models\ExternalPost;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Wipes an imported external post and everything the import pipeline created
 * for it: the form submission it synthesized, the post, the pet (with its media
 * library files), the contact and location if nothing else points at them, the
 * staged photos under `uploads/{event_id}`, and finally the external post row.
 *
 * The external post is force-deleted so its unique `external_id` is freed and
 * the same Instagram post can be imported again later.
 */
class PurgeExternalPost
{
    public function __construct(private PurgeFormSubmission $purgeFormSubmission) {}

    /**
     * @return array{external_post: int, external_id: string, event_id: ?string, form_submission: ?int, post: ?string, pet: ?int, contact: ?int, location: ?int, files: bool}
     */
    public function execute(ExternalPost $post): array
    {
        $eventId = $post->event_id;
        $submission = $this->resolveFormSubmission($eventId);

        $purged = $submission !== null
            ? $this->purgeFormSubmission->execute($submission)
            : $this->purgeFormSubmission->purgePost($this->resolvePostable($post));

        $summary = [
            'external_post' => $post->id,
            'external_id' => $post->external_id,
            'event_id' => $eventId,
            'form_submission' => $purged['form_submission'] ?? null,
            'post' => $purged['post'],
            'pet' => $purged['pet'],
            'contact' => $purged['contact'],
            'location' => $purged['location'],
            'files' => $this->deleteStagedPhotos($eventId),
        ];

        $post->forceDelete();
        Log::info("PURGE: external post #{$summary['external_post']} ({$summary['external_id']}) was deleted for good");

        return $summary;
    }

    private function resolveFormSubmission(?string $eventId): ?FormSubmission
    {
        if (empty($eventId)) {
            return null;
        }

        return FormSubmission::withTrashed()->where('event_id', $eventId)->first();
    }

    /**
     * Read from the raw morph columns: the post row may already be gone, and
     * the purge still has to finish instead of tripping over it.
     */
    private function resolvePostable(ExternalPost $post): LostPet|FoundPet|SeenPet|null
    {
        $id = $post->postable_id;

        if ($id === null) {
            return null;
        }

        return match ($post->postable_type) {
            LostPet::class => LostPet::find($id),
            FoundPet::class => FoundPet::find($id),
            SeenPet::class => SeenPet::find($id),
            default => null,
        };
    }

    /**
     * Photos downloaded from Instagram live in the same legacy staging folder
     * user uploads use. An empty event id would resolve to `uploads` itself,
     * which would wipe every post's photos, so it is refused outright.
     */
    private function deleteStagedPhotos(?string $eventId): bool
    {
        if (empty($eventId)) {
            return false;
        }

        $disk = Storage::disk('public');
        $directory = 'uploads/'.$eventId;

        if (! $disk->directoryExists($directory)) {
            return false;
        }

        Log::info("PURGE: deleting staged photos at {$directory}");

        return $disk->deleteDirectory($directory);
    }
}
