<?php

namespace App\Services;

use App\Actions\GeoCodeAddressString;
use App\Actions\ReverseGeoCodeCoordinates;
use App\Jobs\CompletePetAttributesJob;
use App\Jobs\ScanSightingsForPostJob;
use App\Models\Contact;
use App\Models\Location;
use App\Models\Pet;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Utils\Enums\AgeRange;
use App\Utils\Enums\Collar;
use App\Utils\Enums\Gender;
use App\Utils\Enums\InboxChoice;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use App\Utils\Geo\GeocodedPlace;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Spatie\Geocoder\Geocoder;

class QuickSightseeingProcessorService
{
    public function __construct(
        private readonly HuellarService $huellarService,
        private readonly ColorTranslatorService $colorTranslator,
        private readonly GeoCodeAddressString $geoCodeAddressString,
        private readonly ReverseGeoCodeCoordinates $reverseGeoCodeCoordinates,
    ) {}

    /**
     * Run the full pipeline: Huellar → SeenPet + Pet + Location + Contact.
     * Each step is isolated so failures are easy to diagnose.
     */
    public function process(QuickSightseeing $quickSightseeing): SeenPet
    {
        Log::info("QuickSightseeingProcessor: starting for QS #{$quickSightseeing->id}");

        $huellarData = $this->ensureHuellarDetails($quickSightseeing);

        $petData = $this->extractPetData($quickSightseeing, $huellarData);
        if (filled($quickSightseeing->huellar_details)) {
            $petData['huellar_details'] = $quickSightseeing->huellar_details;
        }

        $existingSeenPet = $this->resolveLinkedSeenPet($quickSightseeing);
        if ($existingSeenPet) {
            $this->updateSeenPetFromHuellar($existingSeenPet, $petData, $quickSightseeing->huellar_details);

            Log::info("QuickSightseeingProcessor: updated SeenPet #{$existingSeenPet->id} from QS #{$quickSightseeing->id}");

            $this->dispatchAttributeCompletion($existingSeenPet->petable);
            ScanSightingsForPostJob::dispatch($existingSeenPet);

            return $existingSeenPet;
        }

        $location = $this->createLocation($quickSightseeing);

        $contact = $this->createContact($quickSightseeing);

        $pet = $this->createPet($petData);

        $seenPet = $this->createSeenPet($quickSightseeing, $location, $contact, $pet);

        $this->linkToPost($quickSightseeing, $seenPet);

        Log::info("QuickSightseeingProcessor: completed for QS #{$quickSightseeing->id} → SeenPet #{$seenPet->id}");

        $this->dispatchAttributeCompletion($pet);
        ScanSightingsForPostJob::dispatch($seenPet);

        return $seenPet;
    }

    /**
     * Queue AI completion of any physical trait Huellar could not read, so the
     * sighting is comparable against lost pets without manual triage.
     */
    private function dispatchAttributeCompletion(mixed $pet): void
    {
        if (! config('biz.pet_attributes.ai_auto', true)) {
            return;
        }

        if ($pet instanceof Pet) {
            CompletePetAttributesJob::dispatch($pet);
        }
    }

    private function resolveLinkedSeenPet(QuickSightseeing $quickSightseeing): ?SeenPet
    {
        if (! $quickSightseeing->isLinked() || $quickSightseeing->linked_post_type !== SeenPet::class) {
            return null;
        }

        $seenPet = SeenPet::query()->with('petable')->find($quickSightseeing->linked_post_id);

        if (! $seenPet) {
            Log::warning("QuickSightseeingProcessor: linked SeenPet not found for QS #{$quickSightseeing->id}");

            return null;
        }

        return $seenPet;
    }

    /**
     * Update an existing SeenPet and its Pet from Huellar data.
     *
     * @param  array<string, mixed>  $petData
     */
    private function updateSeenPetFromHuellar(SeenPet $seenPet, array $petData, ?array $rawHuellarDetails): void
    {
        $pet = $seenPet->petable;

        if (! $pet instanceof Pet) {
            $pet = $this->createPet($petData);
            $seenPet->petable()->associate($pet);
        } else {
            $this->applyPetUpdate($pet, $petData);
        }

        if (! is_null($rawHuellarDetails)) {
            $pet->huellar_details = $rawHuellarDetails;
        }

        if ($pet->isDirty()) {
            $pet->save();
        }

        $this->applySeenPetUpdate($seenPet, $petData);

        if ($seenPet->isDirty()) {
            $seenPet->save();
        }
    }

    /**
     * @param  array<string, mixed>  $petData
     */
    private function applyPetUpdate(Pet $pet, array $petData): void
    {
        $fields = [
            'species',
            'gender',
            'date_of_birth',
            'size',
            'colors',
            'coat_color_1',
            'coat_color_2',
            'coat_color_3',
            'eyes_color',
            'coat_length',
            'tail_length',
            'description',
            'collar',
            'collar_color',
            'collar_description',
        ];

        foreach ($fields as $field) {
            if (! array_key_exists($field, $petData)) {
                continue;
            }

            $newValue = $petData[$field];

            if ($this->shouldUpdateField($field, $pet->{$field}, $newValue)) {
                $pet->{$field} = $newValue;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $petData
     */
    private function applySeenPetUpdate(SeenPet $seenPet, array $petData): void
    {
        $fields = ['species', 'gender'];

        foreach ($fields as $field) {
            if (! array_key_exists($field, $petData)) {
                continue;
            }

            $newValue = $petData[$field];

            if ($this->shouldUpdateField($field, $seenPet->{$field}, $newValue)) {
                $seenPet->{$field} = $newValue;
            }
        }
    }

    private function shouldUpdateField(string $field, mixed $current, mixed $newValue): bool
    {
        if ($newValue === null || $newValue === '') {
            return false;
        }

        if ($current === null || $current === '') {
            return true;
        }

        return $this->isUnknownValue($field, $current);
    }

    private function isUnknownValue(string $field, mixed $current): bool
    {
        return match ($field) {
            'species' => in_array($current, [Species::ANY->value, 'U'], true),
            'gender' => in_array($current, [Gender::UNDETERMINED->value], true),
            'collar' => in_array($current, [Collar::UNDETERMINED->value], true),
            default => false,
        };
    }

    /**
     * Step 1: Ensure Huellar details are present.
     * If already cached, return them. Otherwise fetch from the Huellar API and persist.
     *
     * @return array<string, mixed>
     */
    public function ensureHuellarDetails(QuickSightseeing $quickSightseeing): array
    {
        if (filled($quickSightseeing->huellar_details)) {
            return $this->unwrapHuellarData($quickSightseeing->huellar_details);
        }

        Log::info("QuickSightseeingProcessor: fetching Huellar details for QS #{$quickSightseeing->id}");

        $result = $this->huellarService->fetchDetailsForQuickSightseeing($quickSightseeing);

        if (! $result['success']) {
            throw new \RuntimeException("Huellar fetch failed for QS #{$quickSightseeing->id}: {$result['error']}");
        }

        $quickSightseeing->huellar_details = $result['data'];
        $quickSightseeing->save();

        return $this->unwrapHuellarData($result['data']);
    }

    /**
     * Step 2: Create a Location from the QuickSightseeing's GPS or manual location.
     * If GPS coordinates are available they are used directly.
     * If only a manual location text is available it is geocoded.
     */
    public function createLocation(QuickSightseeing $quickSightseeing): Location
    {
        $hasGps = filled($quickSightseeing->gps_latitude) && filled($quickSightseeing->gps_longitude);

        $location = Location::make([
            'title' => 'Avistamiento rápido',
            'country' => 'Argentina',
            'state' => '',
            'city' => '',
            'zone' => $quickSightseeing->manual_location ?? '',
            'lat' => $hasGps ? (float) $quickSightseeing->gps_latitude : null,
            'lng' => $hasGps ? (float) $quickSightseeing->gps_longitude : null,
            'accuracy' => $hasGps ? (float) $quickSightseeing->gps_accuracy : null,
        ]);

        if (app()->environment('local') || blank(config('geocoder.key'))) {
            $location->save();

            return $location;
        }

        $geodata = $this->geocode($quickSightseeing, $hasGps);

        if (! $hasGps && $geodata !== null) {
            $location->lat = data_get($geodata, 'lat');
            $location->lng = data_get($geodata, 'lng');
            $location->accuracy = data_get($geodata, 'accuracy');
        }

        $place = GeocodedPlace::fromGeocoderResult($geodata);
        $location->formatted_address = data_get($geodata, 'formatted_address');
        $location->city = $place->city ?? '';
        $location->state = $place->state ?? '';

        $location->save();

        return $location;
    }

    /**
     * The geocoder's answer for the sighting: the GPS point reverse geocoded,
     * or else the free-text place. Null when there is nothing to ask or the
     * geocoder fails; a sighting is kept without a locality rather than lost.
     *
     * @return array<string, mixed>|null
     */
    private function geocode(QuickSightseeing $quickSightseeing, bool $hasGps): ?array
    {
        try {
            if ($hasGps) {
                return $this->reverseGeoCodeCoordinates->execute(
                    (float) $quickSightseeing->gps_latitude,
                    (float) $quickSightseeing->gps_longitude,
                );
            }

            if (filled($quickSightseeing->manual_location)) {
                $geodata = $this->geoCodeAddressString->execute($quickSightseeing->manual_location.', Argentina');

                return data_get($geodata, 'accuracy') === Geocoder::RESULT_NOT_FOUND ? null : $geodata;
            }
        } catch (\Throwable $exception) {
            Log::warning("QuickSightseeingProcessor: geocoding failed for QS #{$quickSightseeing->id}: {$exception->getMessage()}");
        }

        return null;
    }

    /**
     * Step 3: Create a Contact from the QuickSightseeing's associated user.
     * Falls back to an anonymous system contact when no user is present.
     */
    public function createContact(QuickSightseeing $quickSightseeing): Contact
    {
        $user = $quickSightseeing->user;

        return Contact::create([
            'firstname' => $quickSightseeing->holder_name ?: ($user?->name ?? 'Avistador'),
            'email' => $user?->email,
            'mobile' => $quickSightseeing->holder_phone,
            'user_id' => $user?->id,
        ]);
    }

    /**
     * Step 4: Extract and normalize pet attributes from the Huellar response.
     * Returns an array ready to be passed to createPet().
     *
     * @param  array<string, mixed>  $huellarData  Already-unwrapped data object from Huellar.
     * @return array<string, mixed>
     */
    public function extractPetData(QuickSightseeing $quickSightseeing, array $huellarData): array
    {
        $species = $this->resolveSpecies($quickSightseeing, $huellarData);

        $coatColors = data_get($huellarData, 'coat_colors', []);
        $coatHex1 = $this->coatColorHex($coatColors, 0);
        $coatHex2 = $this->coatColorHex($coatColors, 1);
        $coatHex3 = $this->coatColorHex($coatColors, 2);

        $eyesColorLabel = data_get($huellarData, 'eyes_color');
        $eyesHex = $eyesColorLabel
            ? $this->colorTranslator->eyesColorToHex($eyesColorLabel, $species)
            : null;

        $collarValue = data_get($huellarData, 'collar', 'Unknown');
        $collar = $this->resolveCollar($collarValue);

        $collarColorLabel = data_get($huellarData, 'collar_color');
        $collarHex = ($collar === Collar::YES->value && $collarColorLabel)
            ? $this->colorTranslator->collarColorToHex($collarColorLabel)
            : null;

        $ageEstimate = data_get($huellarData, 'age_estimate');
        $dateOfBirth = $this->estimateDateOfBirth($ageEstimate, $quickSightseeing->seen_at);

        // Build pipe-delimited colors string for the Pet.colors legacy field.
        $colorParts = array_filter([$coatHex1, $coatHex2, $coatHex3]);
        $colors = implode('|', $colorParts);

        return [
            'species' => $species,
            'gender' => $this->resolveGender($quickSightseeing, $huellarData),
            'breed' => null,
            'name' => null,
            'name_response' => false,
            'date_of_birth' => $dateOfBirth,
            'is_exact_dob' => false,
            'size' => data_get($huellarData, 'size'),
            'colors' => $colors,
            'coat_color_1' => $coatHex1,
            'coat_color_2' => $coatHex2,
            'coat_color_3' => $coatHex3,
            'eyes_color' => $eyesHex,
            'coat_length' => data_get($huellarData, 'coat_length'),
            'tail_length' => $this->resolveTailLength(data_get($huellarData, 'tail_length')),
            'is_neutered' => null,
            'description' => data_get($huellarData, 'natural_description', ''),
            'collar' => $collar,
            'collar_color' => $collarHex,
            'collar_description' => data_get($huellarData, 'collar_description'),
            'idtag' => null,
            'idtag_description' => null,
            'breed_id' => null,
            'is_pure_bred' => false,
        ];
    }

    /**
     * Step 5: Persist the Pet model.
     *
     * @param  array<string, mixed>  $petData
     */
    public function createPet(array $petData): Pet
    {
        return Pet::create($petData);
    }

    /**
     * Step 6: Create the SeenPet post record, using the QuickSightseeing's
     * FormSubmission event_id as the token (for legacy photo path compatibility).
     */
    public function createSeenPet(
        QuickSightseeing $quickSightseeing,
        Location $location,
        Contact $contact,
        Pet $pet
    ): SeenPet {
        $eventId = $quickSightseeing->formSubmission->event_id;

        $seenPet = SeenPet::create([
            'token' => $eventId,
            'species' => $pet->species,
            'gender' => $pet->gender,
            'pet_name' => null,
            'seen_at' => $quickSightseeing->seen_at ?? $quickSightseeing->created_at,
            'reported_at' => $quickSightseeing->created_at,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'additional_notes' => null,
            'user_id' => $quickSightseeing->user_id,
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 3,
            'inbox_choice' => InboxChoice::YES->value,
        ]);

        $seenPet->petable()->associate($pet);
        $seenPet->save();

        return $seenPet;
    }

    /**
     * Step 7: Update the QuickSightseeing to mark it as linked to the new SeenPet.
     */
    public function linkToPost(QuickSightseeing $quickSightseeing, SeenPet $seenPet): void
    {
        $quickSightseeing->linked_post_id = $seenPet->id;
        $quickSightseeing->linked_post_type = SeenPet::class;
        $quickSightseeing->linked_at = Carbon::now();
        $quickSightseeing->linked_by = auth()->id();
        $quickSightseeing->save();
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Huellar wraps responses in a top-level "data" key.
     * This method unwraps it transparently, also handling legacy flat responses.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function unwrapHuellarData(array $raw): array
    {
        /** @var array<string, mixed>|null $nested */
        $nested = data_get($raw, 'data');

        return is_array($nested) ? $nested : $raw;
    }

    private function coatColorHex(mixed $coatColors, int $index): ?string
    {
        if (! is_array($coatColors) || ! isset($coatColors[$index])) {
            return null;
        }

        return $this->colorTranslator->coatColorToHex($coatColors[$index]);
    }

    /**
     * Resolve species string from Huellar (D/C/U) falling back to QuickSightseeing.
     * Returns the Species enum value suitable for Pet and SeenPet models.
     */
    private function resolveSpecies(QuickSightseeing $quickSightseeing, array $huellarData): string
    {
        $huellarSpecies = data_get($huellarData, 'species');

        if ($huellarSpecies && $huellarSpecies !== 'U') {
            return $huellarSpecies;
        }

        // Fall back to QuickSightseeing species (stored as 'DOG'/'CAT').
        return match (strtoupper((string) $quickSightseeing->species)) {
            'CAT', 'C' => Species::CAT->value,
            default => Species::DOG->value,
        };
    }

    /**
     * Resolve gender from Huellar (M/F/U) falling back to QuickSightseeing.
     */
    private function resolveGender(QuickSightseeing $quickSightseeing, array $huellarData): string
    {
        $huellarGender = data_get($huellarData, 'gender');

        if ($huellarGender && $huellarGender !== 'U') {
            return $huellarGender;
        }

        return match (strtoupper((string) $quickSightseeing->gender)) {
            'F', 'FEMALE' => Gender::FEMALE->value,
            'M', 'MALE' => Gender::MALE->value,
            default => Gender::UNDETERMINED->value,
        };
    }

    /**
     * Map Huellar collar value ("Yes"/"No"/"Unknown") to the app's Collar enum value.
     */
    private function resolveCollar(string $collarValue): string
    {
        return match ($collarValue) {
            'Yes' => Collar::YES->value,
            'No' => Collar::NO->value,
            default => Collar::UNDETERMINED->value,
        };
    }

    private function resolveTailLength(mixed $tailLength): ?int
    {
        if (is_null($tailLength)) {
            return null;
        }

        if (is_numeric($tailLength)) {
            $value = (int) $tailLength;

            return in_array($value, [0, 1], true) ? $value : null;
        }

        if (is_string($tailLength)) {
            $normalized = strtolower(trim($tailLength));

            if (in_array($normalized, ['0', 'no', 'none', 'absent', 'missing', 'docked', 'short', 'bobtail', 'tailless', 'sin_cola', 'cortada'], true)) {
                return 0;
            }

            if (in_array($normalized, ['1', 'yes', 'present', 'natural', 'full', 'long', 'con_cola', 'cola'], true)) {
                return 1;
            }
        }

        return null;
    }

    /**
     * Estimate a date of birth from Huellar's age_estimate code.
     * P = Puppy/Kitten (~3 months), A = Adult (~3 years), S = Senior (~8 years).
     */
    private function estimateDateOfBirth(?string $ageEstimate, ?Carbon $referenceDate): ?Carbon
    {
        $ref = $referenceDate ?? Carbon::now();

        return match ($ageEstimate) {
            AgeRange::OFFSPRING->value, 'P' => $ref->copy()->subMonths(3),
            AgeRange::ADULT->value => $ref->copy()->subYears(3),
            AgeRange::SENIOR->value => $ref->copy()->subYears(8),
            default => null,
        };
    }
}
