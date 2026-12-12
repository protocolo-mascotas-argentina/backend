<?php

namespace App\Services\Process;

use App\Actions\ActivateLostPostOnPublish;
use App\Actions\GenerateThumbnail;
use App\Actions\GenerateXSmallThumbnail;
use App\Actions\GeoCodeLocation;
use App\Events\FoundPostActivated;
use App\Events\PetBroadcastReady;
use App\Jobs\CompletePetAttributesJob;
use App\Jobs\GeneratePostSeoJob;
use App\Jobs\ScanSightingsForPostJob;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostDraft;
use App\Models\SeenPet;
use App\Services\Links\PostLinkService;
use App\Services\Process\AgeEstimator\AgeEstimator;
use App\Utils\Enums\InboxChoice;
use App\Utils\Enums\LinkSource;
use App\Utils\Instagram\InstagramHandle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class ProcessFormSubmission
{
    /**
     * Accuracy written on a location placed by the family's own pin.
     */
    public const PIN_ACCURACY = 'PIN';

    public function __construct(
        protected GeoCodeLocation $geoCodeLocation,
        protected AgeEstimator $ageEstimator,
        protected GenerateThumbnail $generateThumbnail,
        protected GenerateXSmallThumbnail $generateXSmallThumbnail,
        protected ActivateLostPostOnPublish $activateLostPostOnPublish,
        protected PostLinkService $postLinkService,
    ) {
        // ...
    }

    /**
     * Queue search-engine-friendly copy generation for the freshly processed post.
     */
    protected function dispatchSeoGeneration(FormSubmission $formSubmission): void
    {
        if (! config('biz.poster_studio.seo_auto', true)) {
            return;
        }

        $post = $formSubmission->reportable;

        if ($post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet) {
            GeneratePostSeoJob::dispatch($post);
        }
    }

    /**
     * Queue AI completion of the physical traits the matching engine compares
     * on, so a post that arrives without porte, largo de pelaje or colores can
     * still be matched automatically instead of waiting on manual triage.
     *
     * The completion job rescans sightings when it finishes; with AI off, a
     * sighting is scanned right away instead so it does not wait on the cron.
     */
    protected function dispatchAttributeCompletion(FormSubmission $formSubmission): void
    {
        $post = $formSubmission->reportable;

        if (! config('biz.pet_attributes.ai_auto', true)) {
            if ($post instanceof SeenPet) {
                ScanSightingsForPostJob::dispatch($post);
            }

            return;
        }

        if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
            return;
        }

        if ($post->petable instanceof Pet) {
            CompletePetAttributesJob::dispatch(
                $post->petable,
                checkedEstimates: PostDraft::query()->where('event_id', $formSubmission->event_id)->value('ai_check'),
            );
        }
    }

    /**
     * Announce the freshly processed public post on the community Telegram channel.
     */
    protected function dispatchBroadcast(FormSubmission $formSubmission): void
    {
        $post = $formSubmission->reportable;

        if ($post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet) {
            PetBroadcastReady::dispatch($post);
        }
    }

    /**
     * Onboard the finder of a found pet post, which activates immediately upon
     * processing. The listener is idempotent, so re-running the processor after
     * a failed step will not send the email twice.
     */
    protected function dispatchFoundOnboarding(FormSubmission $formSubmission): void
    {
        $post = $formSubmission->reportable;

        if ($post instanceof FoundPet) {
            FoundPostActivated::dispatch($post);
        }
    }

    public function getDateFromRequest(array $request): Carbon
    {
        $day = $request['day'];
        $month = $request['month'];
        $year = $request['year'];

        return Carbon::parse("{$year}-{$month}-{$day}");
    }

    public function estimateDoBFromRequest(array $request, ?Carbon $date = null): ?Carbon
    {
        $estimate = $request['pet_age_estimate'] ?? 'U';
        $age = $request['pet_age'] ?? null;
        $magnitude = $request['pet_age_unit'] ?? null;

        return $this->ageEstimator
            ->withRefDate($date)
            ->estimate($estimate)
            ->calculate($age, $magnitude)
            ->get();
    }

    /**
     * Where the family dropped the pin, when the form had a map. It beats
     * geocoding the typed address, which only finds the street or the town;
     * the address is still geocoded for the postal code and the label.
     *
     * @param  array<string, mixed>  $request
     * @return array{lat: float, lng: float}|null
     */
    public function pinFromRequest(array $request): ?array
    {
        $lat = $request['location_lat'] ?? null;
        $lng = $request['location_lng'] ?? null;

        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        return ['lat' => (float) $lat, 'lng' => (float) $lng];
    }

    public function createContactFromRequest(array $request): Contact
    {
        return Contact::create([
            'firstname' => $request['contact_name'],
            'email' => $request['contact_email'],
            'mobile' => $request['contact_phone'],
            'instagram' => $request['contact_instagram'] ?? null,
        ]);
    }

    public function createLocationFromRequest(array $request): Location
    {
        $pin = $this->pinFromRequest($request);

        $location = Location::make([
            'title' => 'Lugar',
            'country' => 'Argentina',
            'state' => $request['location_state'],
            'city' => $request['location_city'],
            'zone' => $request['location_zone'],
            'postal_code' => $request['location_postal_code'],
            'street' => $request['location_street'],
            'number' => $request['location_number'],
            'extra' => $request['location_extra'],
            'floor' => null,
            'apt' => null,
            'phone' => null,
            'notes' => null,
            'lat' => $pin['lat'] ?? null,
            'lng' => $pin['lng'] ?? null,
            'formatted_address' => null,
            'accuracy' => $pin === null ? null : self::PIN_ACCURACY,
            'geocoding_response' => null,
        ]);

        if (app()->environment() == 'local') {
            $location->save();

            return $location;
        }

        $geodata = $this->geoCodeLocation->execute($location);

        $lat = Arr::get($geodata, 'lat');
        $lng = Arr::get($geodata, 'lng');
        $accuracy = Arr::get($geodata, 'accuracy');
        $formatted_address = Arr::get($geodata, 'formatted_address');

        if ($components = Arr::get($geodata, 'address_components')) {
            foreach ($components as $component) {
                if (isset($component->types[0]) && $component->types[0] == 'postal_code') {
                    $postal_code = $component->short_name;
                    logger()->info("Postal Code Found: {$postal_code} vs {$location->postal_code}");

                    $location->postal_code = $postal_code;
                }
            }
        }

        $location->lat = $pin['lat'] ?? $lat;
        $location->lng = $pin['lng'] ?? $lng;
        $location->accuracy = $pin === null ? $accuracy : self::PIN_ACCURACY;
        $location->formatted_address = $formatted_address;
        $location->geocoding_response = json_encode($geodata);
        $location->save();

        return $location;
    }

    public function createPetFromRequest(string $species, array $request, ?Carbon $petDoB = null): Pet
    {
        $coatColor1 = $request['pet_coat_color_1'] ?? null;
        $coatColor2 = $request['pet_coat_color_2'] ?? null;
        $coatColor3 = $request['pet_coat_color_3'] ?? null;
        $coatLength = $request['pet_coat_length'] ?? null;
        $tailLength = $request['pet_tail_length'] ?? null;
        $isNeutered = $request['pet_neutered'] ?? null;

        $collar = $request['collar'] ?? null;
        $collarColor = $request['collar_color'] ?? null;
        $collarDescription = $request['collar_description'] ?? null;
        $idtag = $request['idtag'] ?? null;
        $idtagDescription = $request['idtag_description'] ?? null;

        $colors = $request['pet_colors'] ?? '';
        if (empty($colors)) {
            $parts = array_filter([$coatColor1, $coatColor2, $coatColor3]);
            $colors = $parts ? implode('|', $parts) : null;
        }

        if ($coatColor1 === '#00ff00') {
            $coatColor1 = null;
        }
        if ($coatColor2 === '#00ff00') {
            $coatColor2 = null;
        }
        if ($coatColor3 === '#00ff00') {
            $coatColor3 = null;
        }

        $size = $request['pet_size'] ?? null;

        /*
         * Forms that identify one animal (the IDM) can offer the real birth
         * date; forms that describe an animal someone just saw cannot. When it
         * is there, it wins over the estimate.
         */
        $exactDoB = $this->exactDateOfBirthFrom($request);
        $eyesColor = $request['pet_eyes_color'] ?? null;
        $breedId = $request['pet_breed_id'] ?? null;
        $isPureBred = ($request['pet_is_pure_bred'] ?? null) === 'Y';

        return Pet::create([
            'species' => $species,
            'gender' => $request['pet_gender'],
            'breed' => $request['pet_breed'] ?? null,
            'name' => $request['pet_name'],
            'name_response' => false,
            'date_of_birth' => $exactDoB ?? $petDoB,
            'is_exact_dob' => $exactDoB !== null,
            'size' => $size,
            'colors' => $colors,
            'coat_color_1' => $coatColor1,
            'coat_color_2' => $coatColor2,
            'coat_color_3' => $coatColor3,
            'eyes_color' => $eyesColor,
            'coat_length' => $coatLength,
            'tail_length' => $tailLength ?? null,
            'tail_type' => $request['pet_tail_type'] ?? null,
            'tail_notes' => $request['pet_tail_notes'] ?? null,
            'coat_pattern' => $request['pet_coat_pattern'] ?? null,
            'ear_type' => $request['pet_ear_type'] ?? null,
            'eyes_color_2' => $request['pet_eyes_color_2'] ?? null,
            'weight_kg' => $request['pet_weight_kg'] ?? null,
            'height_cm' => $request['pet_height_cm'] ?? null,
            'is_neutered' => $isNeutered ?? null,
            'description' => $request['pet_remarks'] ?? '',
            'collar' => $collar,
            'collar_color' => $collarColor,
            'collar_description' => $collarDescription,
            'idtag' => $idtag,
            'idtag_description' => $idtagDescription,
            'breed_id' => $breedId,
            'is_pure_bred' => $isPureBred,
        ]);
    }

    protected function addLinksFromRequest(Model $model, array $request): void
    {
        // Only the three case types carry external links; credentials do not.
        if (! $model instanceof LostPet && ! $model instanceof FoundPet && ! $model instanceof SeenPet) {
            return;
        }

        $links = [
            'Facebook' => $request['link_facebook'] ?? null,
            'Instagram' => $request['link_instagram'] ?? null,
            'Otra fuente' => $request['link_other'] ?? null,
        ];

        foreach ($links as $name => $url) {
            if (empty($url)) {
                continue;
            }

            $this->postLinkService->add($model, (string) $url, $name, LinkSource::FORM, $model->user);
        }
    }

    protected function addMicrochipFromRequest(Model $model, array $request): void
    {
        $microchipId = $request['microchip_id'] ?? null;
        $microchipProvider = $request['microchip_provider'] ?? null;
        $microchipRegisteredAt = $request['microchip_registered_at'] ?? null;

        $model->microchip_id = $microchipId;
        $model->microchip_provider = $microchipProvider;
        $model->microchip_registered_at = $microchipRegisteredAt;
    }

    public function getPrivacyLevelFromRequest(array $request): int
    {
        return $request['privacy_level'] ?? 3;
    }

    /**
     * Sharing with other search platforms is opt-out: only an explicit "N" from
     * the form keeps a post to ourselves. Older payloads, without the field, are
     * shared like any post whose owner didn't object.
     */
    public function getExchangeOptOutFromRequest(array $request): ?Carbon
    {
        return ($request['exchange_optin'] ?? 'Y') === 'N' ? now() : null;
    }

    /**
     * The family agreed, on the form, to have their Instagram account named
     * when we post the case on ours. Without an account there is nothing to
     * agree to.
     *
     * @param  array<string, mixed>  $request
     */
    public function getInstagramMentionConsentFromRequest(array $request): ?Carbon
    {
        $agreed = filter_var($request['instagram_mention'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || ($request['instagram_mention'] ?? null) === 'Y';

        return $agreed && InstagramHandle::normalize($request['contact_instagram'] ?? null) !== null ? now() : null;
    }

    public function getInboxChoiceFromRequest(array $request): string
    {
        return $request['inbox_choice'] ?? InboxChoice::NO->value;
    }

    public function getBackgroundChoiceFromRequest(array $request): ?string
    {
        return $request['background_id'] ?? null;
    }

    public function getRewardFromRequest(array $request): array
    {
        $reward = [];

        $reward['reward_optin'] = ($request['reward_optin'] ?? 'N') === 'Y';
        $reward['reward_type'] = $request['reward_type'] ?? null;
        $reward['reward_amount'] = $request['reward_amount'] ?? null;
        $reward['reward_text'] = $request['reward_text'] ?? null;

        if ($reward['reward_type'] === 'C') {
            $reward['reward_amount'] = 30000;
        }

        return $reward;
    }

    public function getPrayersOptinFromRequest(array $request): bool
    {
        return filter_var($request['prayers_optin'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Caminatas solidarias are opt-in: a missing or unticked switch leaves the
     * post out.
     */
    public function getSearchWalksOptedInAtFromRequest(array $request): ?Carbon
    {
        return filter_var($request['search_walks_optin'] ?? false, FILTER_VALIDATE_BOOLEAN) ? now() : null;
    }

    public function getStorytellingFromRequest(array $request): ?string
    {
        return $request['storytelling'] ?? null;
    }

    public function getReservedDetailsFromRequest(array $request): ?string
    {
        return $request['reserved_details'] ?? null;
    }

    /**
     * Generate a thumbnail for the first .jpg file in the event's directory.
     *
     * @param  string  $eventId  The directory associated with the event.
     */
    public function generateThumbnail(string $eventId): void
    {
        $directoryPath = 'public/uploads/'.$eventId;

        $this->generateThumbnail->execute($directoryPath);
        $this->generateXSmallThumbnail->execute($directoryPath);
    }

    /**
     * Attach staged `photo_*.jpg` files from the eventId upload dir to the
     * Pet's `photos` media collection, preserving the order listed in
     * the submission payload.
     *
     * `$roles` maps a staged filename to the angle it shows (frente, lomo,
     * cola…), the same `slot` property the pet page uploader writes, so a photo
     * means the same thing wherever it came from.
     *
     * `$onlyWhenEmpty` is what keeps a re-run of a case processor from
     * duplicating its photos. The IDM turns it off on purpose: it documents a
     * pet that may already carry the two hurried photos of a lost post, and the
     * angles it asks for are additional, not a replacement.
     *
     * @param  array<int, string>  $uploadedPhotos
     * @param  array<string, string>  $roles
     */
    public function attachStagedPhotosToPet(
        Pet $pet,
        string $eventId,
        array $uploadedPhotos,
        array $roles = [],
        bool $onlyWhenEmpty = true,
    ): void {
        $existing = $pet->allPhotos()->count();

        if ($onlyWhenEmpty && $existing > 0) {
            return;
        }

        $disk = Storage::disk('public');
        $dir = 'uploads/'.$eventId;

        $valid = [];
        foreach ($uploadedPhotos as $name) {
            if (! is_string($name) || ! preg_match('/^photo_[a-f0-9]{32}\.jpg$/', $name)) {
                continue;
            }
            if ($disk->exists($dir.'/'.$name)) {
                $valid[$disk->path($dir.'/'.$name)] = $this->photoAngleFor($roles[$name] ?? null);
            }
        }

        if (empty($valid)) {
            $files = $disk->files($dir);
            $files = array_filter($files, fn ($f) => (bool) preg_match('/\/photo_[a-f0-9]{32}\.jpg$/', '/'.$f));
            sort($files);
            $valid = array_fill_keys(array_map(fn ($f) => $disk->path($f), $files), null);
        }

        $order = $existing + 1;
        foreach ($valid as $abs => $angle) {
            try {
                $media = $pet->addMedia($abs)
                    ->preservingOriginal()
                    ->withCustomProperties(array_filter([
                        'order' => $order,
                        'slot' => $angle,
                    ], fn ($value): bool => $value !== null));

                if ($angle !== null) {
                    $media->usingName($angle);
                }

                $media->toMediaCollection('photos');
                $order++;
            } catch (\Throwable $e) {
                logger()->error("Failed to attach staged photo {$abs}: {$e->getMessage()}");
            }
        }
    }

    /**
     * Only angles the site knows about are kept, so a tampered form cannot
     * write arbitrary labels onto a pet's media.
     */
    private function photoAngleFor(?string $angle): ?string
    {
        if ($angle === null || $angle === '') {
            return null;
        }

        return array_key_exists($angle, (array) config('biz.pet_photo_angles', []))
            ? $angle
            : null;
    }

    /**
     * @param  array<string, mixed>  $request
     */
    protected function exactDateOfBirthFrom(array $request): ?Carbon
    {
        $value = $request['pet_date_of_birth'] ?? null;

        if (empty($value)) {
            return null;
        }

        try {
            $date = Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }

        return $date->isFuture() ? null : $date;
    }
}
