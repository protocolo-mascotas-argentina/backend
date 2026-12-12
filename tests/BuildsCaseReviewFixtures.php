<?php

namespace Tests;

use App\Enums\CaseReviewRunStatus;
use App\Enums\MediaCategory;
use App\Models\CaseReviewRun;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetPhotoEmbedding;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\CaseReview\CaseReviewBuilder;
use App\Services\Media\MediaClassification;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A lost dog near Buenos Aires on 2019-03-10, "today" being 2019-03-20, and
 * helpers to surround it with found and seen posts whose photos look exactly
 * as alike as a test needs (2D unit vectors at a chosen cosine).
 */
trait BuildsCaseReviewFixtures
{
    protected const LOST_LAT = -34.6000;

    protected const LOST_LNG = -58.4000;

    protected function setUpCaseReview(): void
    {
        $this->travelTo(Carbon::parse('2019-03-20 12:00:00'));

        config([
            'media-library.disk_name' => 'public',
            'biz.photo_similarity.embedding_model' => 'gemini-embedding-2',
            'biz.matching_showcase.window_days_before' => 7,
            'biz.matching_showcase.default_radius_km' => 60,
            'biz.matching_showcase.date_margin_days' => 0,
            'biz.matching_showcase.min_photo_score' => 0.70,
            'biz.matching_showcase.max_photo_pairs' => 40,
        ]);

        MatchingSettings::fake([
            'comparisonThreshold' => 700,
            'matchThreshold' => 80,
            'urgentSightingHours' => 72,
            'rescueSpeciesScore' => 0.85,
            'rescueStrictScore' => 0.75,
            'caseReviewForOwners' => true,
        ]);

        Storage::fake('public');
        Storage::fake(config('filesystems.default'));
    }

    protected function lostCase(?float $look = 1.0, array $attributes = []): LostPet
    {
        $pet = Pet::factory()->create(['name' => 'Luna', 'species' => Species::DOG->value]);
        $this->attachPhoto($pet);

        if ($look !== null) {
            $this->embed($pet, [1.0, 0.0]);
        }

        return LostPet::factory()->create(array_merge([
            'species' => 'dog',
            'gender' => Gender::MALE->value,
            'lost_at' => '2019-03-10',
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => Location::factory()->create(['lat' => self::LOST_LAT, 'lng' => self::LOST_LNG])->id,
            'user_id' => User::factory(),
        ], $attributes))->refresh();
    }

    /**
     * @param  class-string<FoundPet|SeenPet>  $class
     * @param  array<string, mixed>  $attributes
     * @param  float|null  $look  cosine of its photo against the lost pet's; null for no photo vector
     */
    protected function candidatePost(string $class, array $attributes = [], ?float $look = null, float $lat = self::LOST_LAT + 0.01, float $lng = self::LOST_LNG + 0.01): FoundPet|SeenPet
    {
        $pet = Pet::factory()->create(['species' => ($attributes['species'] ?? 'dog') === 'cat' ? Species::CAT->value : Species::DOG->value]);
        $this->attachPhoto($pet);

        if ($look !== null) {
            $this->embed($pet, [$look, sqrt(max(0.0, 1 - $look * $look))]);
        }

        $dateColumn = $class === FoundPet::class ? 'found_at' : 'seen_at';

        return $class::factory()->create(array_merge([
            'species' => 'dog',
            'gender' => Gender::MALE->value,
            'status' => PostStatus::ACTIVE->value,
            $dateColumn => '2019-03-12',
            'created_at' => '2019-03-12 10:00:00',
            'updated_at' => '2019-03-12 10:00:00',
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => Location::factory()->create(['lat' => $lat, 'lng' => $lng])->id,
        ], $attributes))->refresh();
    }

    protected function compare(LostPet $lostPet, FoundPet|SeenPet $post, int $match, ?int $score = null): PetComparison|PetSightseeing
    {
        $attributes = ['lost_pet_id' => $lostPet->id, 'score' => $score ?? $match * 10, 'match' => $match, 'version' => 6, 'distance' => 1];

        return $post instanceof FoundPet
            ? PetComparison::create([...$attributes, 'found_pet_id' => $post->id])
            : PetSightseeing::create([...$attributes, 'seen_pet_id' => $post->id]);
    }

    protected function runReview(LostPet $lostPet, ?User $by = null): CaseReviewRun
    {
        $run = CaseReviewRun::create([
            'lost_pet_id' => $lostPet->id,
            'number' => (int) $lostPet->caseReviewRuns()->max('number') + 1,
            'status' => CaseReviewRunStatus::Building,
            'requested_by_user_id' => $by?->id,
        ]);

        return app(CaseReviewBuilder::class)->build($run);
    }

    /**
     * @param  array<int, float>  $vector
     */
    protected function embed(Pet $pet, array $vector): void
    {
        PetPhotoEmbedding::create([
            'media_id' => $pet->allPhotos()->first()->id,
            'pet_id' => $pet->id,
            'model' => 'gemini-embedding-2',
            'dimensions' => count($vector),
            'vector' => VectorCodec::encode($vector),
        ]);
    }

    protected function attachPhoto(Pet $pet, int $visibility = 1): Media
    {
        $media = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->withCustomProperties([
                MediaClassification::KEY_CATEGORY => MediaCategory::PetPhoto->value,
                MediaClassification::KEY_VISIBILITY => $visibility,
            ])
            ->toMediaCollection('photos');

        $pet->unsetRelation('media');

        return $media;
    }

    protected function createMinimalJpeg(): string
    {
        $image = imagecreatetruecolor(20, 20);
        imagefill($image, 0, 0, imagecolorallocate($image, 120, 80, 40));

        ob_start();
        imagejpeg($image, null, 85);
        $content = ob_get_clean();

        imagedestroy($image);

        return $content;
    }
}
