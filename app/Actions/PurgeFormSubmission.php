<?php

namespace App\Actions;

use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Wipes a form submission and everything it created: the post, the pet, and the
 * contact and location if no other post still points at them.
 *
 * Everything is force-deleted. A soft delete leaves the row behind holding the
 * unique event_id, which both hides the record from support and blocks the same
 * submission from ever being processed again.
 */
class PurgeFormSubmission
{
    /**
     * @return array{form_submission: int, event_id: string, post: ?string, pet: ?int, contact: ?int, location: ?int, kept_contact: bool, kept_location: bool}
     */
    public function execute(FormSubmission $formSubmission): array
    {
        $post = $this->resolvePost($formSubmission);

        return DB::transaction(function () use ($formSubmission, $post) {
            $summary = [
                'form_submission' => $formSubmission->id,
                'event_id' => $formSubmission->event_id,
            ] + $this->purgePost($post);

            $formSubmission->forceDelete();
            Log::info("PURGE: form submission {$formSubmission->event_id} was deleted for good");

            return $summary;
        });
    }

    /**
     * Wipes a post on its own, without a form submission in front of it. Posts
     * imported from external networks reach this path directly.
     *
     * @return array{post: ?string, pet: ?int, contact: ?int, location: ?int, kept_contact: bool, kept_location: bool}
     */
    public function purgePost(LostPet|FoundPet|SeenPet|null $post): array
    {
        $pet = $post === null ? null : Pet::find($post->petable_id);

        // Contact soft-deletes, so a trashed one still has to be reachable here.
        $contact = $post === null ? null : Contact::withTrashed()->find($post->contact_id);
        $location = $post === null ? null : Location::find($post->location_id);

        $summary = [
            'post' => $post === null ? null : $post::class.'#'.$post->id,
            'pet' => $pet?->id,
            'contact' => null,
            'location' => null,
            'kept_contact' => false,
            'kept_location' => false,
        ];

        DB::transaction(function () use ($post, $pet, $contact, $location, &$summary) {
            if ($post !== null) {
                Log::info("PURGE: deleting post {$summary['post']}");
                $post->forceDelete();
            }

            if ($pet !== null) {
                Log::info("PURGE: deleting PET_ID={$pet->id}");
                $pet->forceDelete();
            }

            if ($contact !== null) {
                if ($this->isSharedWithAnotherPost('contact_id', $contact->id)) {
                    $summary['kept_contact'] = true;
                } else {
                    Log::info("PURGE: deleting CONTACT_ID={$contact->id}");
                    $contact->forceDelete();
                    $summary['contact'] = $contact->id;
                }
            }

            if ($location !== null) {
                if ($this->isSharedWithAnotherPost('location_id', $location->id)) {
                    $summary['kept_location'] = true;
                } else {
                    Log::info("PURGE: deleting LOCATION_ID={$location->id}");
                    $location->forceDelete();
                    $summary['location'] = $location->id;
                }
            }
        });

        return $summary;
    }

    /**
     * Resolved from the raw morph columns rather than the relation: the post row
     * may be missing entirely (posts do not soft-delete), and the purge still
     * has to finish instead of tripping over it.
     */
    private function resolvePost(FormSubmission $formSubmission): LostPet|FoundPet|SeenPet|null
    {
        $id = $formSubmission->reportable_id;

        if ($id === null) {
            return null;
        }

        return match ($formSubmission->reportable_type) {
            LostPet::class => LostPet::find($id),
            FoundPet::class => FoundPet::find($id),
            SeenPet::class => SeenPet::find($id),
            default => null,
        };
    }

    /**
     * Contacts and locations are reused across posts, and the posts reference
     * them with NO ACTION, so deleting a shared one would either orphan or
     * outright break another family's post. Called after the post is gone, so
     * the post being purged does not count as a sharer.
     */
    private function isSharedWithAnotherPost(string $column, int $id): bool
    {
        return LostPet::where($column, $id)->exists()
            || FoundPet::where($column, $id)->exists()
            || SeenPet::where($column, $id)->exists();
    }
}
