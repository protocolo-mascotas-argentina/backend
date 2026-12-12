<?php

namespace App\Services\Exchange\Inbound;

use App\Actions\ActivateLostPostOnPublish;
use App\Actions\GenerateThumbnail;
use App\Actions\GenerateXSmallThumbnail;
use App\Actions\GeoCodeLocation;
use App\Jobs\ScanComparisonsForPostJob;
use App\Models\Contact;
use App\Models\ExchangeInboundCase;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\Pet;
use App\Services\Links\PostLinkService;
use App\Services\Process\AgeEstimator\AgeEstimator;
use App\Services\Process\ProcessFormSubmission;
use App\Services\QuickSearch\PiiRedactor;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Gender;
use App\Utils\Enums\InboxChoice;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use App\Utils\Enums\Species;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Turns a partner case into one of our found posts, and keeps that post in
 * step with what the partner pushes afterwards.
 *
 * The post is a regular {@see FoundPet} with source PARTNER, so the matching
 * engine, AI attribute completion and SEO treat it like any other. It is held
 * by the partner import bot, carries no way to reach anyone (the contact row
 * only names the partner, messages and contact unlock are off for it) and is
 * never shared back out to partners.
 */
class InboundCasePublisher extends ProcessFormSubmission
{
    /**
     * Free text that reaches our pages, where any phone, email, link or handle
     * is hidden: contact goes through origin.url only.
     *
     * @var list<string>
     */
    private const array PET_TEXT = ['name', 'breed', 'description', 'tail_notes', 'collar_description', 'idtag_description'];

    private const array PET_EXCEPT = ['photos', 'breed_id'];

    public function __construct(
        GeoCodeLocation $geoCodeLocation,
        AgeEstimator $ageEstimator,
        GenerateThumbnail $generateThumbnail,
        GenerateXSmallThumbnail $generateXSmallThumbnail,
        ActivateLostPostOnPublish $activateLostPostOnPublish,
        PostLinkService $postLinkService,
        private PiiRedactor $redactor,
    ) {
        parent::__construct($geoCodeLocation, $ageEstimator, $generateThumbnail, $generateXSmallThumbnail, $activateLostPostOnPublish, $postLinkService);
    }

    public function publish(ExchangeInboundCase $inbound): FoundPet
    {
        $petDocument = $inbound->petDocument();
        $case = $inbound->caseDocument();
        $species = (string) $petDocument['species'];
        $request = $this->request($inbound);

        $pet = Pet::query()->create($this->petAttributes($petDocument));
        $pet->source = Source::Partner;
        $pet->save();

        $post = FoundPet::query()->create([
            'source' => Source::Partner,
            'token' => $inbound->event_id,
            'species' => $species,
            'gender' => $pet->gender,
            'pet_name' => $pet->name,
            'reported_at' => now(),
            'found_at' => Carbon::parse($case['found_at']),
            'contact_id' => Contact::query()->create(['firstname' => $inbound->partner->name])->id,
            'location_id' => $this->createLocationFromRequest($request)->id,
            'user_id' => $this->botUserId(),
            'privacy_level' => 3,
            'inbox_choice' => InboxChoice::NO->value,
            'storytelling' => $this->text($case['storytelling'] ?? null),
            'status' => $case['status'],
            'expires_at' => $this->expiry(),
            'exchange_opted_out_at' => now(),
        ]);

        $post->petable()->associate($pet);
        $post->save();

        $submission = FormSubmission::query()->create([
            'type' => ($species === Species::CAT->value ? FormType::FOUND_CAT : FormType::FOUND_DOG)->value,
            'form_id' => 0,
            'event_id' => $inbound->event_id,
            'payload' => json_encode($request),
            'user_id' => $this->botUserId(),
            'ip_address' => null,
            'user_agent' => 'meidam-inbound:'.$inbound->partner->publisher,
        ]);
        $submission->reportable()->associate($post);
        $submission->save();

        $this->attachStagedPhotosToPet($pet, (string) $inbound->event_id, []);
        $this->generateThumbnail((string) $inbound->event_id);

        $this->dispatchSeoGeneration($submission);
        $this->dispatchAttributeCompletion($submission);
        ScanComparisonsForPostJob::dispatch($post);

        return $post;
    }

    /**
     * Applies a fresh push to the live post: traits, story, date, place and
     * status, and the staged photos when they changed. A push of an active
     * case renews it.
     */
    public function update(ExchangeInboundCase $inbound, bool $photosChanged): FoundPet
    {
        $post = $inbound->foundPet;
        $pet = $post?->petable;

        if (! $post instanceof FoundPet || ! $pet instanceof Pet) {
            throw new RuntimeException("Inbound case {$inbound->reference()} has no post to update.");
        }

        $case = $inbound->caseDocument();

        $pet->fill($this->petAttributes($inbound->petDocument()))->save();

        $post->fill([
            'gender' => $pet->gender,
            'pet_name' => $pet->name,
            'found_at' => Carbon::parse($case['found_at']),
            'storytelling' => $this->text($case['storytelling'] ?? null),
            'status' => $case['status'],
        ]);

        if ($case['status'] === PostStatus::ACTIVE->value) {
            $post->expires_at = $this->expiry();
        }

        $post->save();

        $this->updateLocation($post, (array) $case['location']);

        if ($photosChanged) {
            $pet->allPhotos()->each->delete();
            $this->attachStagedPhotosToPet($pet, (string) $inbound->event_id, [], onlyWhenEmpty: false);
            $this->generateThumbnail((string) $inbound->event_id);
        }

        if ($post->status === PostStatus::ACTIVE->value) {
            ScanComparisonsForPostJob::dispatch($post);
        }

        return $post;
    }

    /**
     * The pet columns the partner sent, MEIDAM-AR field names being ours.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    private function petAttributes(array $document): array
    {
        $attributes = Arr::only(Arr::except($document, self::PET_EXCEPT), (new Pet)->getFillable());

        foreach (self::PET_TEXT as $field) {
            if (array_key_exists($field, $attributes)) {
                $attributes[$field] = $this->text($attributes[$field]);
            }
        }

        $colors = array_filter([$document['coat_color_1'] ?? null, $document['coat_color_2'] ?? null, $document['coat_color_3'] ?? null]);

        return [
            ...$attributes,
            'gender' => $document['gender'] ?? Gender::UNDETERMINED->value,
            'name' => $attributes['name'] ?? null,
            'name_response' => (bool) ($document['name_response'] ?? false),
            'is_exact_dob' => (bool) ($document['is_exact_dob'] ?? false),
            'description' => $attributes['description'] ?? '',
            'colors' => $colors === [] ? null : implode('|', $colors),
        ];
    }

    /**
     * The form-shaped payload kept on the submission, as the shared location
     * helper reads it.
     *
     * @return array<string, mixed>
     */
    private function request(ExchangeInboundCase $inbound): array
    {
        $location = (array) $inbound->caseDocument()['location'];

        return [
            'source' => 'meidam-inbound',
            'origin' => $inbound->origin(),
            'location_state' => $location['state'] ?? null,
            'location_city' => $location['city'] ?? '',
            'location_zone' => $location['zone'] ?? '',
            'location_postal_code' => $location['postal_code'] ?? null,
            'location_street' => $this->text($location['street'] ?? null),
            'location_number' => null,
            'location_extra' => null,
            'location_lat' => $location['lat'] ?? null,
            'location_lng' => $location['lng'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $location
     */
    private function updateLocation(FoundPet $post, array $location): void
    {
        $current = $post->location;

        $current->fill([
            'state' => $location['state'] ?? $current->state,
            'city' => $location['city'] ?? '',
            'zone' => $location['zone'] ?? '',
            'postal_code' => $location['postal_code'] ?? null,
            'street' => $this->text($location['street'] ?? null),
        ]);

        if (isset($location['lat'], $location['lng'])) {
            $current->lat = $location['lat'];
            $current->lng = $location['lng'];
            $current->accuracy = self::PIN_ACCURACY;
        }

        $current->save();
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $this->redactor->hideContact($value) : null;
    }

    private function expiry(): Carbon
    {
        return now()->addDays((int) config('biz.exchange.inbound.visible_days'));
    }

    private function botUserId(): int
    {
        $id = config('biz.exchange.inbound.bot_user_id');

        if (empty($id)) {
            throw new RuntimeException('Partner import bot user is not configured (BIZ_EXCHANGE_INBOUND_BOT_USER_ID)');
        }

        return (int) $id;
    }
}
