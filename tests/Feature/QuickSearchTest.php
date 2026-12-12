<?php

namespace Tests\Feature;

use App\Actions\GeoCodeAddressString;
use App\Actions\IndexPetSearchDocument;
use App\Actions\RunQuickSearch;
use App\Ai\Agents\PetAttributesAgent;
use App\Ai\Agents\QuickSearchParserAgent;
use App\Ai\Agents\SearchDocumentNormalizerAgent;
use App\Console\Commands\IndexPetSearchDocuments;
use App\Console\Commands\PurgeQuickSearches;
use App\Http\Controllers\Admin\QuickSearchesController;
use App\Http\Controllers\QuickSearchController;
use App\Jobs\IndexPetSearchDocumentJob;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPhotoEmbedding;
use App\Models\PetSearchDocument;
use App\Models\QuickSearch;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Services\QuickSearch\PiiRedactor;
use App\Services\QuickSearch\PlaceResolver;
use App\Services\QuickSearch\QueryParser;
use App\Services\QuickSearch\QuickSearchQuota;
use App\Services\QuickSearch\QuickSearchRanker;
use App\Services\QuickSearch\SearchDocumentBuilder;
use App\Services\QuickSearch\SearchIndexTriggers;
use App\Settings\QuickSearchSettings;
use App\Utils\Enums\CoatPattern;
use App\Utils\Enums\EarType;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\TailType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Tags\Tag;
use Tests\TestCase;

#[CoversClass(QuickSearchController::class)]
#[CoversClass(QuickSearchesController::class)]
#[CoversClass(RunQuickSearch::class)]
#[CoversClass(IndexPetSearchDocument::class)]
#[CoversClass(IndexPetSearchDocuments::class)]
#[CoversClass(PurgeQuickSearches::class)]
#[CoversClass(QuickSearchRanker::class)]
#[CoversClass(QueryParser::class)]
#[CoversClass(QuickSearchQuota::class)]
#[CoversClass(PlaceResolver::class)]
#[CoversClass(PiiRedactor::class)]
#[CoversClass(SearchDocumentBuilder::class)]
#[CoversClass(SearchIndexTriggers::class)]
class QuickSearchTest extends TestCase
{
    use DatabaseTransactions;

    private const CABALLITO = ['lat' => -34.6186, 'lng' => -58.4420];

    private const BLACK = '#000000';

    private const WHITE = '#FFFFFF';

    private int $embeddingCalls = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'biz.quick_search.enabled' => true,
            'biz.quick_search.daily_limit' => 3,
            'biz.quick_search.photo_monthly_limit' => 1,
            'biz.photo_similarity.embedding_model' => 'gemini-embedding-2',
            'biz.photo_similarity.embedding_dimensions' => 4,
            'media-library.disk_name' => 'public',
        ]);

        Storage::fake('public');
        Storage::fake(QuickSearch::DISK);
        Permission::findOrCreate('system');

        QuickSearchSettings::fake([
            'audience' => QuickSearchSettings::AUDIENCE_VERIFIED,
            'weightAttributes' => 40,
            'weightText' => 25,
            'weightDistance' => 20,
            'weightRecency' => 10,
            'weightPhoto' => 25,
            'weightAccessories' => 15,
        ]);

        $this->fakeEmbeddings();
        SearchDocumentNormalizerAgent::fake(fn (string $prompt): array => [
            'summary' => str_contains($prompt, 'collar rojo') ? 'Perra muy mansa con collar rojo.' : 'Animal manso.',
            'marks' => str_contains($prompt, 'collar rojo') ? ['collar rojo'] : [],
        ]);
        $this->fakeGeocoder();
    }

    public function test_an_active_post_is_written_out_as_a_search_document(): void
    {
        $post = $this->casePost(LostPet::class, ['gender' => 'F', 'size' => 2, 'coat_length' => 3, 'description' => 'Tiene collar rojo. Llamar al 11 5555-1234 o a dueña@mail.com'], [
            'reserved_details' => 'Microchip 999',
        ]);

        $document = PetSearchDocument::query()->where('pet_id', $post->petable_id)->firstOrFail();

        $this->assertSame('lost', $document->kind->value);
        $this->assertStringContainsString('Perra perdida.', $document->body);
        $this->assertStringContainsString('Hembra, raza mestizo', $document->body);
        $this->assertStringContainsString('porte pequeño, pelo largo', $document->body);
        $this->assertStringContainsString('Color de pelaje: negro, blanco.', $document->body);
        $this->assertStringContainsString('Señas: collar rojo', $document->body);
        $this->assertStringContainsString('Zona: Caballito', $document->body);
        $this->assertStringNotContainsString('5555', $document->body);
        $this->assertStringNotContainsString('Microchip', $document->body);
        $this->assertTrue($document->hasCurrentVector());
        $this->assertEqualsWithDelta(-34.6186, $document->lat, 0.0001);
    }

    public function test_the_document_names_looks_and_tags_the_way_people_write_them(): void
    {
        $post = $this->casePost(LostPet::class, [
            'eyes_color' => '#5A3C28',
            'eyes_color_2' => '#6495ED',
            'ear_type' => EarType::Erguidas,
            'coat_pattern' => CoatPattern::Bicolor,
            'tail_type' => TailType::Enroscada,
        ]);
        $pet = Pet::query()->findOrFail($post->petable_id);
        $pet->attachTag(Tag::findOrCreate('barbilla-blanca', 'marca'));
        app(IndexPetSearchDocument::class)->execute($pet->id);

        $body = PetSearchDocument::query()->where('pet_id', $pet->id)->value('body');

        $this->assertStringContainsString('ojos de distinto color (heterocromia, un ojo de cada color): marrón oscuro y azul cielo', $body);
        $this->assertStringContainsString('orejas erguidas (paradas, en punta)', $body);
        $this->assertStringContainsString('Pelaje bicolor', $body);
        $this->assertStringContainsString('cola enroscada', $body);
        $this->assertStringContainsString('barbilla blanca', $body);
        $this->assertStringNotContainsString('barbilla-blanca', $body);
    }

    public function test_marks_that_name_a_tag_or_a_look_lift_the_pets_that_have_them(): void
    {
        $user = User::factory()->create();
        $tag = Tag::findOrCreate('barbilla-blanca', 'marca');
        $this->fakeParser(['intent' => 'found', 'species' => 'D', 'marks' => ['barbilla blanca', 'orejas en punta', 'heterocromia']]);

        $plain = $this->casePost(LostPet::class);
        $marked = $this->casePost(LostPet::class, ['ear_type' => EarType::Erguidas, 'eyes_color' => '#5A3C28', 'eyes_color_2' => '#6495ED']);
        Pet::query()->findOrFail($marked->petable_id)->attachTag($tag);
        app(IndexPetSearchDocument::class)->execute($marked->petable_id);

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'encontré un perro con barbilla blanca, orejas en punta y heterocromia']);

        $search = QuickSearch::query()->sole();
        $this->assertSame([$marked->petable_id, $plain->petable_id], array_column($search->results, 'pet_id'));

        $this->actingAs($user)->get(route('quick-search.show', $search))
            ->assertSee('Barbilla blanca')
            ->assertSee('Orejas en punta')
            ->assertSee('Heterocromia');
    }

    public function test_a_matching_collar_or_id_tag_lifts_a_result_and_a_missing_one_never_excludes(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'found', 'species' => 'D', 'collar' => 'Y', 'collar_color' => '#FF0000', 'idtag' => 'Y']);

        $bare = $this->casePost(LostPet::class, ['collar' => null, 'idtag' => null]);
        $otherCollar = $this->casePost(LostPet::class, ['collar' => 'Y', 'collar_color' => '#0000FF', 'idtag' => null]);
        $wearing = $this->casePost(LostPet::class, ['collar' => 'Y', 'collar_color' => '#FF0000', 'idtag' => 'Y']);

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'encontré un perro con collar rojo y chapita']);

        $search = QuickSearch::query()->sole();
        $ids = array_column($search->results, 'pet_id');
        $this->assertSame($wearing->petable_id, $ids[0]);
        $this->assertEqualsCanonicalizing([$wearing->petable_id, $otherCollar->petable_id, $bare->petable_id], $ids);
        $this->assertTrue($search->parsedQuery()->collar);
        $this->assertSame('#FF0000', $search->parsedQuery()->collarColor);

        $html = $this->actingAs($user)->get(route('quick-search.show', $search))->assertOk()->getContent();
        preg_match('/data-quick-search-result="lost:'.$wearing->id.'".*?<\/li>/s', $html, $card);
        $this->assertStringContainsString('Con collar', $card[0] ?? '');
        $this->assertStringContainsString('Con chapita', $card[0] ?? '');
        $this->assertStringNotContainsString('Collar rojo', $card[0] ?? '');
    }

    public function test_a_sighting_names_the_collar_colour_it_matched(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'lost', 'species' => 'D', 'collar' => 'Y', 'collar_color' => '#FF0000']);

        $seen = $this->casePost(SeenPet::class, ['collar' => 'Y', 'collar_color' => '#FF0000']);

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'perdí mi perro con collar rojo']);

        $search = QuickSearch::query()->sole();
        $html = $this->actingAs($user)->get(route('quick-search.show', $search))->assertOk()->getContent();
        preg_match('/data-quick-search-result="seen:'.$seen->id.'".*?<\/li>/s', $html, $card);
        $this->assertSame(1, substr_count($card[0] ?? '', '>Collar rojo<'));
    }

    public function test_lost_and_found_accessory_details_are_never_indexed(): void
    {
        $tag = Tag::findOrCreate('pañuelo-rojo', 'accesorio');
        $post = $this->casePost(FoundPet::class, [
            'collar' => 'Y', 'collar_color' => '#FF0000', 'collar_description' => 'De cuero con tachas',
            'idtag' => 'Y', 'idtag_description' => 'Dice Toby',
        ]);
        $post->petable->attachTag($tag);
        app(IndexPetSearchDocument::class)->execute($post->petable_id);

        $body = PetSearchDocument::query()->where('pet_id', $post->petable_id)->value('body');

        $this->assertStringContainsString('Con collar, con chapita identificatoria', $body);
        $this->assertStringNotContainsString('rojo', $body);
        $this->assertStringNotContainsString('cuero', $body);
        $this->assertStringNotContainsString('toby', mb_strtolower($body));
    }

    public function test_sighting_accessory_descriptions_are_indexed_without_contact_details(): void
    {
        $post = $this->casePost(SeenPet::class, [
            'collar' => 'Y', 'collar_color' => '#FF0000', 'collar_description' => 'De cuero con tachas',
            'idtag' => 'Y', 'idtag_description' => 'Dice Toby y el 11 5555-1234',
        ]);

        $body = PetSearchDocument::query()->where('pet_id', $post->petable_id)->value('body');

        $this->assertStringContainsString('Con collar rojo, collar: de cuero con tachas', $body);
        $this->assertStringContainsString('chapita: dice toby y el [teléfono]', $body);
        $this->assertStringNotContainsString('5555', $body);
    }

    public function test_the_keyword_fallback_reads_collars_and_id_tags(): void
    {
        $parser = app(QueryParser::class);

        $this->assertTrue($parser->keywords('perro con collar y chapita')->collar);
        $this->assertTrue($parser->keywords('perro con collar y chapita')->idtag);
        $this->assertFalse($parser->keywords('perro sin collar')->collar);
        $this->assertFalse($parser->keywords('perro sin collar')->mentionsAccessories());
    }

    public function test_changing_a_pets_tags_queues_its_reindex(): void
    {
        Permission::findOrCreate('update pet tags');
        $editor = User::factory()->create();
        $editor->givePermissionTo('update pet tags');
        Tag::findOrCreate('barbilla-blanca', 'marca');
        $post = $this->casePost(LostPet::class);
        Queue::fake();

        $this->actingAs($editor)
            ->postJson(route('pet.tags.update', $post->petable_id), ['tags' => ['barbilla-blanca']])
            ->assertOk();

        Queue::assertPushed(IndexPetSearchDocumentJob::class, fn (IndexPetSearchDocumentJob $job): bool => $job->petId === $post->petable_id);
    }

    public function test_reindexing_unchanged_text_spends_nothing(): void
    {
        $post = $this->casePost(LostPet::class);
        $indexer = app(IndexPetSearchDocument::class);
        $indexer->execute($post->petable_id);

        $calls = $this->embeddingCalls;
        SearchDocumentNormalizerAgent::fake(fn () => throw new \RuntimeException('should not be called'));

        $indexer->execute($post->petable_id);

        $this->assertSame($calls, $this->embeddingCalls);
        $this->assertNotNull(PetSearchDocument::query()->where('pet_id', $post->petable_id)->value('vector'));
    }

    public function test_a_provider_failure_keeps_the_document_without_a_vector(): void
    {
        Embeddings::fake(fn () => throw new \RuntimeException('quota'));

        $post = $this->casePost(FoundPet::class);
        $document = app(IndexPetSearchDocument::class)->execute($post->petable_id);

        $this->assertNotNull($document);
        $this->assertNull($document->vector);
        $this->assertFalse($document->hasCurrentVector());
    }

    public function test_closed_and_long_expired_posts_leave_the_index(): void
    {
        $reunited = $this->casePost(LostPet::class);
        $recentlyExpired = $this->casePost(LostPet::class, [], ['status' => PostStatus::EXPIRED->value, 'expires_at' => now()->subDays(10)]);
        $longExpired = $this->casePost(LostPet::class, [], ['status' => PostStatus::EXPIRED->value, 'expires_at' => now()->subDays(120)]);

        $reunited->update(['status' => PostStatus::REUNITED->value]);

        $this->assertFalse(PetSearchDocument::query()->where('pet_id', $reunited->petable_id)->exists());
        $this->assertTrue(PetSearchDocument::query()->where('pet_id', $recentlyExpired->petable_id)->exists());
        $this->assertFalse(PetSearchDocument::query()->where('pet_id', $longExpired->petable_id)->exists());
    }

    public function test_saving_a_post_queues_its_reindex_only_when_enabled(): void
    {
        Queue::fake();
        $post = $this->casePost(SeenPet::class);

        Queue::assertPushed(IndexPetSearchDocumentJob::class, fn (IndexPetSearchDocumentJob $job): bool => $job->petId === $post->petable_id);

        Queue::fake();
        config(['biz.quick_search.enabled' => false]);
        $post->update(['additional_notes' => 'Cambio']);

        Queue::assertNotPushed(IndexPetSearchDocumentJob::class);
    }

    public function test_the_nightly_rebuild_indexes_searchable_posts_and_drops_stale_documents(): void
    {
        config(['biz.quick_search.enabled' => false]);
        $active = $this->casePost(LostPet::class);
        $closed = $this->casePost(FoundPet::class, [], ['status' => PostStatus::REUNITED->value]);
        PetSearchDocument::create([
            'pet_id' => $closed->petable_id, 'kind' => 'found', 'post_id' => $closed->id, 'status' => 'A',
            'body' => 'viejo', 'body_hash' => 'x',
        ]);
        config(['biz.quick_search.enabled' => true]);

        $this->artisan('app:index-pet-search-documents')->assertSuccessful();

        $this->assertTrue(PetSearchDocument::query()->where('pet_id', $active->petable_id)->exists());
        $this->assertFalse(PetSearchDocument::query()->where('pet_id', $closed->petable_id)->exists());
    }

    public function test_the_page_is_hidden_while_the_feature_is_off(): void
    {
        config(['biz.quick_search.enabled' => false]);

        $this->get(route('quick-search.create'))->assertNotFound();
        $this->actingAs($this->admin())->get(route('quick-search.create'))->assertNotFound();
    }

    public function test_a_staff_only_beta_hides_the_page_from_everyone_else(): void
    {
        QuickSearchSettings::fake(['audience' => QuickSearchSettings::AUDIENCE_STAFF]);

        $this->get(route('quick-search.create'))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('quick-search.create'))->assertNotFound();
        $this->actingAs($this->admin())->get(route('quick-search.create'))->assertOk()->assertSee('Buscador');
    }

    public function test_a_guest_types_and_is_sent_to_log_in_with_the_text_kept(): void
    {
        $this->get(route('quick-search.create'))
            ->assertOk()
            ->assertSee(route('quick-search.draft'), false)
            ->assertDontSee('name="photo"', false);

        $this->post(route('quick-search.draft'), ['q' => 'perdí mi perra negra en Caballito'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('quick_search.draft', 'perdí mi perra negra en Caballito')
            ->assertSessionHas('url.intended', route('quick-search.create'));

        $this->actingAs(User::factory()->create())
            ->withSession(['quick_search.draft' => 'perdí mi perra negra en Caballito'])
            ->get(route('quick-search.create'))
            ->assertOk()
            ->assertSee('data-quick-search-draft', false)
            ->assertSee('perdí mi perra negra en Caballito');
    }

    public function test_the_menu_links_the_buscador_only_when_the_beta_is_open_and_renames_the_old_one(): void
    {
        $this->get(route('home.full'))
            ->assertOk()
            ->assertSee('href="'.route('quick-search.create').'"', false)
            ->assertSee('Filtros');

        QuickSearchSettings::fake(['audience' => QuickSearchSettings::AUDIENCE_STAFF]);

        $this->get(route('home.full'))
            ->assertOk()
            ->assertDontSee('href="'.route('quick-search.create').'"', false)
            ->assertSee('Filtros');
    }

    public function test_the_page_says_it_only_searches_this_site(): void
    {
        $this->get(route('quick-search.create'))
            ->assertOk()
            ->assertSee('data-quick-search-scope', false)
            ->assertSee('Buscamos solo entre las publicaciones de Misión Mascota');
    }

    public function test_an_unverified_account_cannot_search(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('quick-search.store'), ['q' => 'perdí mi perra negra'])
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, QuickSearch::query()->count());
    }

    public function test_a_lost_pet_search_ranks_the_closest_matching_found_and_seen_posts(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'lost', 'species' => 'D', 'gender' => 'F', 'coat_colors' => [self::BLACK], 'place' => 'Caballito, CABA', 'marks' => ['collar rojo']]);

        $best = $this->casePost(FoundPet::class, ['gender' => 'F', 'description' => 'Tiene collar rojo'], [], self::CABALLITO);
        $farther = $this->casePost(SeenPet::class, ['gender' => 'F', 'coat_color_1' => self::WHITE, 'coat_color_2' => self::WHITE], [], ['lat' => -34.635, 'lng' => -58.455]);
        $tooFar = $this->casePost(FoundPet::class, ['gender' => 'F'], [], ['lat' => -32.95, 'lng' => -60.66]);
        $lost = $this->casePost(LostPet::class, ['gender' => 'F'], [], self::CABALLITO);
        $cat = $this->casePost(FoundPet::class, ['species' => 'C', 'gender' => 'F'], [], self::CABALLITO);
        $own = $this->casePost(FoundPet::class, ['gender' => 'F'], ['user_id' => $user->id], self::CABALLITO);

        $response = $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'Perdí mi perra negra con collar rojo en Caballito, llamame al 11 4444-5555']);

        $search = QuickSearch::query()->sole();
        $response->assertRedirect(route('quick-search.show', $search));

        $this->assertTrue($search->charged);
        $this->assertFalse($search->fallback);
        $this->assertStringNotContainsString('4444', $search->query);
        $this->assertSame(-34.62, $search->center_lat);
        $this->assertSame([$best->petable_id, $farther->petable_id], array_column($search->results, 'pet_id'));

        $this->actingAs($user)->get(route('quick-search.show', $search))
            ->assertOk()
            ->assertSee('data-quick-search-result="found:'.$best->id.'"', false)
            ->assertDontSee('data-quick-search-result="found:'.$tooFar->id.'"', false)
            ->assertDontSee('data-quick-search-result="lost:'.$lost->id.'"', false)
            ->assertDontSee('data-quick-search-result="found:'.$cat->id.'"', false)
            ->assertDontSee('data-quick-search-result="found:'.$own->id.'"', false)
            ->assertSee('Color negro')
            ->assertSee('Collar rojo')
            ->assertSee('Entendimos:')
            ->assertSee('data-quick-search-scope', false)
            ->assertSee('Te quedan 2 búsquedas hoy');
    }

    public function test_a_place_the_user_never_wrote_is_ignored_and_the_whole_country_is_searched(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'lost', 'species' => 'D', 'place' => 'Mendoza, Argentina']);
        $this->mock(GeoCodeAddressString::class)->shouldNotReceive('execute');
        $near = $this->casePost(FoundPet::class, [], [], self::CABALLITO);
        $far = $this->casePost(FoundPet::class, [], [], ['lat' => -32.89, 'lng' => -68.83]);

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'perdí mi perro negro con collar']);

        $search = QuickSearch::query()->sole();
        $this->assertNull($search->parsed['place']);
        $this->assertNull($search->center_lat);
        $this->assertNull($search->radius_km);
        $this->assertEqualsCanonicalizing([$near->petable_id, $far->petable_id], array_column($search->results, 'pet_id'));

        $this->actingAs($user)->get(route('quick-search.show', $search))
            ->assertSee('data-quick-search-no-place', false)
            ->assertSee('buscamos en todo el país, sin filtrar por distancia');
    }

    public function test_only_places_the_user_wrote_survive_the_parse(): void
    {
        $parser = app(QueryParser::class);

        $this->fakeParser(['place' => 'Ciudad Autónoma de Buenos Aires']);
        $this->assertSame('Ciudad Autónoma de Buenos Aires', $parser->parse('perdí mi gata en CABA')->parsed->place);

        $this->fakeParser(['place' => 'Lanús, Buenos Aires']);
        $this->assertSame('Lanús, Buenos Aires', $parser->parse('encontré un perro en Lanus oeste')->parsed->place);

        $this->fakeParser(['place' => 'desconocido']);
        $this->assertNull($parser->parse('perdí mi perro desconocido')->parsed->place);

        $this->fakeParser(['place' => 'Argentina']);
        $this->assertNull($parser->parse('perdí mi perro en argentina')->parsed->place);
    }

    public function test_refining_the_results_never_runs_the_parser_again(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'lost', 'species' => 'D', 'place' => 'Caballito, CABA']);
        $found = $this->casePost(FoundPet::class, [], [], self::CABALLITO);
        $lost = $this->casePost(LostPet::class, [], [], self::CABALLITO);
        $far = $this->casePost(FoundPet::class, [], [], ['lat' => -34.75, 'lng' => -58.60]);

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'perdí mi perro en Caballito']);
        $search = QuickSearch::query()->sole();

        QuickSearchParserAgent::fake(fn () => throw new \RuntimeException('should not be called'));

        $this->actingAs($user)->get(route('quick-search.show', [$search, 'tipos' => ['lost']]))
            ->assertOk()
            ->assertSee('data-quick-search-result="lost:'.$lost->id.'"', false)
            ->assertDontSee('data-quick-search-result="found:'.$found->id.'"', false);

        $this->actingAs($user)->get(route('quick-search.show', $search))
            ->assertDontSee('data-quick-search-result="found:'.$far->id.'"', false);

        $this->actingAs($user)->get(route('quick-search.show', [$search, 'radio' => 60]))
            ->assertSee('data-quick-search-result="found:'.$far->id.'"', false);

        $this->assertSame(1, QuickSearch::query()->where('charged', true)->count());
    }

    public function test_a_lost_pet_search_with_a_date_skips_found_posts_from_before_the_loss(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'lost', 'species' => 'D', 'event_date' => now()->subDays(5)->format('Y-m-d')]);
        $after = $this->casePost(FoundPet::class, [], ['found_at' => now()->subDays(3)]);
        $before = $this->casePost(FoundPet::class, [], ['found_at' => now()->subDays(20)]);

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'perdí mi perro hace 5 días']);

        $ids = array_column(QuickSearch::query()->sole()->results, 'pet_id');
        $this->assertContains($after->petable_id, $ids);
        $this->assertNotContains($before->petable_id, $ids);
    }

    public function test_the_daily_allowance_counts_only_fresh_parses(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'lost', 'species' => 'D']);

        foreach (['perdí mi perro uno', 'perdí mi perro dos', 'perdí mi perro tres'] as $text) {
            $this->actingAs($user)->post(route('quick-search.store'), ['q' => $text])->assertRedirect();
        }

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'perdí mi perro cuatro'])
            ->assertRedirect(route('quick-search.create'))
            ->assertSessionHasErrors('q');

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'Perdí mi perro UNO'])
            ->assertRedirect();

        $this->assertSame(4, QuickSearch::query()->count());
        $this->assertSame(3, QuickSearch::query()->where('charged', true)->count());
    }

    public function test_staff_are_never_limited(): void
    {
        $admin = $this->admin();
        QuickSearch::factory()->count(5)->for($admin)->create(['charged' => true]);

        $this->assertTrue(app(QuickSearchQuota::class)->allows($admin, 'nuevo texto'));
    }

    public function test_a_parser_failure_falls_back_to_keywords_and_is_free(): void
    {
        $user = User::factory()->create();
        QuickSearchParserAgent::fake(fn () => throw new \RuntimeException('timeout'));
        $dog = $this->casePost(FoundPet::class, ['gender' => 'F']);
        $cat = $this->casePost(FoundPet::class, ['species' => 'C']);

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'se me perdió mi perrita']);

        $search = QuickSearch::query()->sole();
        $this->assertTrue($search->fallback);
        $this->assertFalse($search->charged);
        $this->assertEquals(['intent' => 'lost', 'species' => 'D', 'gender' => 'F'], array_intersect_key($search->parsed, array_flip(['intent', 'species', 'gender'])));
        $this->assertContains($dog->petable_id, array_column($search->results, 'pet_id'));
        $this->assertNotContains($cat->petable_id, array_column($search->results, 'pet_id'));

        $this->actingAs($user)->get(route('quick-search.show', $search))->assertSee('data-quick-search-fallback', false);
    }

    public function test_a_photo_completes_traits_and_flags_lookalike_posts(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'found', 'species' => 'D']);
        PetAttributesAgent::fake(fn () => [
            'size' => 3, 'size_confidence' => 8, 'coat_length' => 1, 'coat_length_confidence' => 8,
            'coat_colors' => ['#010101'], 'coat_colors_confidence' => 9,
        ]);
        $lookalike = $this->casePost(LostPet::class, ['size' => 3]);
        PetPhotoEmbedding::create([
            'media_id' => random_int(100000, 999999), 'pet_id' => $lookalike->petable_id, 'pet_visible' => true,
            'model' => 'gemini-embedding-2', 'dimensions' => 4, 'vector' => VectorCodec::encode([0, 0, 1, 0]),
        ]);

        $this->actingAs($user)->post(route('quick-search.store'), [
            'q' => 'encontré este perro',
            'photo' => UploadedFile::fake()->image('perro.jpg', 60, 60),
        ]);

        $search = QuickSearch::query()->sole();
        $this->assertEquals(['size' => 3, 'coat_length' => 1, 'coat_colors' => [self::BLACK]], $search->image_attributes);
        $this->assertNotNull($search->image_vector);
        Storage::disk(QuickSearch::DISK)->assertExists($search->image_path);

        $this->actingAs($user)->get(route('quick-search.show', $search))
            ->assertSee('Parecido en foto')
            ->assertSee('porte mediano');

        $this->actingAs($user)->post(route('quick-search.store'), [
            'q' => 'encontré otro perro',
            'photo' => UploadedFile::fake()->image('perro.jpg', 60, 60),
        ])->assertSessionHasErrors('photo');
    }

    public function test_result_cards_show_legacy_uploaded_photos(): void
    {
        Storage::fake(config('filesystems.default'));
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'found', 'species' => 'D']);
        $legacy = $this->casePost(LostPet::class);
        Storage::put('public/uploads/'.$legacy->token.'/thumb.jpg', 'jpg');

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'encontré un perro']);

        $this->actingAs($user)->get(route('quick-search.show', QuickSearch::query()->sole()))
            ->assertOk()
            ->assertSee('storage/uploads/'.$legacy->token.'/thumb.jpg', false);
    }

    public function test_a_search_belongs_to_its_owner_and_staff(): void
    {
        $search = QuickSearch::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('quick-search.show', $search))->assertForbidden();
        $this->actingAs($this->admin())->get(route('quick-search.show', $search))->assertOk();
    }

    public function test_the_owner_rates_results(): void
    {
        $search = QuickSearch::factory()->create();

        $this->actingAs($search->user)
            ->postJson(route('quick-search.rate', $search), ['kind' => 'found', 'post_id' => 12, 'useful' => false])
            ->assertOk();

        $this->assertSame(-1, $search->fresh()->feedbackFor('found:12'));

        $this->actingAs(User::factory()->create())
            ->postJson(route('quick-search.rate', $search), ['kind' => 'found', 'post_id' => 12, 'useful' => true])
            ->assertForbidden();
    }

    public function test_refine_with_filters_opens_the_advanced_search_prefilled(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'lost', 'species' => 'D', 'gender' => 'F', 'size' => 2, 'coat_colors' => [self::BLACK], 'place' => 'Caballito, CABA', 'event_date' => '2026-11-10']);

        $this->actingAs($user)->post(route('quick-search.store'), ['q' => 'perdí mi perra negra chiquita en Caballito']);

        $html = $this->actingAs($user)->get(route('quick-search.show', QuickSearch::query()->sole()))->getContent();
        preg_match('/href="([^"]+)"[^>]*>Refinar con filtros/', $html, $match);
        parse_str((string) parse_url(html_entity_decode($match[1] ?? ''), PHP_URL_QUERY), $query);

        $this->assertSame('found', $query['condition']);
        $this->assertSame('F', $query['gender']);
        $this->assertSame('2', $query['size']);
        $this->assertSame(self::BLACK, $query['coat_color_1']);
        $this->assertSame('10', $query['day']);
        $this->assertArrayHasKey('radius', $query);
    }

    public function test_retention_purges_photos_first_and_searches_later(): void
    {
        $recent = QuickSearch::factory()->create(['image_path' => 'quick-searches/1/a.jpg']);
        $oldPhoto = QuickSearch::factory()->create(['image_path' => 'quick-searches/2/a.jpg']);
        $oldPhoto->forceFill(['created_at' => now()->subDays(8)])->save();
        $ancient = QuickSearch::factory()->create();
        $ancient->forceFill(['created_at' => now()->subDays(91)])->save();
        Storage::disk(QuickSearch::DISK)->put(QuickSearch::directoryFor($oldPhoto->id).'/a.jpg', 'x');

        $this->artisan('app:purge-quick-searches')->assertSuccessful();

        $this->assertNull($recent->fresh()->image_purged_at);
        $this->assertNotNull($oldPhoto->fresh()->image_purged_at);
        Storage::disk(QuickSearch::DISK)->assertMissing(QuickSearch::directoryFor($oldPhoto->id).'/a.jpg');
        $this->assertNull($ancient->fresh());
    }

    public function test_staff_review_searches_and_tune_the_weights(): void
    {
        $search = QuickSearch::factory()->create(['query' => 'perdí mi gata', 'parsed' => ['species' => 'C']]);
        $admin = $this->admin();

        $this->actingAs(User::factory()->create())->get(route('admin.quick-searches.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.quick-searches.index'))->assertOk()->assertSee('perdí mi gata');
        $this->actingAs($admin)->get(route('admin.quick-searches.show', $search))->assertOk()->assertSee('&quot;species&quot;: &quot;C&quot;', false);

        $this->actingAs($admin)->put(route('admin.quick-searches.settings'), [
            'audience' => 'staff', 'weight_attributes' => 50, 'weight_text' => 20, 'weight_distance' => 20, 'weight_recency' => 5, 'weight_photo' => 30, 'weight_accessories' => 10,
        ])->assertRedirect(route('admin.quick-searches.index'));

        $settings = app(QuickSearchSettings::class);
        $this->assertSame('staff', $settings->audience);
        $this->assertSame(50, $settings->weightAttributes);
        $this->assertSame(10, $settings->weightAccessories);
    }

    public function test_contact_details_are_redacted(): void
    {
        $redactor = new PiiRedactor;

        $this->assertSame(
            'Escribime a [email] o al [teléfono]. Vivo en Rivadavia [número], perdí 2 gatos hace 3 días',
            $redactor->redact('Escribime a ana.p@gmail.com o al +54 9 11 5555-1234. Vivo en Rivadavia 4500, perdí 2 gatos hace 3 días')
        );
        $this->assertSame('Caballito, CABA', $redactor->place('Caballito, CABA 1405'));
    }

    public function test_public_text_hides_every_way_to_reach_someone(): void
    {
        $redactor = new PiiRedactor;

        $this->assertSame(
            "Collar rojo, muy mimoso.\nLlamar al [contacto oculto], al [contacto oculto] o al [contacto oculto].",
            $redactor->hideContact("Collar rojo, muy mimoso.\nLlamar al 11 5555-1234, al +54 9 11 5555 1234 o al 11-5555-1234.")
        );
        $this->assertSame(
            'Escribir a [contacto oculto], [contacto oculto] o [contacto oculto] y ver [contacto oculto]',
            $redactor->hideContact('Escribir a ana.p@gmail.com, @familia.perez o wa.me/5491155551234 y ver https://instagram.com/p/abc')
        );
        $this->assertSame(
            'Se perdió el 2026-11-20 (20-11-2026) en Rivadavia 4500, pesa 12 kg, 3 años',
            $redactor->hideContact('Se perdió el 2026-11-20 (20-11-2026) en Rivadavia 4500, pesa 12 kg, 3 años')
        );
    }

    public function test_the_radius_follows_the_geocoded_area_and_shrinks_for_cats(): void
    {
        $resolver = app(PlaceResolver::class);
        $barrio = ['northeast' => ['lat' => -34.60, 'lng' => -58.42], 'southwest' => ['lat' => -34.63, 'lng' => -58.46]];
        $province = ['northeast' => ['lat' => -33.0, 'lng' => -56.0], 'southwest' => ['lat' => -41.0, 'lng' => -63.0]];

        $dog = $resolver->radiusFor($barrio, 'D');

        $this->assertGreaterThan(2.0, $dog);
        $this->assertLessThan(5.0, $dog);
        $this->assertLessThan($dog, $resolver->radiusFor($barrio, 'C') + 0.01);
        $this->assertSame(PlaceResolver::MAX_RADIUS_KM, $resolver->radiusFor($province, 'D'));
        $this->assertSame(PlaceResolver::DEFAULT_RADIUS_KM, $resolver->radiusFor(null, 'D'));
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<string, mixed>  $pet
     * @param  array<string, mixed>  $post
     * @param  array{lat: float, lng: float}  $where
     */
    private function casePost(string $model, array $pet = [], array $post = [], array $where = self::CABALLITO): LostPet|FoundPet|SeenPet
    {
        $petModel = Pet::factory()->create(array_merge([
            'species' => 'D',
            'gender' => 'M',
            'size' => 2,
            'coat_length' => 1,
            'coat_color_1' => self::BLACK,
            'coat_color_2' => self::WHITE,
            'coat_color_3' => self::WHITE,
            'breed' => 'Mestizo',
            'description' => 'Manso.',
            'collar' => null,
        ], $pet));

        $location = Location::factory()->create(['lat' => $where['lat'], 'lng' => $where['lng'], 'zone' => 'Caballito', 'city' => 'CABA']);
        $dateColumn = (new $model)->occurredAtColumn();

        $created = $model::factory()->create(array_merge([
            'petable_id' => $petModel->id,
            'petable_type' => Pet::class,
            'species' => $petModel->species,
            'gender' => $petModel->gender,
            'location_id' => $location->id,
            $dateColumn => now()->subDays(2),
            'status' => PostStatus::ACTIVE->value,
        ], $post));

        app(IndexPetSearchDocument::class)->execute($petModel->id);

        return $created;
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function fakeParser(array $fields): void
    {
        QuickSearchParserAgent::fake(fn () => array_merge([
            'intent' => 'unknown', 'species' => 'unknown', 'gender' => 'unknown', 'size' => 0, 'coat_length' => -1,
            'coat_colors' => [], 'breed' => '', 'place' => '', 'event_date' => '', 'marks' => [],
        ], $fields));
    }

    /**
     * Texts mentioning a red collar point one way, every other text another,
     * and images a third, so text and photo similarity can be steered.
     */
    private function fakeEmbeddings(): void
    {
        Embeddings::fake(function (EmbeddingsPrompt $prompt): array {
            $this->embeddingCalls++;

            return array_map(fn ($input): array => match (true) {
                ! is_string($input) => [0, 0, 1, 0],
                str_contains(mb_strtolower($input), 'collar rojo') => [1, 0.2, 0, 0],
                default => [0.2, 1, 0, 0],
            }, $prompt->inputs);
        });
    }

    private function fakeGeocoder(): void
    {
        $this->mock(GeoCodeAddressString::class, function ($mock): void {
            $mock->shouldReceive('execute')->andReturnUsing(fn (string $address): array => str_contains($address, 'Caballito')
                ? [
                    'lat' => self::CABALLITO['lat'],
                    'lng' => self::CABALLITO['lng'],
                    'accuracy' => 'APPROXIMATE',
                    'formatted_address' => 'Caballito, CABA, Argentina',
                    'viewport' => (object) [
                        'northeast' => (object) ['lat' => -34.60, 'lng' => -58.42],
                        'southwest' => (object) ['lat' => -34.63, 'lng' => -58.46],
                    ],
                ]
                : ['lat' => 0, 'lng' => 0, 'accuracy' => 'result_not_found']);
        });
    }
}
