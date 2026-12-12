<?php

namespace App\Services\Process;

use App\Enums\PetPostKind;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Utils\Enums\Species;
use Carbon\Carbon;

/**
 * Turns a submitted form into a published case, in the one order the steps have
 * to happen: the contact and the place first, then the post, then the pet it is
 * about, then its links and photos, and only once all of that is on disk the
 * jobs that read it back.
 *
 * The three case kinds ran their own copy of that order, so a fix to one — or a
 * field added to one — quietly missed the others. Here a subclass says only
 * what makes its kind different: which forms it answers to, which species it is
 * about, and which columns it writes beyond the ones every case has.
 *
 * Re-running is safe and expected. Every step checks for what a previous run
 * already created, so a submission whose geocoding or image work failed can be
 * put back through the pipeline without duplicating anything.
 */
abstract class ProcessPetPost extends ProcessFormSubmission
{
    abstract protected function kind(): PetPostKind;

    abstract protected function species(): Species;

    /**
     * Form type codes this processor answers to. A submission of any other type
     * is left untouched.
     *
     * @return array<int, string>
     */
    abstract protected function acceptsFormTypes(): array;

    final public function execute(FormSubmission $formSubmission): void
    {
        $request = $formSubmission->getPayload();

        if (! in_array($formSubmission->type, $this->acceptsFormTypes(), true)) {
            logger()->info("Not a {$this->kind()->value} pet");

            return;
        }

        $date = $this->getDateFromRequest($request);

        if ($this->shouldSkip($request, $date)) {
            return;
        }

        logger()->info('Open to process');

        /** @var LostPet|FoundPet|SeenPet|null $post */
        $post = $formSubmission->reportable;
        $eventId = $formSubmission->event_id;

        $contact = $post?->contact;
        if ($contact === null) {
            logger()->info('Creating Contact');
            $contact = $this->createContactFromRequest($request);
        }

        $location = $post?->location;
        if ($location === null) {
            logger()->info('Creating Location');
            $location = $this->createLocationFromRequest($request);
        }

        if (is_null($post)) {
            $model = $this->kind()->modelClass();

            $post = $model::create([
                'token' => $eventId,
                'species' => $this->species()->value,
                'gender' => $request['pet_gender'],
                'pet_name' => $request['pet_name'],
                $this->kind()->dateColumn() => $date,
                'reported_at' => $formSubmission->created_at,
                'contact_id' => $contact->id,
                'location_id' => $location->id,
                'additional_notes' => null,
                'user_id' => $formSubmission->user_id,
                'privacy_level' => $this->getPrivacyLevelFromRequest($request),
                'exchange_opted_out_at' => $this->getExchangeOptOutFromRequest($request),
                'instagram_mention_consented_at' => $this->getInstagramMentionConsentFromRequest($request),
                ...$this->attributesFor($request),
            ]);
        }

        if (is_null($post->petable)) {
            $pet = $this->createPetFromRequest(
                $this->species()->value,
                $request,
                $this->estimateDoBFromRequest($request, $date)
            );

            $post->petable()->associate($pet);
            $post->save();
        }

        $this->addLinksFromRequest($post, $request);

        if ($this->attachesPhotos() && $post->petable instanceof Pet) {
            $this->attachStagedPhotosToPet(
                $post->petable,
                $eventId,
                (array) ($request['uploaded_photos'] ?? [])
            );
        }

        $this->generateThumbnail($eventId);

        $formSubmission->reportable()->associate($post);
        $formSubmission->save();

        $this->dispatchSeoGeneration($formSubmission);
        $this->dispatchAttributeCompletion($formSubmission);
        $this->dispatchBroadcast($formSubmission);

        $this->afterProcessing($formSubmission, $post);

        logger()->info('Processed');
    }

    /**
     * Columns this kind writes beyond the ones every case has.
     *
     * @param  array<string, mixed>  $request
     * @return array<string, mixed>
     */
    abstract protected function attributesFor(array $request): array;

    /**
     * A reason not to publish this submission at all, such as the same pet
     * already being posted. Nothing is written when this returns true.
     *
     * @param  array<string, mixed>  $request
     */
    protected function shouldSkip(array $request, Carbon $date): bool
    {
        return false;
    }

    /**
     * Whether the photos staged under the event id belong on the pet. Sightings
     * do not claim the photos as portraits of a known animal.
     */
    protected function attachesPhotos(): bool
    {
        return true;
    }

    /**
     * Work that only makes sense once the case is fully on disk: payment
     * preferences, onboarding mail.
     */
    protected function afterProcessing(FormSubmission $formSubmission, LostPet|FoundPet|SeenPet $post): void {}
}
