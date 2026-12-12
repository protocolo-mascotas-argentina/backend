<?php

namespace Tests\Feature;

use App\Console\Commands\InstagramPublishPetCommand;
use App\Enums\InstagramPostStatus;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\InstagramPost;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Instagram\InstagramCaption;
use App\Services\Instagram\InstagramPetPublishing;
use App\Services\Instagram\InstagramPhotos;
use App\Services\Instagram\InstagramPublisher;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(InstagramPublishPetCommand::class)]
#[CoversClass(InstagramCaption::class)]
#[CoversClass(InstagramPhotos::class)]
#[CoversClass(InstagramPetPublishing::class)]
#[CoversClass(InstagramPublisher::class)]
class InstagramPublishPetCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        config([
            'media-library.disk_name' => 'public',
            'services.instagram_publishing.account_id' => '1784',
            'services.instagram_publishing.access_token' => 'token-abc',
            'services.instagram_publishing.graph_url' => 'https://graph.facebook.com',
            'services.instagram_publishing.graph_version' => 'v24.0',
            'biz.site_host' => 'misionmascota.org',
        ]);
    }

    public function test_lost_caption_reads_naturally_with_place_date_and_link(): void
    {
        $post = $this->lostPost();

        $caption = app(InstagramCaption::class)->build($post);

        $this->assertStringStartsWith('🔴🐶♂️ Buscamos a Toby. Se perdió el 3 de noviembre en Villa Luzuriaga, La Matanza, Buenos Aires.', $caption);
        $this->assertStringContainsString('Es un perro mestizo de porte mediano y pelo corto, de color negro y blanco. Tiene collar y chapita.', $caption);
        $this->assertStringContainsString('Si lo viste o sabés algo, buscá el caso '.$post->petable->reference().' en misionmascota.org (enlace en la bio).', $caption);
        $this->assertStringNotContainsString(route('pet.profile', $post->petable), $caption);
        $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', mb_substr($caption, 4));
        $this->assertStringContainsString('#perroperdido #mascotasperdidas #lamatanza #buenosaires #misionmascota', $caption);
    }

    public function test_lost_caption_keeps_the_collar_colour_private(): void
    {
        $post = $this->lostPost(petAttributes: ['collar_color' => '#FF0000', 'collar_description' => 'rojo con tachas']);

        $caption = app(InstagramCaption::class)->build($post);

        $this->assertStringContainsString('Tiene collar y chapita.', $caption);
        $this->assertStringNotContainsString('tachas', $caption);
    }

    public function test_found_caption_uses_the_feminine_and_never_names_the_animal(): void
    {
        $pet = Pet::factory()->create($this->petTraits(['gender' => 'F', 'name' => 'Luna', 'collar' => 'N', 'idtag' => 'N']));
        $post = FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $this->location()->id,
            'found_at' => '2026-11-03 10:00:00',
            'status' => PostStatus::ACTIVE->value,
        ]);

        $caption = app(InstagramCaption::class)->build($post->fresh());

        $this->assertStringStartsWith('🟢🐶♀️ ¿Conocés a esta perra? La encontraron el 3 de noviembre en Villa Luzuriaga, La Matanza, Buenos Aires y está a resguardo, esperando a su familia.', $caption);
        $this->assertStringContainsString('Es una perra mestiza', $caption);
        $this->assertStringContainsString('Si es tuya o conocés a su familia', $caption);
        $this->assertStringNotContainsString('Luna', $caption);
        $this->assertStringNotContainsString('Tiene ', $caption);
    }

    public function test_seen_caption_asks_who_knows_the_animal_and_points_to_the_sighter(): void
    {
        $pet = Pet::factory()->create($this->petTraits(['gender' => 'U']));
        $post = SeenPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => Contact::factory()->create(['instagram' => 'vecina.atenta'])->id,
            'location_id' => $this->location()->id,
            'seen_at' => '2026-11-03 10:00:00',
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 3,
            'instagram_mention_consented_at' => now(),
        ]);

        $caption = app(InstagramCaption::class)->build($post->fresh());

        $this->assertStringStartsWith('🔵🐶 ¿Conocés a este perro? Lo vieron el 3 de noviembre en Villa Luzuriaga', $caption, 'an unknown sex gets no emoji');
        $this->assertStringContainsString('Si es tuyo o conocés a su familia', $caption);
        $this->assertStringContainsString('También podés escribirle a quien lo vio en @vecina.atenta.', $caption);
        $this->assertStringContainsString('#perroavistado', $caption);
        $this->assertStringNotContainsString('Toby', $caption);
    }

    public function test_description_loses_phone_numbers(): void
    {
        $post = $this->lostPost(petAttributes: ['description' => 'Muy miedoso. Llamar al 11 5555-1234 por favor']);

        $caption = app(InstagramCaption::class)->build($post);

        $this->assertStringContainsString('Muy miedoso.', $caption);
        $this->assertStringNotContainsString('5555', $caption);
    }

    public function test_instagram_handle_is_mentioned_only_with_the_familys_consent(): void
    {
        $consented = $this->lostPost(postAttributes: ['privacy_level' => 3, 'instagram_mention_consented_at' => now()], instagram: '@familia.toby');
        $publicButSilent = $this->lostPost(postAttributes: ['privacy_level' => 1], instagram: 'familia.publica');
        $optedOut = $this->lostPost(postAttributes: ['instagram_mention_consented_at' => now(), 'instagram_opted_out_at' => now()], instagram: 'familia.fuera');

        $captions = app(InstagramCaption::class);

        $this->assertStringContainsString('También podés escribirle a su familia en @familia.toby.', $captions->build($consented));
        $this->assertStringNotContainsString('familia.publica', $captions->build($publicButSilent));
        $this->assertStringNotContainsString('familia.fuera', $captions->build($optedOut));
    }

    public function test_photos_are_framed_as_4_by_5_jpegs_on_the_public_disk(): void
    {
        $post = $this->lostPost();
        $this->attachPhoto($post->petable, 600, 800);

        $photos = app(InstagramPhotos::class);
        $urls = $photos->prepare($post->petable, $photos->sources($post));

        $this->assertCount(1, $urls);

        $files = Storage::disk('public')->files('instagram/'.$post->petable->id);
        $image = Image::decode(Storage::disk('public')->get($files[0]));

        $this->assertSame(1080, $image->width());
        $this->assertSame(1350, $image->height());
        $this->assertStringEndsWith('.jpg', (string) reset($urls));
    }

    public function test_posters_are_never_published(): void
    {
        $post = $this->lostPost();
        $this->attachPhoto($post->petable, 600, 800, 'posters');

        $this->artisan('app:instagram-publish-pet', ['reference' => $post->petable->reference(), '--dry-run' => true])
            ->expectsOutputToContain('no tiene ninguna foto pública del animal')
            ->assertFailed();
    }

    public function test_dry_run_prints_the_caption_and_publishes_nothing(): void
    {
        Http::fake();
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);

        $this->artisan('app:instagram-publish-pet', ['reference' => $post->petable->reference(), '--dry-run' => true])
            ->expectsOutputToContain('🔴🐶♂️ Buscamos a Toby.')
            ->expectsOutputToContain('1 photo(s) will be published:')
            ->expectsOutputToContain('Dry run: nothing was published.')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_unknown_reference_fails(): void
    {
        $this->artisan('app:instagram-publish-pet', ['reference' => 'MMN 999999'])
            ->expectsOutputToContain('No lost, found or seen post found')
            ->assertFailed();
    }

    public function test_closed_posts_need_force(): void
    {
        Http::fake();
        $post = $this->lostPost(postAttributes: ['status' => PostStatus::REUNITED->value]);
        $this->attachPhoto($post->petable);

        $this->artisan('app:instagram-publish-pet', ['reference' => $post->petable->reference()])
            ->expectsOutputToContain('El aviso no está activo.')
            ->assertFailed();

        $this->artisan('app:instagram-publish-pet', ['reference' => $post->petable->reference(), '--force' => true, '--dry-run' => true])
            ->assertSuccessful();
    }

    public function test_single_photo_is_published_and_logged(): void
    {
        Http::fake($this->graphResponses());
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);
        $reference = $post->petable->reference();

        $this->artisan('app:instagram-publish-pet', ['reference' => $reference])
            ->expectsConfirmation("Publish {$reference} to Instagram for real?", 'yes')
            ->expectsOutputToContain('media id media-99 (https://www.instagram.com/p/abc/)')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.facebook.com/v24.0/1784/media'
            && str_contains((string) $request['image_url'], '/storage/instagram/')
            && str_contains((string) $request['caption'], 'Buscamos a Toby.'));

        $record = InstagramPost::query()->sole();
        $this->assertTrue($record->pet->is($post->petable));
        $this->assertSame(InstagramPostStatus::Published, $record->status);
        $this->assertSame('media-99', $record->media_id);
        $this->assertSame('https://www.instagram.com/p/abc/', $record->permalink);
        $this->assertNull($record->user_id);
        $this->assertStringStartsWith('🔴🐶♂️ Buscamos a Toby.', $record->caption);
    }

    public function test_several_photos_are_published_as_a_carousel(): void
    {
        Http::fake($this->graphResponses());
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);
        $this->attachPhoto($post->petable);
        $reference = $post->petable->reference();

        $this->artisan('app:instagram-publish-pet', ['reference' => $reference])
            ->expectsConfirmation("Publish {$reference} to Instagram for real?", 'yes')
            ->assertSuccessful();

        Http::assertSentCount(8);
        Http::assertSent(fn (Request $request): bool => ($request['is_carousel_item'] ?? null) === 'true');
        Http::assertSent(fn (Request $request): bool => ($request['media_type'] ?? null) === 'CAROUSEL'
            && $request['children'] === 'container-7,container-7');
    }

    public function test_a_cat_post_gets_a_cat_face(): void
    {
        $post = $this->lostPost(petAttributes: ['species' => Species::CAT->value]);

        $this->assertStringStartsWith('🔴🐱♂️ Buscamos a Toby.', app(InstagramCaption::class)->build($post));
    }

    public function test_tag_goes_on_the_photo_and_collaborator_on_the_post(): void
    {
        Http::fake($this->graphResponses());
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);
        $reference = $post->petable->reference();

        $this->artisan('app:instagram-publish-pet', ['reference' => $reference, '--tag' => '@familia.toby', '--collaborator' => 'https://instagram.com/refugio.x'])
            ->expectsConfirmation("Publish {$reference} to Instagram for real?", 'yes')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/1784/media')
            && json_decode((string) $request['user_tags'], true) === [['username' => 'familia.toby', 'x' => 0.5, 'y' => 0.5]]
            && json_decode((string) $request['collaborators'], true) === ['refugio.x']);

        $record = InstagramPost::query()->sole();
        $this->assertSame('familia.toby', $record->photo_tag);
        $this->assertSame('refugio.x', $record->collaborator);
    }

    public function test_in_a_carousel_the_tag_goes_on_the_first_photo_and_the_collaborator_on_the_parent(): void
    {
        Http::fake($this->graphResponses());
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);
        $this->attachPhoto($post->petable);
        $reference = $post->petable->reference();

        $this->artisan('app:instagram-publish-pet', ['reference' => $reference, '--tag' => 'familia.toby', '--collaborator' => 'familia.toby'])
            ->expectsConfirmation("Publish {$reference} to Instagram for real?", 'yes')
            ->assertSuccessful();

        $mediaCalls = collect(Http::recorded())->map(fn (array $pair): Request => $pair[0])
            ->filter(fn (Request $request): bool => str_ends_with($request->url(), '/1784/media'))
            ->values();

        $this->assertCount(3, $mediaCalls);
        $this->assertNotNull($mediaCalls[0]['user_tags'] ?? null);
        $this->assertNull($mediaCalls[1]['user_tags'] ?? null);
        $this->assertNull($mediaCalls[0]['collaborators'] ?? null);
        $this->assertSame('CAROUSEL', $mediaCalls[2]['media_type']);
        $this->assertSame('["familia.toby"]', $mediaCalls[2]['collaborators']);
        $this->assertNull($mediaCalls[2]['user_tags'] ?? null);
    }

    public function test_an_already_published_case_needs_force(): void
    {
        Http::fake();
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);
        InstagramPost::factory()->create(['pet_id' => $post->petable->id]);

        $this->artisan('app:instagram-publish-pet', ['reference' => $post->petable->reference()])
            ->expectsOutputToContain('Este caso ya se publicó en Instagram')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_a_failed_attempt_does_not_block_trying_again(): void
    {
        Http::fake();
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);
        InstagramPost::factory()->failed()->create(['pet_id' => $post->petable->id]);

        $this->assertSame([], app(InstagramPetPublishing::class)->warnings($post));
    }

    public function test_a_rejected_publish_is_recorded_as_failed(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid image']], 400)]);
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);
        $reference = $post->petable->reference();

        $this->artisan('app:instagram-publish-pet', ['reference' => $reference])
            ->expectsConfirmation("Publish {$reference} to Instagram for real?", 'yes')
            ->expectsOutputToContain('Invalid image')
            ->assertFailed();

        $record = InstagramPost::query()->sole();
        $this->assertSame(InstagramPostStatus::Failed, $record->status);
        $this->assertStringContainsString('Invalid image', (string) $record->error);
    }

    public function test_declining_publishes_nothing(): void
    {
        Http::fake();
        $post = $this->lostPost();
        $this->attachPhoto($post->petable);
        $reference = $post->petable->reference();

        $this->artisan('app:instagram-publish-pet', ['reference' => $reference])
            ->expectsConfirmation("Publish {$reference} to Instagram for real?", 'no')
            ->expectsOutputToContain('Skipped publishing.')
            ->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(0, InstagramPost::query()->count());
    }

    /**
     * @param  array<string, mixed>  $petAttributes
     * @param  array<string, mixed>  $postAttributes
     */
    private function lostPost(array $petAttributes = [], array $postAttributes = [], ?string $instagram = null): LostPet
    {
        $pet = Pet::factory()->create($this->petTraits($petAttributes));

        $post = LostPet::factory()->create($postAttributes + [
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => Contact::factory()->create(['instagram' => $instagram])->id,
            'location_id' => $this->location()->id,
            'lost_at' => '2026-11-03 10:00:00',
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 3,
        ]);

        return $post->fresh();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function petTraits(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Toby',
            'species' => Species::DOG->value,
            'gender' => 'M',
            'breed' => 'Mestizo',
            'size' => 3,
            'coat_length' => 1,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => null,
            'collar' => 'Y',
            'idtag' => 'Y',
            'description' => '',
        ];
    }

    private function location(): Location
    {
        return Location::factory()->create(['zone' => 'Villa Luzuriaga', 'city' => 'La Matanza', 'state' => 'Buenos Aires']);
    }

    private function attachPhoto(Pet $pet, int $width = 400, int $height = 300, string $collection = 'photos'): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 120, 40));
        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();

        $pet->addMediaFromString($jpeg)->usingFileName('photo-'.uniqid().'.jpg')->toMediaCollection($collection);
    }

    /**
     * @return array<string, mixed>
     */
    private function graphResponses(): array
    {
        return [
            'graph.facebook.com/v24.0/1784/media_publish' => Http::response(['id' => 'media-99']),
            'graph.facebook.com/v24.0/1784/media' => Http::response(['id' => 'container-7']),
            'graph.facebook.com/v24.0/container-7*' => Http::response(['status_code' => 'FINISHED']),
            'graph.facebook.com/v24.0/media-99*' => Http::response(['permalink' => 'https://www.instagram.com/p/abc/']),
        ];
    }
}
