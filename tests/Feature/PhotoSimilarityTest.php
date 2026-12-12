<?php

namespace Tests\Feature;

use App\Actions\EmbedPetPhotos;
use App\Actions\ScorePhotoSimilarity;
use App\Ai\Agents\PetPhotoViewAgent;
use App\Console\Commands\ScorePhotoSimilarityCommand;
use App\Enums\MediaCategory;
use App\Enums\PhotoSimilarityRunStatus;
use App\Enums\PhotoView;
use App\Events\PetSupportAdded;
use App\Jobs\ScorePostPhotoSimilarityJob;
use App\Listeners\QueuePhotoSimilarityOnSupport;
use App\Models\AiUsage;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetPhotoEmbedding;
use App\Models\PetPhotoSimilarity;
use App\Models\PetPhotoSimilarityRun;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Media\MediaClassification;
use App\Services\PhotoSimilarity\PhotoSimilarityCandidates;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

#[CoversClass(EmbedPetPhotos::class)]
#[CoversClass(ScorePhotoSimilarity::class)]
#[CoversClass(PhotoSimilarityCandidates::class)]
#[CoversClass(QueuePhotoSimilarityOnSupport::class)]
#[CoversClass(ScorePostPhotoSimilarityJob::class)]
#[CoversClass(ScorePhotoSimilarityCommand::class)]
#[CoversClass(VectorCodec::class)]
class PhotoSimilarityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'media-library.disk_name' => 'public',
            'biz.photo_similarity.enabled' => true,
            'biz.photo_similarity.min_supports' => 1,
            'biz.photo_similarity.embedding_model' => 'gemini-embedding-2',
            'biz.photo_similarity.embedding_dimensions' => 4,
        ]);

        Storage::fake('public');
    }

    public function test_the_codec_round_trips_normalised_vectors(): void
    {
        $decoded = VectorCodec::decode(VectorCodec::encode([3, 4, 0, 0]));

        $this->assertEqualsWithDelta([0.6, 0.8, 0.0, 0.0], $decoded, 0.0001);
        $this->assertEqualsWithDelta(1.0, VectorCodec::cosine($decoded, $decoded), 0.0001);
        $this->assertEqualsWithDelta(0.0, VectorCodec::cosine($decoded, VectorCodec::decode(VectorCodec::encode([-4, 3, 0, 0]))), 0.0001);
    }

    public function test_it_embeds_only_pet_photos_and_records_their_angle(): void
    {
        $pet = Pet::factory()->create();
        $photo = $this->attachPhoto($pet);
        $this->attachPhoto($pet, MediaCategory::Poster);

        PetPhotoViewAgent::fake([['pet_visible' => true, 'view' => 'face', 'confidence' => 9]]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        $embeddings = app(EmbedPetPhotos::class)->execute($pet);

        $this->assertCount(1, $embeddings);
        $this->assertSame($photo->id, $embeddings->first()->media_id);
        $this->assertSame(PhotoView::Face, $embeddings->first()->view);
        $this->assertSame(9, $embeddings->first()->view_confidence);
        $this->assertEqualsWithDelta([1.0, 0.0, 0.0, 0.0], $embeddings->first()->vectorValues(), 0.0001);
        $this->assertDatabaseHas('ai_usages', ['context' => 'photo_similarity', 'subject_id' => $pet->id]);
    }

    public function test_photos_already_embedded_are_not_paid_for_again(): void
    {
        $pet = Pet::factory()->create();
        $this->attachPhoto($pet);

        PetPhotoViewAgent::fake([['pet_visible' => true, 'view' => 'side', 'confidence' => 8]]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [0, 1, 0, 0]));

        app(EmbedPetPhotos::class)->execute($pet);
        $again = app(EmbedPetPhotos::class)->execute($pet);

        $this->assertCount(1, $again);
        $this->assertSame(1, PetPhotoEmbedding::query()->where('pet_id', $pet->id)->count());
        $this->assertSame(1, AiUsage::query()->where('context', 'photo_similarity')->where('subject_id', $pet->id)->count());
    }

    public function test_photos_without_a_visible_pet_are_remembered_but_not_embedded(): void
    {
        $pet = Pet::factory()->create();
        $photo = $this->attachPhoto($pet);

        PetPhotoViewAgent::fake([['pet_visible' => false, 'view' => 'partial', 'confidence' => 3]]);
        Embeddings::fake();

        $embeddings = app(EmbedPetPhotos::class)->execute($pet);

        $this->assertCount(0, $embeddings);
        $this->assertDatabaseHas('pet_photo_embeddings', ['media_id' => $photo->id, 'pet_visible' => false, 'vector' => null]);
        Embeddings::assertNothingGenerated();
    }

    public function test_pets_flagged_with_an_invalid_photo_are_skipped(): void
    {
        $pet = Pet::factory()->create(['photo_invalid_at' => now()]);
        $this->attachPhoto($pet);

        PetPhotoViewAgent::fake();
        Embeddings::fake();

        $this->assertCount(0, app(EmbedPetPhotos::class)->execute($pet));
        Embeddings::assertNothingGenerated();
    }

    public function test_it_scores_the_best_photo_pair_across_any_angle(): void
    {
        [$lostPet, $foundPet] = $this->makePair();

        $this->attachPhoto($lostPet->petable);
        $this->attachPhoto($lostPet->petable);
        $this->attachPhoto($foundPet->petable);

        PetPhotoViewAgent::fake([
            ['pet_visible' => true, 'view' => 'face', 'confidence' => 9],
            ['pet_visible' => true, 'view' => 'side', 'confidence' => 9],
            ['pet_visible' => true, 'view' => 'side', 'confidence' => 9],
        ]);
        Embeddings::fake([
            [[1, 0, 0, 0], [0.6, 0.8, 0, 0]],
            [[0.6, 0.8, 0, 0]],
        ]);

        $similarity = app(ScorePhotoSimilarity::class)->execute($lostPet, $foundPet);

        $this->assertNotNull($similarity);
        $this->assertEqualsWithDelta(1.0, $similarity->score, 0.0001);
        $this->assertEqualsWithDelta(1.0, $similarity->same_view_score, 0.0001);
        $this->assertSame('side/side', $similarity->best_views);
        $this->assertSame(2, $similarity->compared_pairs);
        $this->assertSame(1, $similarity->same_view_pairs);
        $this->assertSame($foundPet->getMorphClass(), $similarity->counterpart_type);
    }

    public function test_nothing_is_recorded_when_one_side_has_no_photos(): void
    {
        [$lostPet, $foundPet] = $this->makePair();
        $this->attachPhoto($lostPet->petable);

        PetPhotoViewAgent::fake([['pet_visible' => true, 'view' => 'face', 'confidence' => 9]]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        $this->assertNull(app(ScorePhotoSimilarity::class)->execute($lostPet, $foundPet));
        $this->assertSame(0, PetPhotoSimilarity::query()->count());
    }

    public function test_a_support_on_an_active_post_queues_the_scoring_job(): void
    {
        Queue::fake();
        [$lostPet] = $this->makePair(['supports_count' => 1]);

        app(QueuePhotoSimilarityOnSupport::class)->handle($this->supportEvent($lostPet));

        Queue::assertPushedOn('photo-similarity', ScorePostPhotoSimilarityJob::class, fn (ScorePostPhotoSimilarityJob $job): bool => $job->post->is($lostPet));
    }

    public function test_the_listener_stays_off_the_queue_when_the_feature_is_disabled(): void
    {
        config(['biz.photo_similarity.enabled' => false]);
        [$lostPet] = $this->makePair(['supports_count' => 1]);

        $this->assertFalse(app(QueuePhotoSimilarityOnSupport::class)->shouldQueue($this->supportEvent($lostPet)));
    }

    public function test_posts_without_enough_support_or_not_active_are_not_eligible(): void
    {
        config(['biz.photo_similarity.min_supports' => 2]);
        $candidates = app(PhotoSimilarityCandidates::class);

        [$underSupported] = $this->makePair(['supports_count' => 1]);
        [$reunited] = $this->makePair(['supports_count' => 5, 'status' => PostStatus::REUNITED->value]);
        [$eligible] = $this->makePair(['supports_count' => 2]);

        $this->assertFalse($candidates->isEligible($underSupported));
        $this->assertFalse($candidates->isEligible($reunited));
        $this->assertTrue($candidates->isEligible($eligible));
    }

    public function test_the_job_scores_every_candidate_pair_and_leaves_the_engine_untouched(): void
    {
        [$lostPet, $foundPet, $comparison] = $this->makePair(['supports_count' => 1]);
        $this->attachPhoto($lostPet->petable);
        $this->attachPhoto($foundPet->petable);

        PetPhotoViewAgent::fake([
            ['pet_visible' => true, 'view' => 'face', 'confidence' => 9],
            ['pet_visible' => true, 'view' => 'face', 'confidence' => 9],
        ]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [0, 0, 1, 0]));

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet);

        $this->assertDatabaseHas('pet_photo_similarities', [
            'lost_pet_id' => $lostPet->id,
            'counterpart_type' => $foundPet->getMorphClass(),
            'counterpart_id' => $foundPet->id,
        ]);

        $comparison->refresh();
        $this->assertSame(900, (int) $comparison->score);
        $this->assertSame(92, (int) $comparison->match);
    }

    public function test_the_job_does_nothing_for_a_post_without_support(): void
    {
        [$lostPet] = $this->makePair(['supports_count' => 0]);

        PetPhotoViewAgent::fake();
        Embeddings::fake();

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet);

        Embeddings::assertNothingGenerated();
        $this->assertSame(0, PetPhotoSimilarity::query()->count());
    }

    public function test_a_forced_job_scores_a_post_without_support(): void
    {
        [$lostPet, $foundPet] = $this->makePair(['supports_count' => 0, 'status' => PostStatus::REUNITED->value]);
        $this->attachPhoto($lostPet->petable);
        $this->attachPhoto($foundPet->petable);

        PetPhotoViewAgent::fake([
            ['pet_visible' => true, 'view' => 'face', 'confidence' => 9],
            ['pet_visible' => true, 'view' => 'face', 'confidence' => 9],
        ]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [0, 1, 0, 0]));

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet, true);

        $this->assertDatabaseHas('pet_photo_similarities', ['lost_pet_id' => $lostPet->id, 'counterpart_id' => $foundPet->id]);
    }

    public function test_a_forced_job_still_respects_the_feature_switch(): void
    {
        config(['biz.photo_similarity.enabled' => false]);
        [$lostPet] = $this->makePair(['supports_count' => 1]);

        PetPhotoViewAgent::fake();
        Embeddings::fake();

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet, true);

        Embeddings::assertNothingGenerated();
        $this->assertSame(0, PetPhotoSimilarity::query()->count());
        $this->assertSame(PhotoSimilarityRunStatus::Disabled, $this->lastRun()->status);
    }

    public function test_a_manual_run_embeds_the_post_photos_even_without_pairs(): void
    {
        $lostPet = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'supports_count' => 0]);
        $this->attachPhoto($lostPet->petable);

        PetPhotoViewAgent::fake([['pet_visible' => true, 'view' => 'face', 'confidence' => 9]]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet, true, PetPhotoSimilarityRun::SOURCE_MANUAL);

        $this->assertSame(1, PetPhotoEmbedding::query()->where('pet_id', $lostPet->petable_id)->whereNotNull('vector')->count());

        $run = $this->lastRun();
        $this->assertSame(PhotoSimilarityRunStatus::NoPairs, $run->status);
        $this->assertSame(1, $run->photos_embedded);
        $this->assertSame(0, $run->pairs_total);
        $this->assertSame(PetPhotoSimilarityRun::SOURCE_MANUAL, $run->source);
        $this->assertNotNull($run->finished_at);
    }

    public function test_a_manual_run_without_usable_photos_says_so(): void
    {
        [$lostPet] = $this->makePair();

        PetPhotoViewAgent::fake();
        Embeddings::fake();

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet, true);

        $this->assertSame(PhotoSimilarityRunStatus::NoPhotos, $this->lastRun()->status);
    }

    public function test_a_completed_run_counts_scored_pairs(): void
    {
        [$lostPet, $foundPet] = $this->makePair(['supports_count' => 1]);
        $this->attachPhoto($lostPet->petable);
        $this->attachPhoto($foundPet->petable);

        PetPhotoViewAgent::fake([
            ['pet_visible' => true, 'view' => 'face', 'confidence' => 9],
            ['pet_visible' => true, 'view' => 'side', 'confidence' => 9],
        ]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [0, 0, 1, 0]));

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet);

        $run = $this->lastRun();
        $this->assertSame(PhotoSimilarityRunStatus::Completed, $run->status);
        $this->assertSame(1, $run->pairs_total);
        $this->assertSame(1, $run->pairs_scored);
        $this->assertSame(2, $run->photos_embedded);
        $this->assertSame(PetPhotoSimilarityRun::SOURCE_SUPPORT, $run->source);
    }

    public function test_provider_errors_are_recorded_on_the_run(): void
    {
        [$lostPet, $foundPet] = $this->makePair(['supports_count' => 1]);
        $this->attachPhoto($lostPet->petable);
        $this->attachPhoto($foundPet->petable);

        PetPhotoViewAgent::fake(fn () => throw new \RuntimeException('quota exceeded'));
        Embeddings::fake();

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet);

        $run = $this->lastRun();
        $this->assertSame(PhotoSimilarityRunStatus::Failed, $run->status);
        $this->assertStringContainsString('quota exceeded', (string) $run->error);
    }

    public function test_an_unsupported_automatic_run_is_recorded_as_ineligible(): void
    {
        [$lostPet] = $this->makePair(['supports_count' => 0]);

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet);

        $this->assertSame(PhotoSimilarityRunStatus::Ineligible, $this->lastRun()->status);
    }

    public function test_a_queued_run_is_reused_instead_of_duplicated(): void
    {
        [$lostPet] = $this->makePair();
        $queued = PetPhotoSimilarityRun::queueFor($lostPet, PetPhotoSimilarityRun::SOURCE_MANUAL);

        PetPhotoViewAgent::fake();
        Embeddings::fake();

        ScorePostPhotoSimilarityJob::dispatchSync($lostPet, true, PetPhotoSimilarityRun::SOURCE_MANUAL, $queued->id);

        $this->assertSame(1, PetPhotoSimilarityRun::query()->count());
        $this->assertTrue($queued->fresh()->status->isFinished());
    }

    public function test_found_and_seen_posts_resolve_their_lost_counterparts(): void
    {
        [$lostPet, $foundPet] = $this->makePair(['supports_count' => 1]);

        $pairs = app(PhotoSimilarityCandidates::class)->pairsFor($foundPet);

        $this->assertCount(1, $pairs);
        $this->assertTrue($pairs->first()[0]->is($lostPet));
        $this->assertTrue($pairs->first()[1]->is($foundPet));
    }

    public function test_the_command_lists_only_supported_active_posts(): void
    {
        [$supported] = $this->makePair(['supports_count' => 3]);
        [$unsupported] = $this->makePair(['supports_count' => 0]);
        $seen = SeenPet::factory()->create(['supports_count' => 1, 'status' => PostStatus::ACTIVE->value]);

        $this->artisan('app:score-photo-similarity', ['--dry-run' => true])
            ->expectsOutputToContain("LostPet #{$supported->id} (3 apoyos)")
            ->expectsOutputToContain("SeenPet #{$seen->id} (1 apoyos)")
            ->doesntExpectOutputToContain("LostPet #{$unsupported->id} ")
            ->assertSuccessful();
    }

    public function test_the_command_queues_a_single_post(): void
    {
        Queue::fake();
        [$lostPet] = $this->makePair(['supports_count' => 1]);

        $this->artisan('app:score-photo-similarity', ['--post' => "lost:{$lostPet->id}"])
            ->assertSuccessful();

        Queue::assertPushed(ScorePostPhotoSimilarityJob::class, 1);
    }

    public function test_the_command_refuses_to_run_when_disabled(): void
    {
        config(['biz.photo_similarity.enabled' => false]);

        $this->artisan('app:score-photo-similarity')->assertFailed();
    }

    /**
     * @param  array<string, mixed>  $lostAttributes
     * @return array{0: LostPet, 1: FoundPet, 2: PetComparison}
     */
    private function makePair(array $lostAttributes = []): array
    {
        $lostPet = LostPet::factory()->create(array_merge([
            'petable_id' => Pet::factory(),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'user_id' => User::factory(),
        ], $lostAttributes));

        $foundPet = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $comparison = PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);

        return [$lostPet->refresh(), $foundPet->refresh(), $comparison];
    }

    private function lastRun(): PetPhotoSimilarityRun
    {
        return PetPhotoSimilarityRun::query()->latest('id')->firstOrFail();
    }

    private function supportEvent(LostPet $post): PetSupportAdded
    {
        return new PetSupportAdded($post, User::factory()->create(), (int) $post->supports_count);
    }

    private function attachPhoto(Pet $pet, MediaCategory $category = MediaCategory::PetPhoto): Media
    {
        $media = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->withCustomProperties([MediaClassification::KEY_CATEGORY => $category->value])
            ->toMediaCollection('photos');

        $pet->unsetRelation('media');

        return $media;
    }

    private function createMinimalJpeg(): string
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
