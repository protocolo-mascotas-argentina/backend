<?php

namespace Tests\Feature\Exchange;

use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Http\Controllers\Exchange\CasesController;
use App\Http\Controllers\Exchange\ChangesController;
use App\Http\Controllers\Exchange\DiscoveryController;
use App\Http\Middleware\AuthenticateExchangePartner;
use App\Http\Middleware\EnsureExchangeEnabled;
use App\Models\ExchangeChange;
use App\Models\ExchangePartner;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Exchange\ExchangeCases;
use App\Services\Exchange\ExchangeChangeRecorder;
use App\Services\Exchange\MeidamDocumentBuilder;
use App\Services\Media\MediaClassification;
use App\Services\Standards\MeidamDocumentValidator;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

#[CoversClass(DiscoveryController::class)]
#[CoversClass(CasesController::class)]
#[CoversClass(ChangesController::class)]
#[CoversClass(AuthenticateExchangePartner::class)]
#[CoversClass(EnsureExchangeEnabled::class)]
#[CoversClass(ExchangeCases::class)]
#[CoversClass(ExchangeChangeRecorder::class)]
#[CoversClass(MeidamDocumentBuilder::class)]
class ExchangeApiTest extends TestCase
{
    use DatabaseTransactions;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        config(['biz.exchange.enabled' => true, 'biz.exchange.publisher' => 'misionmascota.org', 'media-library.disk_name' => 'public']);

        $this->key = ExchangePartner::factory()->active()->create()->issueKey();
    }

    public function test_everything_is_invisible_while_the_exchange_is_off(): void
    {
        config(['biz.exchange.enabled' => false]);

        $this->get('/.well-known/meidam.json')->assertNotFound()->assertHeader('Content-Type', 'application/problem+json');
        $this->partner('/meidam/v1/cases')->assertNotFound()->assertJsonPath('type', 'urn:meidam-ar:problem:not-found');
    }

    public function test_the_discovery_file_says_who_we_are(): void
    {
        $this->get('/.well-known/meidam.json')
            ->assertOk()
            ->assertJsonPath('publisher', 'misionmascota.org')
            ->assertJsonPath('base_url', url('/meidam/v1'))
            ->assertJsonPath('protocol_versions', ['0.3.0'])
            ->assertJsonPath('meidam_versions', ['0.3.0'])
            ->assertJsonPath('limits.searches_per_day', 500)
            ->assertJsonPath('keys_url', route('developers.keys.index'));
    }

    public function test_a_key_is_required_and_must_be_valid(): void
    {
        $this->getJson('/meidam/v1/cases')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:meidam-ar:problem:unauthenticated');

        $this->withToken('1|nope')->getJson('/meidam/v1/cases')->assertUnauthorized();

        $user = User::factory()->create();
        $this->withToken($user->createToken('app')->plainTextToken)->getJson('/meidam/v1/cases')->assertUnauthorized();
    }

    public function test_paused_partners_and_missing_abilities_are_refused(): void
    {
        $searchOnly = ExchangePartner::factory()->active(['search'])->create();
        $this->withToken($searchOnly->issueKey())->getJson('/meidam/v1/cases')
            ->assertForbidden()
            ->assertJsonPath('detail', 'La clave no tiene el permiso cases:read.');

        $paused = ExchangePartner::factory()->active()->create();
        $key = $paused->issueKey();
        $paused->update(['status' => 'paused']);

        $this->withToken($key)->getJson('/meidam/v1/cases')->assertForbidden()->assertJsonPath('type', 'urn:meidam-ar:problem:forbidden');
    }

    public function test_cases_are_valid_documents_without_contact_or_exact_location(): void
    {
        $post = $this->sharedLost(['reward_optin' => true, 'reward_amount' => 50000, 'reserved_details' => 'secreto']);

        $response = $this->partner('/meidam/v1/cases')->assertOk();
        $document = $response->json('data.0');

        $this->assertSame([], app(MeidamDocumentValidator::class)->validate($document, '0.3.0'));
        $this->assertSame($post->petable->reference(), $document['lost_pet']['origin']['id']);
        $this->assertSame(route('pet.profile', $post->petable), $document['lost_pet']['origin']['url']);
        $this->assertSame('AR', $document['lost_pet']['location']['country']);
        $this->assertSame(-34.603, $document['lost_pet']['location']['lat']);
        $this->assertTrue($document['lost_pet']['reward_optin']);
        $this->assertArrayNotHasKey('coat_color_1', $document['pet'], 'A color outside the palette is left out.');

        $json = $response->getContent();

        foreach (['reward_amount', 'reserved_details', 'secreto', 'contact', 'phone', $post->location->number] as $leak) {
            $this->assertStringNotContainsString((string) $leak, $json);
        }
    }

    public function test_only_shareable_posts_are_listed(): void
    {
        $shared = $this->sharedLost();
        $optedOut = $this->sharedLost(['exchange_opted_out_at' => now()]);
        $imported = $this->sharedLost(['source' => Source::Instagram]);

        $ids = collect($this->partner('/meidam/v1/cases')->json('data'))->pluck('lost_pet.origin.id');

        $this->assertContains($shared->petable->reference(), $ids);
        $this->assertNotContains($optedOut->petable->reference(), $ids);
        $this->assertNotContains($imported->petable->reference(), $ids);
    }

    public function test_cases_filter_by_type_species_state_radius_and_ids(): void
    {
        $lost = $this->sharedLost();
        $found = $this->sharedPost(FoundPet::class, ['species' => 'C'], ['state' => 'Córdoba', 'lat' => -31.4167, 'lng' => -64.1833]);

        $origins = fn (string $query): array => collect($this->partner('/meidam/v1/cases?'.$query)->assertOk()->json('data'))
            ->map(fn (array $document): string => ($document['lost_pet'] ?? $document['found_pet'])['origin']['id'])
            ->all();

        $this->assertSame([$lost->petable->reference()], $origins('type=lost'));
        $this->assertSame([$found->petable->reference()], $origins('species=C'));
        $this->assertSame([$found->petable->reference()], $origins('state=C%C3%B3rdoba'));
        $this->assertSame([$lost->petable->reference()], $origins('lat=-34.60&lng=-58.38&radius_km=10'));
        $this->assertSame([$found->petable->reference()], $origins('ids='.rawurlencode($found->petable->reference())));
    }

    public function test_cases_page_with_a_cursor(): void
    {
        $older = $this->sharedLost();
        $newer = $this->sharedLost();

        $first = $this->partner('/meidam/v1/cases?limit=1')->assertOk();

        $this->assertSame($newer->petable->reference(), $first->json('data.0.lost_pet.origin.id'));
        $this->assertNotNull($first->json('next_cursor'));

        $second = $this->partner('/meidam/v1/cases?limit=1&cursor='.$first->json('next_cursor'))->assertOk();

        $this->assertSame($older->petable->reference(), $second->json('data.0.lost_pet.origin.id'));
    }

    public function test_bad_parameters_are_problems_not_redirects(): void
    {
        $this->partner('/meidam/v1/cases?radius_km=80&lat=-34&lng=-58')
            ->assertStatus(400)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:meidam-ar:problem:invalid-request')
            ->assertJsonPath('errors.radius_km.0', 'El radio admite hasta 50 km.');

        $this->partner('/meidam/v1/cases?cursor=garbage')->assertStatus(400)->assertJsonPath('type', 'urn:meidam-ar:problem:invalid-cursor');
        $this->partner('/meidam/v1/changes?cursor=garbage')->assertStatus(400)->assertJsonPath('type', 'urn:meidam-ar:problem:invalid-cursor');
    }

    public function test_one_case_by_its_origin_id(): void
    {
        $post = $this->sharedLost();

        $this->partner('/meidam/v1/cases/'.rawurlencode($post->petable->reference()))
            ->assertOk()
            ->assertJsonPath('meidam_version', '0.3.0')
            ->assertJsonPath('lost_pet.origin.id', $post->petable->reference());

        $this->partner('/meidam/v1/cases/MMN%20999999999')->assertNotFound()->assertJsonPath('type', 'urn:meidam-ar:problem:not-found');
        $this->partner('/meidam/v1/cases/whatever')->assertNotFound();
    }

    public function test_lost_and_found_accessory_details_never_reach_partners(): void
    {
        $accessories = ['collar' => 'Y', 'collar_color' => '#FF0000', 'collar_description' => 'De cuero', 'idtag' => 'Y', 'idtag_description' => 'Dice Toby'];
        $found = $this->sharedPost(FoundPet::class, $accessories);
        $seen = $this->sharedPost(SeenPet::class, $accessories);

        $foundPet = $this->partner('/meidam/v1/cases/'.rawurlencode($found->petable->reference()))->assertOk()->json('pet');
        $seenPet = $this->partner('/meidam/v1/cases/'.rawurlencode($seen->petable->reference()))->assertOk()->json('pet');

        $this->assertSame('Y', $foundPet['collar']);
        $this->assertSame('Y', $foundPet['idtag']);
        $this->assertArrayNotHasKey('collar_description', $foundPet);
        $this->assertArrayNotHasKey('idtag_description', $foundPet);
        $this->assertArrayNotHasKey('collar_color', $foundPet);

        $this->assertSame('De cuero', $seenPet['collar_description']);
        $this->assertSame('Dice Toby', $seenPet['idtag_description']);
    }

    public function test_free_text_reaches_partners_without_contact(): void
    {
        $post = $this->sharedPost(LostPet::class, ['description' => "Mancha blanca en el pecho.\nLlamar al 11 5555-1234 o escribir a familia@example.com"], [], ['storytelling' => 'Salió por el portón, avisar por wa.me/5491155551234']);

        $document = $this->partner('/meidam/v1/cases/'.rawurlencode($post->petable->reference()))->assertOk()->json();

        $this->assertSame("Mancha blanca en el pecho.\nLlamar al [contacto oculto] o escribir a [contacto oculto]", $document['pet']['description']);
        $this->assertSame('Salió por el portón, avisar por [contacto oculto]', $document['lost_pet']['storytelling']);
    }

    public function test_a_case_that_stopped_being_shared_is_gone(): void
    {
        $post = $this->sharedLost();
        $post->update(['exchange_opted_out_at' => now()]);

        $this->partner('/meidam/v1/cases/'.rawurlencode($post->petable->reference()))
            ->assertStatus(410)
            ->assertJsonPath('type', 'urn:meidam-ar:problem:gone');

        $this->partner('/meidam/v1/cases/'.rawurlencode($post->petable->reference()).'/media')->assertStatus(410);
    }

    public function test_media_carries_only_public_photos_of_the_animal(): void
    {
        $post = $this->sharedLost();
        $pet = $post->petable;
        $photo = $this->attachPhoto($pet);
        $poster = $this->attachPhoto($pet);
        $poster->setCustomProperty(MediaClassification::KEY_CATEGORY, MediaCategory::Poster->value);
        $poster->setCustomProperty(MediaClassification::KEY_VISIBILITY, MediaVisibility::Everyone->value);
        $poster->save();

        $photos = $this->partner('/meidam/v1/cases/'.rawurlencode($pet->reference()).'/media')->assertOk()->json('photos');

        $this->assertContains($photo->getUrl(), array_column($photos, 'url'));
        $this->assertNotContains($poster->getUrl(), array_column($photos, 'url'));
        $this->assertSame($photos, $this->partner('/meidam/v1/cases/'.rawurlencode($pet->reference()))->json('pet.photos'));
    }

    public function test_the_changes_feed_brings_upserts_then_deletes(): void
    {
        $post = $this->sharedLost();

        $first = $this->partner('/meidam/v1/changes')->assertOk();

        $this->assertSame('upsert', $first->json('changes.0.event'));
        $this->assertSame($post->petable->reference(), $first->json('changes.0.origin.id'));
        $this->assertSame([], app(MeidamDocumentValidator::class)->validate($first->json('changes.0.document'), '0.3.0'));

        $cursor = $first->json('next_cursor');

        $this->partner('/meidam/v1/changes?cursor='.$cursor)
            ->assertOk()
            ->assertJsonPath('changes', [])
            ->assertJsonPath('next_cursor', $cursor);

        $post->update(['exchange_opted_out_at' => now()]);

        $this->partner('/meidam/v1/changes?cursor='.$cursor)
            ->assertOk()
            ->assertJsonPath('changes.0.event', 'delete')
            ->assertJsonPath('changes.0.origin', [
                'publisher' => 'misionmascota.org',
                'id' => $post->petable->reference(),
                'url' => route('pet.profile', $post->petable),
            ])
            ->assertJsonMissingPath('changes.0.document');
    }

    public function test_a_case_keeps_a_single_row_in_the_feed(): void
    {
        $post = $this->sharedLost();
        $post->petable->update(['description' => 'Collar rojo.']);
        $post->update(['storytelling' => 'Salió por el portón.']);

        $this->assertSame(1, ExchangeChange::query()->where('origin_id', $post->petable->reference())->count());
        $this->assertCount(1, $this->partner('/meidam/v1/changes')->json('changes'));
    }

    public function test_cases_never_shared_leave_no_trace(): void
    {
        $post = $this->sharedLost(['exchange_opted_out_at' => now()]);
        $post->update(['storytelling' => 'Algo.']);
        $post->delete();

        $this->assertFalse(ExchangeChange::query()->where('origin_id', $post->petable->reference())->exists());
    }

    public function test_recording_never_caches_a_missing_post_on_the_pet(): void
    {
        $pet = Pet::factory()->create();
        LostPet::factory()->create(['petable_id' => $pet->id, 'petable_type' => Pet::class]);

        $this->assertNotNull($pet->lostPet, 'Saving the pet must not leave lostPet cached as null.');
    }

    public function test_nothing_is_recorded_while_the_exchange_is_off(): void
    {
        config(['biz.exchange.enabled' => false]);

        $post = $this->sharedLost();

        $this->assertFalse(ExchangeChange::query()->where('origin_id', $post->petable->reference())->exists());
    }

    public function test_the_backfill_seeds_posts_made_while_off(): void
    {
        config(['biz.exchange.enabled' => false]);
        $post = $this->sharedLost();

        $this->artisan('app:exchange-backfill')->assertFailed();

        config(['biz.exchange.enabled' => true]);

        $this->artisan('app:exchange-backfill')->assertSuccessful();

        $this->assertTrue(ExchangeChange::query()->where('origin_id', $post->petable->reference())->where('event', 'upsert')->exists());
    }

    public function test_every_call_is_logged_against_the_partner(): void
    {
        $this->partner('/meidam/v1/cases?type=lost')->assertOk();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'meidam',
            'causer_type' => (new ExchangePartner)->getMorphClass(),
            'description' => 'GET /meidam/v1/cases',
        ]);
    }

    public function test_the_per_minute_limit_answers_429_with_retry_after(): void
    {
        config(['biz.exchange.limits.per_minute' => 2]);
        $key = ExchangePartner::factory()->active()->create()->issueKey();

        $this->withToken($key)->getJson('/meidam/v1/cases')->assertOk();
        $this->withToken($key)->getJson('/meidam/v1/cases')->assertOk();

        $this->withToken($key)->getJson('/meidam/v1/cases')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('type', 'urn:meidam-ar:problem:rate-limited');
    }

    private function partner(string $uri): TestResponse
    {
        return $this->withToken($this->key)->getJson($uri);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function sharedLost(array $attributes = []): LostPet
    {
        return $this->sharedPost(LostPet::class, [], [], $attributes);
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<string, mixed>  $pet
     * @param  array<string, mixed>  $location
     * @param  array<string, mixed>  $attributes
     */
    private function sharedPost(string $model, array $pet = [], array $location = [], array $attributes = []): LostPet|FoundPet|SeenPet
    {
        $pet = Pet::factory()->create(['species' => 'D', 'gender' => 'M', 'size' => 3, ...$pet]);
        $location = Location::factory()->create(['lat' => -34.60321, 'lng' => -58.38157, 'number' => '4321', ...$location]);

        $post = $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ]);

        return $post->refresh();
    }

    private function attachPhoto(Pet $pet): Media
    {
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();

        return $pet->addMediaFromString($jpeg)->usingFileName('photo-'.uniqid().'.jpg')->toMediaCollection('photos');
    }
}
