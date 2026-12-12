<?php

namespace Tests\Feature;

use App\Actions\GeoCodeAddressString;
use App\Actions\IndexPetSearchDocument;
use App\Ai\Agents\PetAttributesAgent;
use App\Ai\Agents\QuickSearchParserAgent;
use App\Ai\Agents\SearchDocumentNormalizerAgent;
use App\Http\Controllers\API\V1\ExtensionPostAnalysisController;
use App\Jobs\RunPhotoLookupJob;
use App\Models\LostPet;
use App\Models\PhotoLookup;
use App\Models\QuickSearch;
use App\Models\User;
use App\Services\Extension\ExtensionAllowance;
use App\Services\PhotoLookup\ExtensionTokens;
use App\Services\QuickSearch\QuickSearchQuota;
use App\Services\QuickSearch\StartQuickSearch;
use App\Services\SocialPosts\AnalyzeSocialPost;
use App\Services\SocialPosts\PostResolutionDetector;
use App\Services\SocialPosts\SocialPostSearch;
use App\Settings\AiCreditSettings;
use App\Settings\QuickSearchSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ExtensionPostAnalysisController::class)]
#[CoversClass(AnalyzeSocialPost::class)]
#[CoversClass(PostResolutionDetector::class)]
#[CoversClass(SocialPostSearch::class)]
#[CoversClass(StartQuickSearch::class)]
#[CoversClass(ExtensionAllowance::class)]
class ExtensionPostAnalysisTest extends TestCase
{
    use DatabaseTransactions;

    private ?string $parsedPrompt = null;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'biz.quick_search.enabled' => true,
            'biz.quick_search.daily_limit' => 3,
            'biz.quick_search.photo_monthly_limit' => 5,
            'biz.photo_similarity.enabled' => true,
            'biz.photo_similarity.embedding_model' => 'gemini-embedding-2',
            'biz.photo_similarity.embedding_dimensions' => 4,
            'biz.photo_lookup.monthly_limit' => 2,
            'biz.photo_lookup.max_images' => 3,
        ]);

        $settings = app(AiCreditSettings::class);
        $settings->enforced = false;
        $settings->save();

        QuickSearchSettings::fake(['audience' => QuickSearchSettings::AUDIENCE_VERIFIED]);

        Storage::fake(QuickSearch::DISK);
        Storage::fake(PhotoLookup::DISK);
        Permission::findOrCreate('system');
        Queue::fake();

        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));
        SearchDocumentNormalizerAgent::fake(fn (): array => ['summary' => 'Animal manso.', 'marks' => []]);
        PetAttributesAgent::fake(fn (): array => ['size' => 3, 'size_confidence' => 8, 'coat_length' => 1, 'coat_length_confidence' => 8, 'coat_colors' => [], 'coat_colors_confidence' => 0]);
        $this->mock(GeoCodeAddressString::class, fn ($mock) => $mock->shouldReceive('execute')->andReturn(['lat' => 0, 'lng' => 0, 'accuracy' => 'result_not_found']));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function resolvedPosts(): array
    {
        return [
            'adopted' => ['ACTUALIZADO: YA TIENE HOGAR NUEVO ✨ Gracias a todos. No puedo tenerlo ni un día mas.'],
            'home' => ['¡Ya está en su casa! Gracias por compartir'],
            'reunited' => ['Se reencontró con su familia, gracias'],
            'found it' => ['YA LA ENCONTRAMOS!!! gracias'],
            'resolved' => ['RESUELTO - apareció Toby'],
        ];
    }

    #[DataProvider('resolvedPosts')]
    public function test_a_post_whose_case_is_over_stops_before_charging_anything(string $text): void
    {
        $this->fakeParser(['intent' => 'found', 'species' => 'D']);
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.post-analyses.store'), ['text' => $text, 'images' => [$this->photo()]])
            ->assertOk()
            ->assertJsonPath('stopped', true)
            ->assertJsonPath('quick_search', null)
            ->assertJsonPath('photo_lookup', null);

        $this->assertNull($this->parsedPrompt);
        $this->assertSame(0, QuickSearch::query()->count());
        $this->assertSame(0, PhotoLookup::query()->count());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function openPosts(): array
    {
        return [
            'found at the door' => ['Apareció este perrito en mi puerta, busco a su familia. Lanús.'],
            'lost' => ['Se perdió mi perra Luna en Lomas de Zamora, tiene collar rojo'],
            'for adoption' => ['Perrito en adopción responsable, zona sur'],
        ];
    }

    #[DataProvider('openPosts')]
    public function test_open_posts_are_not_mistaken_for_resolved_ones(string $text): void
    {
        $this->assertNull(app(PostResolutionDetector::class)->detect($text));
    }

    public function test_forcing_a_resolved_post_searches_it_anyway(): void
    {
        $this->fakeParser(['intent' => 'found', 'species' => 'D']);
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Ya tiene hogar nuevo', 'force' => true])
            ->assertOk()
            ->assertJsonPath('stopped', false)
            ->assertJsonPath('resolved.phrase', 'ya tiene hogar')
            ->assertJsonPath('quick_search.understood.species', 'D');
    }

    public function test_an_open_post_runs_the_buscador_and_a_photo_search_with_the_species_it_read(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'found', 'species' => 'D', 'gender' => 'M']);
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $response = $this->postJson(route('api.extension.post-analyses.store'), [
            'text' => 'Apareció este perrito en mi puerta, busco a su familia. Llamar al 11 5555-1234',
            'group' => 'Animales Perdidos & Encontrados -Zona Sur- (Lanús, Lomas, Capital lado Sur)',
            'posted_on' => '2026-10-26',
            'images' => [$this->photo(), $this->photo()],
        ])->assertOk();

        $search = QuickSearch::query()->sole();
        $lookup = PhotoLookup::query()->sole();

        $response->assertJsonPath('stopped', false)
            ->assertJsonPath('resolved', null)
            ->assertJsonPath('quick_search.id', $search->id)
            ->assertJsonPath('quick_search.page_url', route('quick-search.show', $search))
            ->assertJsonPath('quick_search.understood.species', 'D')
            ->assertJsonPath('photo_lookup.id', $lookup->id)
            ->assertJsonPath('photo_lookup.finished', false);

        $this->assertStringStartsWith('Publicado en el grupo "Animales Perdidos', (string) $this->parsedPrompt);
        $this->assertStringContainsString('Fecha de la publicación: 26 de octubre de 2026.', (string) $this->parsedPrompt);
        $this->assertStringNotContainsString('5555-1234', $search->query);
        $this->assertNotNull($search->image_path);

        $this->assertSame(Species::DOG, $lookup->species);
        $this->assertSame(Gender::MALE, $lookup->gender);
        $this->assertCount(2, $lookup->images);
        Queue::assertPushed(RunPhotoLookupJob::class);
        $this->assertDatabaseHas('activity_log', ['subject_id' => $search->id, 'description' => 'hizo una búsqueda rápida']);
    }

    public function test_buscador_results_carry_the_larger_photo_for_the_side_by_side_view(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->fakeParser(['intent' => 'found', 'species' => 'D']);
        $post = LostPet::factory()->create();
        $post->petable->update(['species' => 'D']);
        Storage::put('public/uploads/'.$post->token.'/thumb.jpg', 'jpg');
        $directory = storage_path('app/public/uploads/'.$post->token);
        @mkdir($directory, 0775, true);
        file_put_contents($directory.'/optimized.jpg', 'jpg');
        $this->beforeApplicationDestroyed(function () use ($directory): void {
            @unlink($directory.'/optimized.jpg');
            @rmdir($directory);
        });
        app(IndexPetSearchDocument::class)->execute($post->petable_id);
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $response = $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Encontré un perro, busco a su familia'])->assertOk();

        $result = collect($response->json('quick_search.results'))->firstWhere('url', route('pet.profile', $post->petable));
        $this->assertNotNull($result);
        $this->assertStringContainsString('uploads/'.$post->token.'/thumb.jpg', $result['thumbnail']);
        $this->assertStringContainsString('uploads/'.$post->token.'/optimized.jpg', $result['photo']);
    }

    public function test_the_photo_search_waits_for_a_species(): void
    {
        $this->fakeParser(['intent' => 'found']);
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Encontrado en Lanús, busca a su familia', 'images' => [$this->photo()]])
            ->assertOk()
            ->assertJsonPath('photo_lookup', null)
            ->assertJsonPath('photo_lookup_skipped.reason', 'no_species');

        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Encontrado en Lanús, busca a su familia', 'species' => 'C', 'images' => [$this->photo()]])
            ->assertOk()
            ->assertJsonPath('photo_lookup_skipped', null);

        $this->assertSame(Species::CAT, PhotoLookup::query()->sole()->species);
        $this->assertStringStartsWith('Es un gato.', (string) $this->parsedPrompt);
    }

    public function test_a_closed_buscador_still_runs_the_photo_search_with_the_chosen_species(): void
    {
        QuickSearchSettings::fake(['audience' => QuickSearchSettings::AUDIENCE_STAFF]);
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Perro encontrado en Lanús', 'species' => 'D', 'images' => [$this->photo()]])
            ->assertOk()
            ->assertJsonPath('quick_search', null)
            ->assertJsonPath('quick_search_skipped.reason', 'unavailable')
            ->assertJsonPath('photo_lookup.status', 'queued');
    }

    public function test_used_up_allowances_are_reported_per_search(): void
    {
        config(['biz.extension.daily_free_credits' => 0]);
        $user = User::factory()->create();
        PhotoLookup::factory()->for($user)->completed()->count(2)->create();
        QuickSearch::factory()->count(3)->create(['user_id' => $user->id, 'charged' => true]);
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Perro encontrado en Lanús', 'species' => 'D', 'images' => [$this->photo()]])
            ->assertOk()
            ->assertJsonPath('quick_search_skipped.reason', 'daily_limit')
            ->assertJsonPath('photo_lookup_skipped.reason', 'limit_reached');
    }

    public function test_each_search_of_an_analysis_uses_one_free_credit_and_not_the_site_allowances(): void
    {
        $user = User::factory()->create();
        $this->fakeParser(['intent' => 'found', 'species' => 'D']);
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Encontré este perro en Lanús', 'images' => [$this->photo()]])
            ->assertOk()
            ->assertJsonPath('free_credits', ['daily' => 6, 'remaining' => 4]);

        $this->assertSame(ExtensionAllowance::KEY, QuickSearch::query()->sole()->free_allowance);
        $this->assertSame(ExtensionAllowance::KEY, PhotoLookup::query()->sole()->free_allowance);
        $this->assertSame(3, app(QuickSearchQuota::class)->remaining($user));
        $this->assertSame(5, app(QuickSearchQuota::class)->photosRemaining($user));
    }

    public function test_a_buscador_search_that_ran_no_ai_keeps_its_free_credit(): void
    {
        $user = User::factory()->create();
        QuickSearchParserAgent::fake(fn () => throw new \RuntimeException('Parser timed out'));
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Encontré este perro en Lanús'])
            ->assertOk()
            ->assertJsonPath('quick_search.id', QuickSearch::query()->sole()->id)
            ->assertJsonPath('free_credits.remaining', 6);

        $this->assertNull(QuickSearch::query()->sole()->free_allowance);
    }

    public function test_with_the_free_credits_spent_the_buscador_falls_back_to_the_daily_allowance(): void
    {
        $user = User::factory()->create();
        QuickSearch::factory()->count(6)->create(['user_id' => $user->id, 'charged' => true, 'free_allowance' => ExtensionAllowance::KEY]);
        QuickSearch::factory()->count(3)->create(['user_id' => $user->id, 'charged' => true]);
        $this->fakeParser(['intent' => 'found', 'species' => 'D']);
        Sanctum::actingAs($user, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Encontré este perro en Lanús'])
            ->assertOk()
            ->assertJsonPath('quick_search_skipped.reason', 'daily_limit')
            ->assertJsonPath('quick_search_skipped.message', 'Ya usaste los 6 créditos gratis de hoy de la extensión. Ya usaste tus 3 búsquedas de hoy. Mañana tenés más; mientras tanto podés volver a abrir las anteriores.');
    }

    public function test_the_analysis_needs_a_verified_account_and_the_extension_token(): void
    {
        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Perro encontrado'])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->unverified()->create(), [ExtensionTokens::ABILITY]);
        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Perro encontrado'])->assertForbidden();

        Sanctum::actingAs(User::factory()->create(), ['other']);
        $this->postJson(route('api.extension.post-analyses.store'), ['text' => 'Perro encontrado'])->assertForbidden();
    }

    public function test_the_post_is_validated(): void
    {
        Sanctum::actingAs(User::factory()->create(), [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.post-analyses.store'), [
            'text' => str_repeat('a', 5001),
            'posted_on' => '26/10/2026',
            'species' => 'X',
            'images' => [$this->photo(), $this->photo(), $this->photo(), $this->photo()],
        ])->assertUnprocessable()->assertJsonValidationErrors(['text', 'posted_on', 'species', 'images']);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function fakeParser(array $fields): void
    {
        QuickSearchParserAgent::fake(function (string $prompt) use ($fields): array {
            $this->parsedPrompt = $prompt;

            return array_merge([
                'intent' => 'unknown', 'species' => 'unknown', 'gender' => 'unknown', 'size' => 0, 'coat_length' => -1,
                'coat_colors' => [], 'breed' => '', 'place' => '', 'event_date' => '', 'marks' => [],
            ], $fields);
        });
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('facebook.jpg', 60, 60);
    }
}
