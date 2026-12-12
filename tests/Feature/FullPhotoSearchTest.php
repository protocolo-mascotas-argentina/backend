<?php

namespace Tests\Feature;

use App\Ai\Agents\PetPhotoViewAgent;
use App\Console\Commands\BackfillPhotoEmbeddings;
use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Enums\PhotoSimilarityRunStatus;
use App\Http\Controllers\Admin\FullPhotoSearchController;
use App\Http\Requests\Admin\LinkPhotoMatchRequest;
use App\Jobs\RunFullPhotoSearchJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetPhotoEmbedding;
use App\Models\PetPhotoSimilarity;
use App\Models\PetPhotoSimilarityRun;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Media\MediaClassification;
use App\Services\PhotoSimilarity\FullPhotoSearch;
use App\Services\PhotoSimilarity\FullPhotoSearchReport;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(FullPhotoSearch::class)]
#[CoversClass(FullPhotoSearchReport::class)]
#[CoversClass(FullPhotoSearchController::class)]
#[CoversClass(RunFullPhotoSearchJob::class)]
#[CoversClass(LinkPhotoMatchRequest::class)]
#[CoversClass(BackfillPhotoEmbeddings::class)]
class FullPhotoSearchTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'media-library.disk_name' => 'public',
            'biz.media.private_disk' => 'media-private',
            'biz.photo_similarity.enabled' => true,
            'biz.photo_similarity.embedding_model' => 'gemini-embedding-2',
            'biz.photo_similarity.embedding_dimensions' => 4,
            'biz.photo_similarity.full_search_min_score' => 0.6,
            'biz.photo_similarity.full_search_max_results' => 100,
        ]);

        Storage::fake('public');
        Storage::fake('media-private');

        Permission::findOrCreate('manage posts', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_the_search_ignores_species_gender_and_zone(): void
    {
        $seed = $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0]);
        $wrongSpecies = $this->postWithEmbedding(FoundPet::class, Species::CAT, Gender::FEMALE, [0.95, 0.05, 0, 0]);
        $sameSpecies = $this->postWithEmbedding(SeenPet::class, Species::DOG, Gender::MALE, [0.8, 0.6, 0, 0]);

        $results = app(FullPhotoSearch::class)->search($seed, $this->embeddingsOf($seed));

        $this->assertSame([$wrongSpecies->petable_id, $sameSpecies->petable_id], array_column($results, 'pet_id'));
        $this->assertSame(['found', 'seen'], array_column($results, 'kind'));
    }

    public function test_the_search_keeps_lost_posts_as_possible_duplicates(): void
    {
        $seed = $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0]);
        $duplicate = $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0]);

        $results = app(FullPhotoSearch::class)->search($seed, $this->embeddingsOf($seed));

        $this->assertSame([$duplicate->petable_id], array_column($results, 'pet_id'));
    }

    public function test_the_search_skips_closed_cases_weak_scores_and_the_seed_itself(): void
    {
        $seed = $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0]);
        $expired = $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0], ['status' => PostStatus::EXPIRED->value]);
        $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0], ['status' => PostStatus::REUNITED->value]);
        $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0], ['status' => PostStatus::ADOPTED->value]);
        $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::MALE, [0, 1, 0, 0]);

        $results = app(FullPhotoSearch::class)->search($seed, $this->embeddingsOf($seed));

        $this->assertSame([$expired->petable_id], array_column($results, 'pet_id'));
    }

    public function test_the_search_respects_the_result_cap(): void
    {
        config(['biz.photo_similarity.full_search_max_results' => 1]);
        $seed = $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0]);
        $best = $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0]);
        $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::MALE, [0.8, 0.6, 0, 0]);

        $results = app(FullPhotoSearch::class)->search($seed, $this->embeddingsOf($seed));

        $this->assertSame([$best->petable_id], array_column($results, 'pet_id'));
    }

    public function test_the_job_embeds_the_seed_and_stores_the_hits_on_the_run(): void
    {
        $seed = LostPet::factory()->create(['supports_count' => 0, 'status' => PostStatus::EXPIRED->value]);
        $this->attachPhoto($seed->petable, MediaVisibility::Everyone);
        $match = $this->postWithEmbedding(FoundPet::class, Species::CAT, Gender::FEMALE, [1, 0, 0, 0]);

        PetPhotoViewAgent::fake(fn () => ['pet_visible' => true, 'view' => 'side', 'confidence' => 8]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        $run = PetPhotoSimilarityRun::queueFor($seed, PetPhotoSimilarityRun::SOURCE_FULL);
        RunFullPhotoSearchJob::dispatchSync($seed, $run->id);

        $run->refresh();
        $this->assertSame(PhotoSimilarityRunStatus::Completed, $run->status);
        $this->assertSame(1, $run->photos_embedded);
        $this->assertSame([$match->petable_id], array_column($run->results, 'pet_id'));
        $this->assertSame(0, PetPhotoSimilarity::query()->count(), 'Full search hits never reach the shadow table.');
    }

    public function test_the_job_reports_a_seed_without_usable_photos(): void
    {
        $seed = LostPet::factory()->create();
        Embeddings::fake();

        $run = PetPhotoSimilarityRun::queueFor($seed, PetPhotoSimilarityRun::SOURCE_FULL);
        RunFullPhotoSearchJob::dispatchSync($seed, $run->id);

        $this->assertSame(PhotoSimilarityRunStatus::NoPhotos, $run->refresh()->status);
        Embeddings::assertNothingGenerated();
    }

    public function test_the_job_stops_when_the_feature_is_disabled(): void
    {
        config(['biz.photo_similarity.enabled' => false]);
        $seed = LostPet::factory()->create();

        $run = PetPhotoSimilarityRun::queueFor($seed, PetPhotoSimilarityRun::SOURCE_FULL);
        RunFullPhotoSearchJob::dispatchSync($seed, $run->id);

        $this->assertSame(PhotoSimilarityRunStatus::Disabled, $run->refresh()->status);
    }

    public function test_moderators_can_queue_a_full_search(): void
    {
        Queue::fake();
        $seed = LostPet::factory()->create();

        $this->actingAs($this->moderator())
            ->post(route('admin.photo-similarity.full.trigger'), ['pet' => 'MMN '.$seed->petable_id])
            ->assertRedirect(route('admin.photo-similarity.full', ['pet' => $seed->petable_id]))
            ->assertSessionHas('success');

        $run = PetPhotoSimilarityRun::query()->latest('id')->firstOrFail();
        $this->assertSame(PetPhotoSimilarityRun::SOURCE_FULL, $run->source);
        $this->assertSame(PhotoSimilarityRunStatus::Queued, $run->status);

        Queue::assertPushedOn('photo-similarity', RunFullPhotoSearchJob::class, fn (RunFullPhotoSearchJob $job): bool => $job->post->is($seed) && $job->runId === $run->id);
        $this->assertDatabaseHas('activity_log', ['description' => 'solicitó una búsqueda completa por foto', 'subject_id' => $seed->id]);
    }

    public function test_the_trigger_refuses_when_the_feature_is_disabled(): void
    {
        Queue::fake();
        config(['biz.photo_similarity.enabled' => false]);
        $seed = LostPet::factory()->create();

        $this->actingAs($this->moderator())
            ->post(route('admin.photo-similarity.full.trigger'), ['pet' => (string) $seed->petable_id])
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    public function test_the_full_search_is_closed_to_users_without_permission(): void
    {
        Queue::fake();
        $seed = LostPet::factory()->create();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('admin.photo-similarity.full'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.photo-similarity.full.trigger'), ['pet' => (string) $seed->petable_id])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_an_unknown_pet_is_rejected(): void
    {
        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.full', ['pet' => 'MMN 999999999']))
            ->assertSessionHasErrors(['pet']);
    }

    public function test_the_page_shows_hits_with_their_data_and_actions(): void
    {
        [$seed, $found, $seen, $known] = $this->completedSearch();

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.full', ['pet' => $seed->petable_id]))
            ->assertOk()
            ->assertSee('Búsqueda completa por foto')
            ->assertSee('MMN '.$found->petable_id)
            ->assertSee('MMN '.$seen->petable_id)
            ->assertSee('Gato')
            ->assertSee('Hembra')
            ->assertSee('Crear coincidencia')
            ->assertSee('Crear avistaje')
            ->assertSee('Ya comparado 55%')
            ->assertSee(route('pet.matches.show', $known), false)
            ->assertSee('Ocultar ya conocidos')
            ->assertSee('Ver ficha')
            ->assertSee(route('pet.profile', $found->petable), false)
            ->assertDontSee(route('admin.pets.edit', $found->petable), false)
            ->assertSee(route('admin.pets.edit', $seed->petable), false);
    }

    public function test_opened_results_are_stacked_per_searched_pet(): void
    {
        [$seed, $found] = $this->completedSearch();

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.full', ['pet' => $seed->petable_id]))
            ->assertOk()
            ->assertSee('Revisadas')
            ->assertSee('Copiar MMNs')
            ->assertSee('full-photo-search:visited:'.$seed->petable_id, false)
            ->assertSee('@click="remember(pet)"', false)
            ->assertSee('\\u0022id\\u0022:'.$found->petable_id.',', false);
    }

    public function test_the_pet_profile_offers_the_full_search_to_moderators(): void
    {
        $seed = $this->publishedLostPost();

        $this->actingAs($this->moderator())
            ->get(route('pet.profile', $seed->petable))
            ->assertOk()
            ->assertSee('Buscar por foto')
            ->assertSee(route('admin.photo-similarity.full', ['pet' => $seed->petable_id]), false);
    }

    public function test_the_pet_profile_hides_the_full_search_from_everyone_else(): void
    {
        $seed = $this->publishedLostPost();
        $url = route('admin.photo-similarity.full', ['pet' => $seed->petable_id]);

        $this->get(route('pet.profile', $seed->petable))->assertOk()->assertDontSee($url, false);
        $this->actingAs($seed->user ?? User::factory()->create())
            ->get(route('pet.profile', $seed->petable))
            ->assertOk()
            ->assertDontSee($url, false);
    }

    public function test_the_pet_profile_hides_the_full_search_while_the_feature_is_off(): void
    {
        config(['biz.photo_similarity.enabled' => false]);
        $seed = $this->publishedLostPost();

        $this->actingAs($this->moderator())
            ->get(route('pet.profile', $seed->petable))
            ->assertOk()
            ->assertDontSee(route('admin.photo-similarity.full', ['pet' => $seed->petable_id]), false);
    }

    public function test_the_page_polls_while_the_run_is_pending(): void
    {
        $seed = LostPet::factory()->create();
        $run = PetPhotoSimilarityRun::queueFor($seed, PetPhotoSimilarityRun::SOURCE_FULL);

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.full', ['pet' => $seed->petable_id]))
            ->assertOk()
            ->assertSee(str_replace('/', '\\/', route('admin.photo-similarity.full.status', $run)), false);

        $this->actingAs($this->moderator())
            ->getJson(route('admin.photo-similarity.full.status', $run))
            ->assertOk()
            ->assertJson(['status' => 'queued', 'finished' => false]);
    }

    public function test_the_page_counts_active_posts_without_indexed_photos(): void
    {
        LostPet::factory()->count(2)->create(['status' => PostStatus::ACTIVE->value]);
        $expected = app(FullPhotoSearch::class)->unindexedActivePosts();
        $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0]);

        $this->assertSame($expected, app(FullPhotoSearch::class)->unindexedActivePosts());
        $this->assertGreaterThanOrEqual(2, $expected);
    }

    public function test_the_triage_screen_links_to_the_full_search(): void
    {
        Permission::findOrCreate('view pet', 'web');
        $pet = Pet::factory()->create(['size' => null, 'coat_length' => null]);
        LostPet::factory()->create(['petable_id' => $pet->id, 'petable_type' => Pet::class]);
        $moderator = $this->moderator();
        $moderator->givePermissionTo('view pet');

        $this->actingAs($moderator)
            ->get(route('admin.pets.triage.index'))
            ->assertOk()
            ->assertSee(route('admin.photo-similarity.full', ['pet' => $pet->id]), false);
    }

    public function test_linking_a_found_hit_creates_a_comparison_without_opening_a_case(): void
    {
        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $found = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $this->actingAs($this->moderator())
            ->post(route('admin.photo-similarity.full.link'), ['seed' => $found->petable_id, 'match' => $lost->petable_id])
            ->assertRedirect(route('admin.photo-similarity.full', ['pet' => $found->petable_id]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pet_comparisons', ['lost_pet_id' => $lost->id, 'found_pet_id' => $found->id]);
        $this->assertSame(0, MatchCase::query()->where('lost_pet_id', $lost->id)->count());
    }

    public function test_linking_a_seen_hit_creates_a_sighting(): void
    {
        $lost = LostPet::factory()->create();
        $seen = SeenPet::factory()->create();

        $this->actingAs($this->moderator())
            ->post(route('admin.photo-similarity.full.link'), ['seed' => $lost->petable_id, 'match' => $seen->petable_id])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pet_sightseeings', ['lost_pet_id' => $lost->id, 'seen_pet_id' => $seen->id]);
    }

    public function test_two_posts_on_the_same_side_cannot_be_linked(): void
    {
        $lost = LostPet::factory()->create();
        $other = LostPet::factory()->create();
        $found = FoundPet::factory()->create();
        $seen = SeenPet::factory()->create();

        $this->actingAs($this->moderator())
            ->post(route('admin.photo-similarity.full.link'), ['seed' => $lost->petable_id, 'match' => $other->petable_id])
            ->assertSessionHasErrors(['match']);

        $this->actingAs($this->moderator())
            ->post(route('admin.photo-similarity.full.link'), ['seed' => $found->petable_id, 'match' => $seen->petable_id])
            ->assertSessionHasErrors(['match']);

        $this->assertSame(0, PetComparison::query()->where('lost_pet_id', $lost->id)->count());
        $this->assertSame(0, PetSightseeing::query()->where('seen_pet_id', $seen->id)->count());
    }

    public function test_the_backfill_also_takes_posts_with_recent_owner_activity(): void
    {
        $recent = LostPet::factory()->create(['supports_count' => 0, 'status' => PostStatus::EXPIRED->value, 'last_heartbeat_at' => now()->subDays(5)]);
        $stale = FoundPet::factory()->create(['supports_count' => 0, 'status' => PostStatus::ACTIVE->value, 'last_heartbeat_at' => now()->subDays(60), 'created_at' => now()->subDays(90)]);
        $reunited = LostPet::factory()->create(['supports_count' => 0, 'status' => PostStatus::REUNITED->value, 'last_heartbeat_at' => now()->subDay()]);
        foreach ([$recent, $stale, $reunited] as $post) {
            $this->attachPhoto($post->petable, MediaVisibility::Everyone);
        }

        PetPhotoViewAgent::fake(fn () => ['pet_visible' => true, 'view' => 'side', 'confidence' => 8]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        $this->artisan('app:backfill-photo-embeddings', ['--min-supports' => 99, '--heartbeat-days' => 30])->assertSuccessful();

        $this->assertSame([$recent->petable_id], PetPhotoEmbedding::query()->pluck('pet_id')->all());
    }

    public function test_the_backfill_counts_never_renewed_posts_from_their_creation(): void
    {
        $fresh = FoundPet::factory()->create(['supports_count' => 0, 'last_heartbeat_at' => null, 'created_at' => now()->subDays(3)]);

        Embeddings::fake();

        $this->artisan('app:backfill-photo-embeddings', ['--min-supports' => 99, '--heartbeat-days' => 30, '--dry-run' => true])
            ->expectsOutputToContain('FoundPet #'.$fresh->id)
            ->assertSuccessful();

        Embeddings::assertNothingGenerated();
    }

    public function test_the_backfill_ignores_heartbeats_unless_asked(): void
    {
        $recent = LostPet::factory()->create(['supports_count' => 0, 'last_heartbeat_at' => now()]);

        $this->artisan('app:backfill-photo-embeddings', ['--min-supports' => 99, '--dry-run' => true])
            ->doesntExpectOutputToContain('LostPet #'.$recent->id)
            ->assertSuccessful();
    }

    /**
     * @return array{0: LostPet, 1: FoundPet, 2: SeenPet, 3: PetComparison}
     */
    private function completedSearch(): array
    {
        $seed = $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0]);
        $found = $this->postWithEmbedding(FoundPet::class, Species::CAT, Gender::FEMALE, [0.95, 0.05, 0, 0]);
        $seen = $this->postWithEmbedding(SeenPet::class, Species::DOG, Gender::MALE, [0.9, 0.1, 0, 0]);
        $knownFound = $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::MALE, [0.85, 0.15, 0, 0]);

        $known = PetComparison::create([
            'lost_pet_id' => $seed->id,
            'found_pet_id' => $knownFound->id,
            'score' => 500,
            'match' => 55,
            'version' => 6,
            'distance' => 4,
        ]);

        $run = PetPhotoSimilarityRun::queueFor($seed, PetPhotoSimilarityRun::SOURCE_FULL);
        $run->update([
            'status' => PhotoSimilarityRunStatus::Completed,
            'finished_at' => now(),
            'results' => app(FullPhotoSearch::class)->search($seed, $this->embeddingsOf($seed)),
        ]);

        return [$seed, $found, $seen, $known];
    }

    private function publishedLostPost(): LostPet
    {
        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
        ]);
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('manage posts');

        return $user;
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<int, float|int>  $vector
     * @param  array<string, mixed>  $attributes
     */
    private function postWithEmbedding(string $model, Species $species, Gender $gender, array $vector, array $attributes = []): LostPet|FoundPet|SeenPet
    {
        $pet = Pet::factory()->create(['species' => $species->value, 'gender' => $gender->value]);
        $post = $model::factory()->create(array_merge(['petable_id' => $pet->id, 'petable_type' => Pet::class, 'status' => PostStatus::ACTIVE->value], $attributes));

        PetPhotoEmbedding::create([
            'media_id' => random_int(100000, 999999),
            'pet_id' => $pet->id,
            'pet_visible' => true,
            'model' => 'gemini-embedding-2',
            'dimensions' => count($vector),
            'vector' => VectorCodec::encode($vector),
        ]);

        return $post;
    }

    /**
     * @return Collection<int, PetPhotoEmbedding>
     */
    private function embeddingsOf(LostPet|FoundPet|SeenPet $post): Collection
    {
        return PetPhotoEmbedding::query()->where('pet_id', $post->petable_id)->get()->toBase();
    }

    private function attachPhoto(Pet $pet, MediaVisibility $visibility): Media
    {
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($image);
        $content = ob_get_clean();
        imagedestroy($image);

        return $pet->addMediaFromString($content)
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->withCustomProperties([
                MediaClassification::KEY_CATEGORY => MediaCategory::PetPhoto->value,
                MediaClassification::KEY_VISIBILITY => $visibility->value,
            ])
            ->toMediaCollection('photos');
    }
}
