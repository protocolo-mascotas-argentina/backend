<?php

namespace App\Services\Process;

use App\Mail\CredentialIssuedEmail;
use App\Models\FormSubmission;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Services\Credential\CredentialIssuer;
use App\Utils\Enums\CredentialExposure;
use App\Utils\Enums\CredentialPlan;
use App\Utils\Enums\CredentialStatus;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use App\Utils\Enums\TailType;
use Carbon\Carbon;

/**
 * Issues an IDM from a submission, for dogs and cats alike. IDMs are free.
 */
class ProcessCredential extends ProcessFormSubmission
{
    public function execute(FormSubmission $formSubmission): void
    {
        $species = $this->speciesFor($formSubmission);

        if ($species === null) {
            logger()->info('Not a pet credential');

            return;
        }

        $request = $this->withDerivedTailFlag($formSubmission->getPayload());

        $eventId = $formSubmission->event_id;
        $date = $this->getDateFromRequest($request);

        $petCredential = $formSubmission->reportable instanceof PetCredential
            ? $formSubmission->reportable
            : null;

        $contact = $petCredential === null
            ? $this->createContactFromRequest($request)
            : $petCredential->contact;

        $location = $petCredential === null
            ? $this->createLocationFromRequest($this->withLocationDefaults($request))
            : $petCredential->location;

        $plan = CredentialPlan::Annual;

        if (is_null($petCredential)) {
            $petCredential = PetCredential::create([
                'token' => $eventId,
                'species' => $species->value,
                'gender' => $request['pet_gender'],
                'pet_name' => $request['pet_name'],
                'joined_at' => $date,
                'registered_at' => Carbon::now(),
                'contact_id' => $contact->id,
                'location_id' => $location->id,
                'acquisition_type' => $request['acquisition_type'],
                'card_type' => $request['card_type'] ?? 'P',
                'story' => $request['story'] ?? null,
                'additional_notes' => $request['additional_notes'] ?? null,
                'health_notes' => $request['health_notes'] ?? null,
                'description' => $request['description'] ?? null,
                'personality_notes' => $request['personality_notes'] ?? null,
                'tattoo_code' => $request['tattoo_code'] ?? null,
                'sterilized_at' => $request['sterilized_at'] ?? null,
                'sterilized_by' => $request['sterilized_by'] ?? null,
                'health_book_number' => $request['health_book_number'] ?? null,
                'rabies_vaccinated_at' => $request['rabies_vaccinated_at'] ?? null,
                'internal_notes' => $request['internal_notes'] ?? null,
                'version' => 1,
                'user_id' => $formSubmission->user_id,
                'privacy_level' => $this->getPrivacyLevelFromRequest($request),
                'exposure' => $this->exposureFromRequest($request),
                'direct_access' => (bool) ($request['direct_access'] ?? false),
                'background_id' => $this->getBackgroundChoiceFromRequest($request),
                'plan' => $plan,
                'expires_at' => Carbon::now()->addYears($plan->years()),
                'status' => CredentialStatus::Active,
            ]);
        }

        $this->addMicrochipFromRequest($petCredential, $request);
        $petCredential->microchip_id = $this->normalizedMicrochip($request);

        if (is_null($petCredential->petable)) {
            $existing = $this->existingPetFor($request);

            $pet = $existing ?? $this->createPetFromRequest(
                $species->value,
                $request,
                $this->estimateDoBFromRequest($request, $date)
            );

            if ($existing !== null) {
                $this->enrichPetWithRequest($existing, $request);
            }

            $petCredential->petable()->associate($pet);
        }

        $petCredential->save();

        if ($petCredential->petable instanceof Pet) {
            $this->attachStagedPhotosToPet(
                $petCredential->petable,
                $eventId,
                (array) ($request['uploaded_photos'] ?? []),
                (array) ($request['uploaded_photo_roles'] ?? []),
                onlyWhenEmpty: false,
            );
        }

        $this->generateThumbnail($eventId);

        $formSubmission->reportable()->associate($petCredential);
        $formSubmission->save();

        resolve(CredentialIssuer::class)->announce(
            $petCredential,
            new CredentialIssuedEmail($petCredential),
            'emitido'
        );

        logger()->info("Issued credential {$petCredential->reference()}");
    }

    private function speciesFor(FormSubmission $formSubmission): ?Species
    {
        return match ($formSubmission->type) {
            FormType::CREDENTIAL_DOG->value => Species::DOG,
            FormType::CREDENTIAL_CAT->value => Species::CAT,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $request
     */
    private function exposureFromRequest(array $request): CredentialExposure
    {
        return CredentialExposure::tryFrom((string) ($request['exposure'] ?? '')) ?? CredentialExposure::Publica;
    }

    /**
     * An empty microchip is no microchip: the column is unique, and blank
     * strings would collide with each other.
     *
     * @param  array<string, mixed>  $request
     */
    private function normalizedMicrochip(array $request): ?string
    {
        $microchip = trim((string) ($request['microchip_id'] ?? ''));

        return $microchip === '' ? null : $microchip;
    }

    /**
     * A prefilled IDM belongs to the pet that was already posted: same animal,
     * same photos, same history. The form only offers pets the family owns.
     *
     * @param  array<string, mixed>  $request
     */
    private function existingPetFor(array $request): ?Pet
    {
        $petId = $request['pet_id'] ?? null;

        if (empty($petId)) {
            return null;
        }

        return Pet::query()
            ->whereDoesntHave('credential')
            ->find($petId);
    }

    /**
     * The optional address fields only reach the payload when the family typed
     * something into them, and the shared location builder reads every key.
     *
     * @param  array<string, mixed>  $request
     * @return array<string, mixed>
     */
    private function withLocationDefaults(array $request): array
    {
        return [
            'location_postal_code' => null,
            'location_street' => null,
            'location_number' => null,
            'location_extra' => null,
            ...$request,
        ];
    }

    /**
     * A pet that was already published knows only what a case form asks. The
     * document asks for much more, and that detail belongs on the animal, not
     * on the piece of paper: it is what a future search will compare against.
     *
     * @param  array<string, mixed>  $request
     */
    private function enrichPetWithRequest(Pet $pet, array $request): void
    {
        $exactDoB = $this->exactDateOfBirthFrom($request);

        $values = array_filter([
            'tail_type' => $request['pet_tail_type'] ?? null,
            'tail_notes' => $request['pet_tail_notes'] ?? null,
            'coat_pattern' => $request['pet_coat_pattern'] ?? null,
            'ear_type' => $request['pet_ear_type'] ?? null,
            'eyes_color_2' => $request['pet_eyes_color_2'] ?? null,
            'weight_kg' => $request['pet_weight_kg'] ?? null,
            'height_cm' => $request['pet_height_cm'] ?? null,
            'tail_length' => $request['pet_tail_length'] ?? null,
            'coat_length' => $request['pet_coat_length'] ?? null,
            'description' => $request['pet_remarks'] ?? null,
        ], fn ($value): bool => $value !== null && $value !== '');

        if ($exactDoB !== null) {
            $values['date_of_birth'] = $exactDoB;
            $values['is_exact_dob'] = true;
        }

        if ($values !== []) {
            $pet->forceFill($values)->save();
        }
    }

    /**
     * The document asks which tail the animal has; the search filters and the
     * comparison table ask whether it has one at all. Deriving the flag here
     * keeps both true without the family answering the same thing twice.
     *
     * @param  array<string, mixed>  $request
     * @return array<string, mixed>
     */
    private function withDerivedTailFlag(array $request): array
    {
        $tailType = TailType::tryFrom((string) ($request['pet_tail_type'] ?? ''));

        if ($tailType !== null) {
            $request['pet_tail_length'] = $tailType->hasTail() ? 1 : 0;
        }

        return $request;
    }
}
