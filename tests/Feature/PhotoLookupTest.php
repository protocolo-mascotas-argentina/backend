<?php

namespace Tests\Feature;

use App\Actions\RunPhotoLookup;
use App\Ai\Agents\PetPhotoViewAgent;
use App\Console\Commands\BackfillPhotoEmbeddings;
use App\Console\Commands\PurgePhotoLookupImages;
use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Enums\PhotoLookupStatus;
use App\Http\Controllers\Admin\PhotoLookupsController;
use App\Http\Controllers\PhotoLookupController;
use App\Jobs\RunPhotoLookupJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPhotoEmbedding;
use App\Models\PhotoLookup;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Media\MediaClassification;
use App\Services\PhotoLookup\PhotoLookupHandoff;
use App\Services\PhotoLookup\PhotoLookupQuota;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PhotoLookupController::class)]
#[CoversClass(PhotoLookupsController::class)]
#[CoversClass(RunPhotoLookup::class)]
#[CoversClass(RunPhotoLookupJob::class)]
#[CoversClass(PhotoLookupQuota::class)]
#[CoversClass(PhotoLookupHandoff::class)]
#[CoversClass(BackfillPhotoEmbeddings::class)]
#[CoversClass(PurgePhotoLookupImages::class)]
class PhotoLookupTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'media-library.disk_name' => 'public',
            'biz.photo_similarity.enabled' => true,
            'biz.photo_similarity.embedding_model' => 'gemini-embedding-2',
            'biz.photo_similarity.embedding_dimensions' => 4,
            'biz.photo_lookup.monthly_limit' => 2,
            'biz.photo_lookup.min_score' => 0.7,
            'biz.photo_lookup.few_results' => 3,
        ]);

        Storage::fake('public');
        Storage::fake(PhotoLookup::DISK);
        Permission::findOrCreate('system');
    }

    public function test_the_home_page_does_not_link_to_the_photo_search(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('photo-lookup.create'), false)
            ->assertDontSee('Buscá similares subiendo fotos de tu mascota');
    }

    public function test_the_form_recommends_publishing_the_case(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('photo-lookup.create'))
            ->assertOk()
            ->assertSee('data-photo-lookup-recommendation', false)
            ->assertSee('para que tu búsqueda se sostenga activa en el tiempo')
            ->assertSee('para que podamos contactarte si fuera necesario')
            ->assertDontSee('Publicar mascota perdida');
    }

    public function test_a_guest_fills_the_form_without_uploading_and_is_sent_to_sign_up(): void
    {
        $this->get(route('photo-lookup.create'))
            ->assertOk()
            ->assertSee(route('photo-lookup.draft'), false)
            ->assertDontSee('name="images[]"', false);

        $this->post(route('photo-lookup.draft'), ['species' => 'D', 'gender' => 'F', 'description' => 'Collar rojo'])
            ->assertRedirect(route('register'))
            ->assertSessionHas('photo_lookup.draft', ['species' => 'D', 'gender' => 'F', 'description' => 'Collar rojo'])
            ->assertSessionHas('url.intended', route('photo-lookup.create'));

        $this->assertSame(0, PhotoLookup::query()->count());

        $this->get(route('register'))->assertOk()->assertSee('buscar a tu mascota por foto');
    }

    public function test_the_guest_draft_is_prefilled_after_signing_up(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['photo_lookup.draft' => ['species' => 'C', 'gender' => 'M', 'description' => 'Mancha blanca']])
            ->get(route('photo-lookup.create'))
            ->assertOk()
            ->assertSee('Guardamos lo que escribiste')
            ->assertSee('Mancha blanca')
            ->assertSee('name="images[]"', false);
    }

    public function test_a_guest_cannot_run_a_search(): void
    {
        $this->post(route('photo-lookup.store'), $this->payload())->assertRedirect(route('login'));

        $this->assertSame(0, PhotoLookup::query()->count());
    }

    public function test_an_unverified_account_is_asked_to_confirm_its_email(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('photo-lookup.create'))->assertOk()->assertSee('Confirmá tu email para buscar');
        $this->actingAs($user)->post(route('photo-lookup.store'), $this->payload())->assertRedirect(route('verification.notice'));
    }

    public function test_a_verified_account_runs_a_search(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('photo-lookup.store'), $this->payload(images: 2));

        $lookup = PhotoLookup::query()->sole();
        $response->assertRedirect(route('photo-lookup.show', $lookup));

        $this->assertSame($user->id, $lookup->user_id);
        $this->assertSame(Species::DOG, $lookup->species);
        $this->assertSame(Gender::FEMALE, $lookup->gender);
        $this->assertSame(PhotoLookupStatus::Queued, $lookup->status);
        $this->assertCount(2, $lookup->images);

        foreach ($lookup->images as $path) {
            Storage::disk(PhotoLookup::DISK)->assertExists($path);
        }

        Queue::assertPushed(RunPhotoLookupJob::class, fn (RunPhotoLookupJob $job): bool => $job->lookup->is($lookup));
    }

    public function test_more_than_the_allowed_photos_are_rejected(): void
    {
        Queue::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('photo-lookup.store'), $this->payload(images: 4))
            ->assertSessionHasErrors('images');

        Queue::assertNothingPushed();
    }

    public function test_the_monthly_limit_blocks_a_third_completed_search(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        PhotoLookup::factory()->for($user)->completed()->count(2)->create();

        $this->actingAs($user)->get(route('photo-lookup.create'))->assertSee('Ya usaste tus búsquedas por foto de este mes');
        $this->actingAs($user)->post(route('photo-lookup.store'), $this->payload())->assertRedirect(route('photo-lookup.create'));

        $this->assertSame(2, PhotoLookup::query()->where('user_id', $user->id)->count());
        Queue::assertNothingPushed();
    }

    public function test_failed_searches_and_last_months_do_not_count(): void
    {
        $user = User::factory()->create();
        PhotoLookup::factory()->for($user)->failed()->count(3)->create();
        PhotoLookup::factory()->for($user)->create(['status' => PhotoLookupStatus::NoPetVisible, 'completed_at' => now()]);
        PhotoLookup::factory()->for($user)->completed()->count(2)->create(['completed_at' => now()->subMonthNoOverflow()]);

        $quota = app(PhotoLookupQuota::class);

        $this->assertSame(2, $quota->remaining($user));
        $this->assertTrue($quota->allows($user));
    }

    public function test_searches_in_flight_are_held_against_the_limit(): void
    {
        $user = User::factory()->create();
        PhotoLookup::factory()->for($user)->completed()->create();
        PhotoLookup::factory()->for($user)->create(['status' => PhotoLookupStatus::Queued]);

        $this->assertFalse(app(PhotoLookupQuota::class)->allows($user));
    }

    public function test_staff_with_the_system_permission_are_not_limited(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');
        PhotoLookup::factory()->for($admin)->completed()->count(5)->create();

        $this->assertNull(app(PhotoLookupQuota::class)->remaining($admin));
        $this->assertTrue(app(PhotoLookupQuota::class)->allows($admin));
    }

    public function test_the_search_filters_by_species_gender_status_and_owner(): void
    {
        $searcher = User::factory()->create();
        $lookup = $this->lookupWithImage($searcher, Species::DOG, Gender::FEMALE);

        $match = $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::FEMALE, [1, 0.1, 0, 0]);
        $undetermined = $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::UNDETERMINED, [1, 0.2, 0, 0]);
        $this->postWithEmbedding(SeenPet::class, Species::CAT, Gender::FEMALE, [1, 0, 0, 0]);
        $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::MALE, [1, 0, 0, 0]);
        $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::FEMALE, [1, 0, 0, 0], ['status' => PostStatus::EXPIRED->value]);
        $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::FEMALE, [1, 0, 0, 0], ['user_id' => $searcher->id]);
        $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::FEMALE, [0, 1, 0, 0]);

        $this->fakeVision(true);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        $lookup = app(RunPhotoLookup::class)->execute($lookup);

        $this->assertSame(PhotoLookupStatus::Completed, $lookup->status);
        $this->assertSame([$match->petable_id, $undetermined->petable_id], array_column($lookup->results, 'pet_id'));
        $this->assertSame(['lost', 'found'], array_column($lookup->results, 'kind'));
        $this->assertSame(2, $lookup->results_count);
        $this->assertDatabaseHas('ai_usages', ['context' => 'photo_lookup', 'subject_id' => $lookup->id]);
    }

    public function test_a_search_that_does_not_know_the_sex_skips_the_gender_filter(): void
    {
        $searcher = User::factory()->create();
        $lookup = $this->lookupWithImage($searcher, Species::DOG, Gender::UNDETERMINED);

        $female = $this->postWithEmbedding(LostPet::class, Species::DOG, Gender::FEMALE, [1, 0.1, 0, 0]);
        $male = $this->postWithEmbedding(FoundPet::class, Species::DOG, Gender::MALE, [1, 0.2, 0, 0]);
        $this->postWithEmbedding(SeenPet::class, Species::CAT, Gender::MALE, [1, 0, 0, 0]);

        $this->fakeVision(true);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        $lookup = app(RunPhotoLookup::class)->execute($lookup);

        $this->assertSame([$female->petable_id, $male->petable_id], array_column($lookup->results, 'pet_id'));
    }

    public function test_photos_without_a_visible_animal_end_the_search_without_counting(): void
    {
        $user = User::factory()->create();
        $lookup = $this->lookupWithImage($user);

        $this->fakeVision(false);
        Embeddings::fake();

        $lookup = app(RunPhotoLookup::class)->execute($lookup);

        $this->assertSame(PhotoLookupStatus::NoPetVisible, $lookup->status);
        Embeddings::assertNothingGenerated();
        $this->assertSame(2, app(PhotoLookupQuota::class)->remaining($user));
    }

    public function test_a_provider_error_fails_the_search(): void
    {
        $lookup = $this->lookupWithImage(User::factory()->create());

        PetPhotoViewAgent::fake(fn () => throw new \RuntimeException('quota exceeded'));
        Embeddings::fake();

        $lookup = app(RunPhotoLookup::class)->execute($lookup);

        $this->assertSame(PhotoLookupStatus::Failed, $lookup->status);
    }

    public function test_results_show_the_public_photo_never_a_restricted_one(): void
    {
        $user = User::factory()->create();
        $post = LostPet::factory()->create();
        $restricted = $this->attachPhoto($post->petable, MediaVisibility::Staff);

        $lookup = PhotoLookup::factory()->for($user)->completed([
            ['kind' => 'lost', 'post_id' => $post->id, 'pet_id' => $post->petable_id, 'score' => 0.95],
        ])->create();

        $this->actingAs($user)
            ->get(route('photo-lookup.show', $lookup))
            ->assertOk()
            ->assertSee(route('pet.profile', $post->petable), false)
            ->assertDontSee(pathinfo($restricted->file_name, PATHINFO_FILENAME), false)
            ->assertDontSee(route('media.protected', ['media' => $restricted->id]), false);
    }

    public function test_the_results_page_links_back_to_the_post_the_photo_came_from(): void
    {
        $user = User::factory()->create();
        $withSource = PhotoLookup::factory()->for($user)->completed([])->create([
            'source_url' => 'https://www.facebook.com/groups/perros/posts/987/',
        ]);
        $withoutSource = PhotoLookup::factory()->for($user)->completed([])->create();
        $unsafe = PhotoLookup::factory()->for($user)->completed([])->create(['source_url' => 'javascript:alert(1)']);

        $this->actingAs($user)
            ->get(route('photo-lookup.show', $withSource))
            ->assertOk()
            ->assertSee('Foto tomada de')
            ->assertSee('href="https://www.facebook.com/groups/perros/posts/987/"', false)
            ->assertSee('facebook.com/groups/perros/posts/987');

        $this->actingAs($user)->get(route('photo-lookup.show', $withoutSource))->assertOk()->assertDontSee('Foto tomada de');
        $this->actingAs($user)->get(route('photo-lookup.show', $unsafe))->assertOk()->assertDontSee('Foto tomada de')->assertDontSee('javascript:alert(1)', false);
    }

    public function test_few_results_promise_to_keep_looking_and_show_what_is_left(): void
    {
        $user = User::factory()->create();
        $post = FoundPet::factory()->create();
        $public = $this->attachPhoto($post->petable, MediaVisibility::Everyone);

        $lookup = PhotoLookup::factory()->for($user)->completed([
            ['kind' => 'found', 'post_id' => $post->id, 'pet_id' => $post->petable_id, 'score' => 0.9],
        ])->create();

        $this->actingAs($user)
            ->get(route('photo-lookup.show', $lookup))
            ->assertOk()
            ->assertSee(pathinfo($public->file_name, PATHINFO_FILENAME), false)
            ->assertSee('Seguimos buscando')
            ->assertSee('notificaciones de tu cuenta')
            ->assertSee('Te queda 1 búsqueda por foto este mes')
            ->assertSee(route('photo-lookup.handoff', [$lookup, 'perdido']), false);
    }

    public function test_posts_closed_after_the_search_drop_out_of_the_results(): void
    {
        $user = User::factory()->create();
        $post = LostPet::factory()->create(['status' => PostStatus::REUNITED->value]);

        $lookup = PhotoLookup::factory()->for($user)->completed([
            ['kind' => 'lost', 'post_id' => $post->id, 'pet_id' => $post->petable_id, 'score' => 0.95],
        ])->create();

        $this->actingAs($user)
            ->get(route('photo-lookup.show', $lookup))
            ->assertOk()
            ->assertDontSee(route('pet.profile', $post->petable), false)
            ->assertSee('No encontramos coincidencias todavía');
    }

    public function test_someone_else_cannot_see_a_search_or_its_photos(): void
    {
        $lookup = $this->lookupWithImage(User::factory()->create());
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('photo-lookup.show', $lookup))->assertForbidden();
        $this->actingAs($stranger)->get(route('photo-lookup.image', [$lookup, 0]))->assertForbidden();
        $this->actingAs($stranger)->get(route('photo-lookup.handoff', [$lookup, 'perdido']))->assertForbidden();
    }

    public function test_the_owner_can_load_their_photos_and_poll_the_status(): void
    {
        $user = User::factory()->create();
        $lookup = $this->lookupWithImage($user);

        $this->actingAs($user)->get(route('photo-lookup.image', [$lookup, 0]))->assertOk();
        $this->actingAs($user)->get(route('photo-lookup.image', [$lookup, 5]))->assertNotFound();
        $this->actingAs($user)->getJson(route('photo-lookup.status', $lookup))->assertJson(['status' => 'queued', 'finished' => false]);
    }

    public function test_reporting_the_case_carries_the_photos_and_details_into_the_form(): void
    {
        $user = User::factory()->create();
        $lookup = $this->lookupWithImage($user, Species::DOG, Gender::MALE, 'Collar azul');

        $this->actingAs($user)
            ->get(route('photo-lookup.handoff', [$lookup, 'perdido']))
            ->assertRedirect(route('lost-dogs.create', ['busqueda' => $lookup->id]));

        $response = $this->actingAs($user)->get(route('lost-dogs.create', ['busqueda' => $lookup->id]));

        $response->assertOk()->assertSee('Collar azul');
        $staged = $response->viewData('stagedPhotos');
        $this->assertCount(1, $staged);

        $eventId = $response->viewData('eventId');
        Storage::disk('public')->assertExists('uploads/'.$eventId.'/'.$staged[0]['name']);
    }

    public function test_a_cat_search_opens_the_cat_found_form(): void
    {
        $user = User::factory()->create();
        $lookup = PhotoLookup::factory()->for($user)->completed()->create(['species' => Species::CAT]);

        $this->actingAs($user)
            ->get(route('photo-lookup.handoff', [$lookup, 'encontrado']))
            ->assertRedirect(route('found-cats.create', ['busqueda' => $lookup->id]));
    }

    public function test_the_form_ignores_a_search_of_another_user_or_species(): void
    {
        $owner = User::factory()->create();
        $lookup = $this->lookupWithImage($owner, Species::CAT);

        $this->actingAs(User::factory()->create())
            ->get(route('lost-cats.create', ['busqueda' => $lookup->id]))
            ->assertViewHas('stagedPhotos', []);

        $this->actingAs($owner)
            ->get(route('lost-dogs.create', ['busqueda' => $lookup->id]))
            ->assertViewHas('stagedPhotos', []);
    }

    public function test_the_admin_list_needs_the_system_permission(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.photo-lookups.index'))->assertForbidden();
    }

    public function test_staff_filter_few_results_and_notify_the_user(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');
        $searcher = User::factory()->create();
        $few = PhotoLookup::factory()->for($searcher)->completed()->create(['description' => 'pocas-coincidencias']);
        PhotoLookup::factory()->completed(array_fill(0, 3, ['kind' => 'lost', 'post_id' => 1, 'pet_id' => 1, 'score' => 0.9]))
            ->create(['description' => 'muchas-coincidencias']);

        $this->actingAs($admin)
            ->get(route('admin.photo-lookups.index', ['pocas' => 1]))
            ->assertOk()
            ->assertSee('pocas-coincidencias')
            ->assertDontSee('muchas-coincidencias');

        $this->actingAs($admin)
            ->post(route('admin.photo-lookups.notify', $few), ['message' => 'Mirá esta publicación'])
            ->assertRedirect();

        $this->assertNotNull($few->fresh()->notified_at);
        $notification = $searcher->notifications()->sole();
        $this->assertSame('Mirá esta publicación', $notification->data['body']);
        $this->assertSame(route('photo-lookup.show', $few), $notification->data['url']);
    }

    public function test_the_backfill_embeds_active_posts_with_enough_apoyos(): void
    {
        $supported = LostPet::factory()->create(['supports_count' => 3]);
        $this->attachPhoto($supported->petable, MediaVisibility::Everyone);
        $unsupported = FoundPet::factory()->create(['supports_count' => 0]);
        $this->attachPhoto($unsupported->petable, MediaVisibility::Everyone);
        $closed = SeenPet::factory()->create(['supports_count' => 5, 'status' => PostStatus::EXPIRED->value]);
        $this->attachPhoto($closed->petable, MediaVisibility::Everyone);

        $this->fakeVision(true);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        $this->artisan('app:backfill-photo-embeddings', ['--min-supports' => 2])->assertSuccessful();

        $this->assertSame([$supported->petable_id], PetPhotoEmbedding::query()->pluck('pet_id')->all());
    }

    public function test_the_backfill_dry_run_spends_nothing(): void
    {
        $post = LostPet::factory()->create(['supports_count' => 3]);
        $this->attachPhoto($post->petable, MediaVisibility::Everyone);

        Embeddings::fake();

        $this->artisan('app:backfill-photo-embeddings', ['--min-supports' => 1, '--dry-run' => true])
            ->expectsOutputToContain('LostPet #'.$post->id)
            ->assertSuccessful();

        Embeddings::assertNothingGenerated();
    }

    public function test_photos_are_purged_after_the_retention_period(): void
    {
        config(['biz.photo_lookup.retention_days' => 30]);
        $old = $this->lookupWithImage(User::factory()->create());
        $old->forceFill(['created_at' => now()->subDays(31)])->save();
        $recent = $this->lookupWithImage(User::factory()->create());

        $this->artisan('app:purge-photo-lookup-images')->assertSuccessful();

        Storage::disk(PhotoLookup::DISK)->assertMissing($old->images[0]);
        Storage::disk(PhotoLookup::DISK)->assertExists($recent->images[0]);
        $this->assertNotNull($old->fresh()->images_purged_at);
        $this->assertNull($recent->fresh()->images_purged_at);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(int $images = 1): array
    {
        return [
            'species' => 'D',
            'gender' => 'F',
            'description' => 'Collar rojo',
            'images' => array_map(fn (int $i): UploadedFile => UploadedFile::fake()->image("pet-{$i}.jpg", 40 + $i, 40), range(1, $images)),
        ];
    }

    private function lookupWithImage(User $user, Species $species = Species::DOG, Gender $gender = Gender::FEMALE, ?string $description = null): PhotoLookup
    {
        $lookup = PhotoLookup::factory()->for($user)->create([
            'species' => $species,
            'gender' => $gender,
            'description' => $description,
        ]);

        $path = PhotoLookup::directoryFor($lookup->id).'/photo_test.jpg';
        Storage::disk(PhotoLookup::DISK)->put($path, $this->createMinimalJpeg());
        $lookup->update(['images' => [$path]]);

        return $lookup;
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<int, float|int>  $vector
     * @param  array<string, mixed>  $attributes
     */
    private function postWithEmbedding(string $model, Species $species, Gender $gender, array $vector, array $attributes = []): LostPet|FoundPet|SeenPet
    {
        $pet = Pet::factory()->create(['species' => $species->value, 'gender' => $gender->value]);
        $post = $model::factory()->create(array_merge(['petable_id' => $pet->id, 'petable_type' => Pet::class], $attributes));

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

    private function fakeVision(bool $visible): void
    {
        PetPhotoViewAgent::fake(fn () => ['pet_visible' => $visible, 'view' => 'side', 'confidence' => 8]);
    }

    private function attachPhoto(Pet $pet, MediaVisibility $visibility): Media
    {
        $media = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->withCustomProperties([
                MediaClassification::KEY_CATEGORY => MediaCategory::PetPhoto->value,
                MediaClassification::KEY_VISIBILITY => $visibility->value,
            ])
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
