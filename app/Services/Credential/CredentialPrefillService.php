<?php

namespace App\Services\Credential;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;

/**
 * A family that already published a case has typed all of this once. The IDM
 * form starts from the Pet (the authoritative record of the animal) and from
 * the contact and location of the post that carried it.
 */
class CredentialPrefillService
{
    /**
     * The post whose contact and location we trust, most recent case first.
     */
    public function sourcePost(Pet $pet): LostPet|FoundPet|SeenPet|null
    {
        return $pet->lostPet ?? $pet->foundPet ?? $pet->seenPet;
    }

    /**
     * Form values keyed exactly as the credential form expects them.
     *
     * @return array<string, mixed>
     */
    public function forPet(Pet $pet): array
    {
        $post = $this->sourcePost($pet);

        return array_filter([
            'pet_id' => $pet->id,
            'pet_name' => $pet->name,
            'pet_gender' => $pet->gender,
            'pet_breed' => $pet->breed,
            'pet_breed_id' => $pet->breed_id,
            'pet_is_pure_bred' => $pet->is_pure_bred ? 'Y' : null,
            'pet_neutered' => $pet->is_neutered,
            'pet_size' => $pet->size,
            'pet_coat_color_1' => $pet->coat_color_1,
            'pet_coat_color_2' => $pet->coat_color_2,
            'pet_coat_color_3' => $pet->coat_color_3,
            'pet_eyes_color' => $pet->eyes_color,
            'pet_coat_length' => $pet->coat_length,
            'pet_tail_length' => $pet->tail_length,
            'pet_remarks' => $pet->description,
            'collar' => $pet->collar,
            'collar_color' => $pet->collar_color,
            'collar_description' => $pet->collar_description,
            'idtag' => $pet->idtag,
            'idtag_description' => $pet->idtag_description,
            'pet_age_estimate' => $this->ageEstimate($pet),
            ...$this->contactValues($post),
            ...$this->locationValues($post),
            ...$this->microchipValues($post),
        ], static fn ($value): bool => $value !== null && $value !== '');
    }

    /**
     * The reverse direction: an IDM holder who has to publish a lost case gets
     * the form filled from the document they already paid for.
     *
     * @return array<string, mixed>
     */
    public function forLostForm(Pet $pet): array
    {
        $values = $this->forPet($pet);

        unset($values['pet_id']);

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function contactValues(LostPet|FoundPet|SeenPet|null $post): array
    {
        $contact = $post?->contact;

        if ($contact === null) {
            return [];
        }

        return [
            'contact_name' => $contact->firstname,
            'contact_phone' => $contact->mobile,
            'contact_phone_confirmation' => $contact->mobile,
            'contact_email' => $contact->email,
            'contact_email_confirmation' => $contact->email,
            'contact_instagram' => $contact->instagram,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function locationValues(LostPet|FoundPet|SeenPet|null $post): array
    {
        $location = $post?->location;

        if ($location === null) {
            return [];
        }

        return [
            'location_state' => $location->state,
            'location_city' => $location->city,
            'location_zone' => $location->zone,
            'location_postal_code' => $location->postal_code,
            'location_street' => $location->street,
            'location_number' => $location->number,
            'location_extra' => $location->extra,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function microchipValues(LostPet|FoundPet|SeenPet|null $post): array
    {
        $microchip = $post?->getAttribute('microchip_id');

        if (empty($microchip)) {
            return [];
        }

        $registeredAt = $post->getAttribute('microchip_registered_at');

        return [
            'microchip_id' => $microchip,
            'microchip_provider' => $post->getAttribute('microchip_provider'),
            'microchip_registered_at' => $registeredAt instanceof \DateTimeInterface
                ? $registeredAt->format('Y-m-d')
                : $registeredAt,
        ];
    }

    /**
     * The form asks for a band, not a birthday; the Pet stores an estimated
     * date of birth, so we translate back into the band it falls into.
     */
    private function ageEstimate(Pet $pet): ?string
    {
        $years = $pet->date_of_birth?->diffInYears(now());

        if ($years === null) {
            return null;
        }

        return match (true) {
            $years < 1 => 'P',
            $years < 3 => 'Y',
            $years < 6 => 'A',
            $years < 9 => 'M',
            default => 'S',
        };
    }
}
