<?php

namespace App\Services\External;

use App\Actions\ActivateLostPostOnPublish;
use App\Actions\GenerateThumbnail;
use App\Actions\GenerateXSmallThumbnail;
use App\Actions\GeoCodeLocation;
use App\Jobs\ScanComparisonsForPostJob;
use App\Jobs\ScanSightingsForPostJob;
use App\Models\ExternalPost;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Links\PostLinkService;
use App\Services\Process\AgeEstimator\AgeEstimator;
use App\Services\Process\ProcessFormSubmission;
use App\Utils\Enums\FormType;
use App\Utils\Enums\InboxChoice;
use App\Utils\Enums\Source;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Turns a classified {@see ExternalPost} into a real platform post
 * ({@see LostPet}/{@see FoundPet}/{@see SeenPet}) plus its {@see Pet}, reusing
 * the shared {@see ProcessFormSubmission} creation helpers. Records are flagged
 * with {@see Source::Instagram}, owned by the import bot user, and linked back
 * to the ExternalPost so the matching engine treats them like any other post —
 * without triggering payment or duplicate-guard flows meant for user forms.
 */
class ProcessExternalPost extends ProcessFormSubmission
{
    public function __construct(
        GeoCodeLocation $geoCodeLocation,
        AgeEstimator $ageEstimator,
        GenerateThumbnail $generateThumbnail,
        GenerateXSmallThumbnail $generateXSmallThumbnail,
        ActivateLostPostOnPublish $activateLostPostOnPublish,
        PostLinkService $postLinkService,
        private ExternalPostPayloadMapper $mapper,
    ) {
        parent::__construct(
            $geoCodeLocation,
            $ageEstimator,
            $generateThumbnail,
            $generateXSmallThumbnail,
            $activateLostPostOnPublish,
            $postLinkService,
        );
    }

    /**
     * @param  array<string, mixed>  $classification
     */
    public function execute(ExternalPost $post, array $classification): ?Model
    {
        $eventId = $post->event_id;

        if (empty($eventId)) {
            throw new RuntimeException("ExternalPost #{$post->id} has no event_id");
        }

        $mapped = $this->mapper->map($post, $classification, $eventId);

        if ($mapped === null) {
            return null;
        }

        $formType = FormType::from($mapped['form_type']);
        $species = $mapped['species'];
        $request = $mapped['request'];

        $formSubmission = $this->createFormSubmission($post, $formType, $request);

        $userId = $this->botUserId();
        $contact = $this->createContactFromRequest($request);
        $location = $this->createLocationFromRequest($request);

        $reportedAt = now();
        $date = $this->getDateFromRequest($request);

        $model = $this->createPostRecord($formType, $species, $request, $eventId, $date, $reportedAt, $contact->id, $location->id, $userId);

        $pet = $this->createPetFromRequest($species, $request);
        $pet->source = Source::Instagram;
        $pet->save();

        $model->petable()->associate($pet);
        $model->save();

        $this->addLinksFromRequest($model, $request);

        $this->attachStagedPhotosToPet($pet, $eventId, (array) ($request['uploaded_photos'] ?? []));
        $this->generateThumbnail($eventId);

        $formSubmission->reportable()->associate($model);
        $formSubmission->save();

        $post->pet_id = $pet->id;
        $post->postable()->associate($model);
        $post->detected_type = $formType->value;
        $post->save();

        $this->dispatchSeoGeneration($formSubmission);

        $this->dispatchAttributeCompletion($formSubmission);

        if ($model instanceof SeenPet) {
            ScanSightingsForPostJob::dispatch($model);
        } else {
            ScanComparisonsForPostJob::dispatch($model);
        }

        return $model;
    }

    /**
     * @param  array<string, mixed>  $request
     */
    private function createFormSubmission(ExternalPost $post, FormType $formType, array $request): FormSubmission
    {
        return FormSubmission::create([
            'type' => $formType->value,
            'form_id' => 0,
            'event_id' => $post->event_id,
            'payload' => json_encode($request),
            'user_id' => $this->botUserId(),
            'ip_address' => null,
            'user_agent' => 'apify-instagram-import',
        ]);
    }

    /**
     * @param  array<string, mixed>  $request
     */
    private function createPostRecord(
        FormType $formType,
        string $species,
        array $request,
        string $eventId,
        Carbon $date,
        Carbon $reportedAt,
        int $contactId,
        int $locationId,
        int $userId,
    ): LostPet|FoundPet|SeenPet {
        $common = [
            'source' => Source::Instagram,
            'token' => $eventId,
            'species' => $species,
            'gender' => $request['pet_gender'],
            'pet_name' => $request['pet_name'] ?? null,
            'reported_at' => $reportedAt,
            'contact_id' => $contactId,
            'location_id' => $locationId,
            'additional_notes' => null,
            'user_id' => $userId,
            'privacy_level' => $request['privacy_level'] ?? 1,
            'inbox_choice' => InboxChoice::NO->value,
        ];

        return match ($formType) {
            FormType::LOST_DOG, FormType::LOST_CAT => LostPet::create($common + [
                'lost_at' => $date,
                'storytelling' => $request['storytelling'] ?? null,
                'expires_at' => now()->addDays(14),
            ]),
            FormType::FOUND_DOG, FormType::FOUND_CAT => FoundPet::create($common + [
                'found_at' => $date,
                'storytelling' => $request['storytelling'] ?? null,
                'expires_at' => now()->addDays(60),
            ]),
            FormType::SEEN_DOG, FormType::SEEN_CAT => SeenPet::create($common + [
                'seen_at' => $date,
            ]),
            default => throw new RuntimeException("Unsupported external form type {$formType->value}"),
        };
    }

    private function botUserId(): int
    {
        $id = config('biz.external_import.bot_user_id');

        if (empty($id)) {
            throw new RuntimeException('External import bot user is not configured (EXTERNAL_IMPORT_BOT_USER_ID)');
        }

        return (int) $id;
    }
}
