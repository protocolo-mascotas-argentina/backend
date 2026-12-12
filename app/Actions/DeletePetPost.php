<?php

namespace App\Actions;

use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DeletePetPost
{
    /**
     * Permanently delete a pet post and every piece of related content.
     *
     * Removes the Pet, its post model (Lost/Found/Seen), comparisons,
     * sightseeings, messages, comments, boosts, credential, external post,
     * media, linked form submissions and reunification records. The Contact
     * and Location are removed too, unless they are still referenced by
     * another post.
     */
    public function execute(Pet $pet): void
    {
        DB::transaction(function () use ($pet): void {
            $post = $pet->getPostModel();

            $contactId = $post?->contact_id;
            $locationId = $post?->location_id;

            if ($post !== null) {
                $this->deletePostRelations($post);
            }

            $this->deletePetRelations($pet);

            $post?->forceDelete();

            $this->deleteOrphanContact($contactId);
            $this->deleteOrphanLocation($locationId);

            $pet->forceDelete();
        });
    }

    private function deletePostRelations(Model $post): void
    {
        $this->detachReunification($post);

        FormSubmission::query()
            ->where('reportable_type', $post::class)
            ->where('reportable_id', $post->id)
            ->get()
            ->each
            ->delete();

        $post->messages()->get()->each->delete();

        if ($post instanceof LostPet || $post instanceof FoundPet) {
            $post->coManagers()->withTrashed()->forceDelete();
            $post->familyInvitations()->delete();
            $post->gatherings()->detach();
        }

        if ($post instanceof LostPet) {
            PetComparison::query()->where('lost_pet_id', $post->id)->get()->each->delete();
            PetSightseeing::query()->where('lost_pet_id', $post->id)->get()->each->delete();
            $post->quickSightseeings()->update([
                'linked_post_type' => null,
                'linked_post_id' => null,
            ]);
        }

        if ($post instanceof FoundPet) {
            PetComparison::query()->where('found_pet_id', $post->id)->get()->each->delete();
        }

        if ($post instanceof SeenPet) {
            PetSightseeing::query()->where('seen_pet_id', $post->id)->get()->each->delete();
        }
    }

    private function detachReunification(Model $post): void
    {
        $reunited = $post->reunitedPet;

        if ($reunited === null) {
            return;
        }

        if ($reunited->lost_id !== null) {
            LostPet::query()->where('id', $reunited->lost_id)
                ->update(['reunited_pet_id' => null, 'reunited_at' => null]);
        }

        if ($reunited->found_id !== null) {
            FoundPet::query()->where('id', $reunited->found_id)
                ->update(['reunited_pet_id' => null, 'reunited_at' => null]);
        }

        $reunited->delete();
    }

    private function deletePetRelations(Pet $pet): void
    {
        $pet->comments()->get()->each->delete();
        $pet->credential?->delete();
        $pet->externalPost?->delete();
        $pet->clearMediaCollection();
    }

    private function deleteOrphanContact(?int $contactId): void
    {
        if ($contactId === null || $this->isContactReferenced($contactId)) {
            return;
        }

        Contact::query()->whereKey($contactId)->first()?->delete();
    }

    private function deleteOrphanLocation(?int $locationId): void
    {
        if ($locationId === null || $this->isLocationReferenced($locationId)) {
            return;
        }

        Location::query()->whereKey($locationId)->first()?->delete();
    }

    private function isContactReferenced(int $contactId): bool
    {
        return LostPet::query()->where('contact_id', $contactId)->exists()
            || FoundPet::query()->where('contact_id', $contactId)->exists()
            || SeenPet::query()->where('contact_id', $contactId)->exists();
    }

    private function isLocationReferenced(int $locationId): bool
    {
        return LostPet::query()->where('location_id', $locationId)->exists()
            || FoundPet::query()->where('location_id', $locationId)->exists()
            || SeenPet::query()->where('location_id', $locationId)->exists();
    }
}
