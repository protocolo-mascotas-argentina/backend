<?php

namespace Tests\Feature;

use App\Ai\Agents\LostOwnerSearchAgent;
use App\Ai\Agents\PetOriginSearchAgent;
use App\Enums\WebSearchIntent;
use App\Enums\WebSightingStatus;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\WebSearchHit;
use App\Models\WebSearchImage;
use App\Models\WebSearchRun;
use App\Models\WebSighting;
use App\Notifications\HighConfidenceWebSightingFound;
use App\Services\WebSearch\FindPetOnWebService;
use App\Services\WebSearch\WebSearchHitCollector;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(FindPetOnWebService::class)]
class FindPetOnWebServiceTest extends TestCase
{
    use DatabaseTransactions;

    private function service(): FindPetOnWebService
    {
        return app(FindPetOnWebService::class);
    }

    public function test_build_context_translates_species_and_gender_to_spanish_words(): void
    {
        $pet = Pet::factory()->create([
            'species' => Species::CAT->value,
            'gender' => Gender::FEMALE->value,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#808080',
            'coat_color_3' => null,
            'size' => 3,
        ]);
        $post = LostPet::factory()->for($pet, 'petable')->create();

        $method = new \ReflectionMethod(FindPetOnWebService::class, 'buildContext');
        $context = $method->invoke($this->service(), $post, WebSearchIntent::Origin);

        $this->assertStringContainsString('Especie: gato', $context);
        $this->assertStringContainsString('Sexo: hembra', $context);
        $this->assertStringContainsString('Colores: Negro, Gris', $context);
        $this->assertStringContainsString('Tamaño: mediano', $context);
        $this->assertStringNotContainsString('Especie: '.Species::CAT->value, $context);
        $this->assertStringNotContainsString('#000000', $context);
        $this->assertStringNotContainsString('Tamaño (1-5)', $context);
    }

    public function test_it_persists_confident_candidates_only(): void
    {
        config()->set('biz.web_search.min_confidence', 60);
        $pet = Pet::factory()->create();

        $created = $this->service()->storeCandidates($pet, WebSearchIntent::Origin, [
            [
                'url' => 'https://facebook.com/post/1',
                'title' => 'Caniche encontrado',
                'snippet' => 'Coincide raza y zona',
                'source' => 'facebook',
                'confidence' => 85,
                'matched' => ['raza', 'zona'],
            ],
            [
                'url' => 'https://facebook.com/post/2',
                'title' => 'Poco probable',
                'confidence' => 30,
                'matched' => [],
            ],
            [
                'url' => 'not-a-url',
                'confidence' => 95,
            ],
        ]);

        $this->assertCount(1, $created);
        $this->assertDatabaseHas('web_sightings', [
            'pet_id' => $pet->id,
            'intent' => WebSearchIntent::Origin->value,
            'url' => 'https://facebook.com/post/1',
            'confidence' => 85,
            'status' => WebSightingStatus::Pending->value,
        ]);
        $this->assertDatabaseMissing('web_sightings', ['url' => 'https://facebook.com/post/2']);
    }

    public function test_it_deduplicates_by_pet_intent_and_url(): void
    {
        $pet = Pet::factory()->create();

        $this->service()->storeCandidates($pet, WebSearchIntent::Origin, [
            ['url' => 'https://example.com/aviso/', 'confidence' => 70],
        ]);
        $this->service()->storeCandidates($pet, WebSearchIntent::Origin, [
            ['url' => 'https://example.com/aviso', 'confidence' => 90, 'title' => 'Actualizado'],
        ]);

        $this->assertSame(1, WebSighting::where('pet_id', $pet->id)->count());
        $this->assertSame(90, WebSighting::where('pet_id', $pet->id)->first()->confidence);
    }

    public function test_same_url_under_different_intents_are_distinct(): void
    {
        $pet = Pet::factory()->create();

        $this->service()->storeCandidates($pet, WebSearchIntent::Origin, [
            ['url' => 'https://example.com/aviso', 'confidence' => 70],
        ]);
        $this->service()->storeCandidates($pet, WebSearchIntent::SeenMatch, [
            ['url' => 'https://example.com/aviso', 'confidence' => 70],
        ]);

        $this->assertSame(2, WebSighting::where('pet_id', $pet->id)->count());
    }

    public function test_it_alerts_on_new_high_confidence_candidate_for_alerting_intent(): void
    {
        Notification::fake();
        config()->set('services.telegram-bot-api.chat_id', '123');
        config()->set('biz.web_search.alert_confidence', 80);
        $pet = Pet::factory()->create();

        $this->service()->storeCandidates($pet, WebSearchIntent::SeenMatch, [
            ['url' => 'https://facebook.com/hot', 'confidence' => 92],
            ['url' => 'https://facebook.com/warm', 'confidence' => 65],
        ]);

        Notification::assertSentOnDemand(
            HighConfidenceWebSightingFound::class,
            fn ($notification, $channels, $notifiable): bool => $notifiable->routes['telegram'] === '123'
        );
        Notification::assertSentOnDemandTimes(HighConfidenceWebSightingFound::class, 1);
    }

    public function test_origin_intent_never_alerts(): void
    {
        Notification::fake();
        config()->set('services.telegram-bot-api.chat_id', '123');
        config()->set('biz.web_search.alert_confidence', 80);
        $pet = Pet::factory()->create();

        $this->service()->storeCandidates($pet, WebSearchIntent::Origin, [
            ['url' => 'https://facebook.com/hot', 'confidence' => 99],
        ]);

        Notification::assertNothingSent();
    }

    public function test_it_does_not_realert_on_update(): void
    {
        config()->set('services.telegram-bot-api.chat_id', '123');
        config()->set('biz.web_search.alert_confidence', 80);
        $pet = Pet::factory()->create();

        $this->service()->storeCandidates($pet, WebSearchIntent::SeenMatch, [
            ['url' => 'https://facebook.com/hot', 'confidence' => 85],
        ]);

        Notification::fake();
        $this->service()->storeCandidates($pet, WebSearchIntent::SeenMatch, [
            ['url' => 'https://facebook.com/hot', 'confidence' => 95],
        ]);

        Notification::assertNothingSent();
    }

    public function test_run_uses_origin_agent_output(): void
    {
        PetOriginSearchAgent::fake([[
            'candidates' => [[
                'url' => 'https://instagram.com/p/abc',
                'title' => 'Perro perdido',
                'snippet' => 'Mismo pelaje',
                'source' => 'instagram',
                'confidence' => 78,
                'matched' => ['color', 'zona'],
            ]],
        ]]);

        $post = LostPet::factory()->create();

        $created = $this->service()->run($post, WebSearchIntent::Origin);

        $this->assertCount(1, $created);
        $this->assertDatabaseHas('web_sightings', [
            'pet_id' => $post->petable_id,
            'intent' => WebSearchIntent::Origin->value,
            'url' => 'https://instagram.com/p/abc',
        ]);
    }

    public function test_it_records_raw_hits_and_images_against_the_run(): void
    {
        $pet = Pet::factory()->create();
        $run = WebSearchRun::factory()->create(['pet_id' => $pet->id]);

        $collector = app(WebSearchHitCollector::class);
        $collector->add('caniche palermo', [
            ['url' => 'https://www.instagram.com/perdidos_caba/', 'title' => 'Perdido', 'content' => 'x', 'score' => 0.9],
            ['url' => 'https://facebook.com/groups/123/post/1', 'title' => 'Grupo', 'content' => 'y', 'score' => 0.7],
            ['url' => 'https://www.instagram.com/perdidos_caba/', 'title' => 'dup', 'content' => 'z', 'score' => 0.5],
        ], [
            ['url' => 'https://cdn.example.com/a.jpg', 'description' => 'perro marrón'],
            'https://cdn.example.com/b.jpg',
            ['url' => 'https://cdn.example.com/a.jpg', 'description' => 'dup'],
        ]);

        $sightings = collect([
            new WebSighting(['url' => 'https://www.instagram.com/perdidos_caba/']),
        ]);

        $method = new \ReflectionMethod(FindPetOnWebService::class, 'recordHits');
        $method->invoke($this->service(), $run, $pet, $sightings);

        $this->assertSame(2, WebSearchHit::where('web_search_run_id', $run->id)->count());
        $this->assertSame(2, WebSearchImage::where('web_search_run_id', $run->id)->count());

        $this->assertDatabaseHas('web_search_hits', [
            'web_search_run_id' => $run->id,
            'url' => 'https://www.instagram.com/perdidos_caba/',
            'platform' => 'instagram',
            'account' => '@perdidos_caba',
            'promoted' => true,
        ]);
        $this->assertDatabaseHas('web_search_hits', [
            'url' => 'https://facebook.com/groups/123/post/1',
            'platform' => 'facebook',
            'account' => 'grupo 123',
            'promoted' => false,
        ]);
        $this->assertDatabaseHas('web_search_images', [
            'web_search_run_id' => $run->id,
            'image_url' => 'https://cdn.example.com/a.jpg',
            'description' => 'perro marrón',
        ]);
    }

    public function test_run_flushes_collector_between_invocations(): void
    {
        $collector = app(WebSearchHitCollector::class);
        $collector->add('stale', [['url' => 'https://stale.example.com', 'score' => 0.1]], []);

        PetOriginSearchAgent::fake([['candidates' => []]]);
        $post = LostPet::factory()->create();

        $this->service()->run($post, WebSearchIntent::Origin);

        $this->assertSame([], $collector->hits());
    }

    public function test_lost_match_run_stores_extracted_details(): void
    {
        LostOwnerSearchAgent::fake([[
            'candidates' => [[
                'url' => 'https://facebook.com/lost/999',
                'title' => 'Se busca a Toby',
                'snippet' => 'Perdido en Palermo',
                'source' => 'facebook',
                'confidence' => 88,
                'matched' => ['raza', 'zona'],
                'extracted' => [
                    'name' => 'Toby',
                    'owner' => 'María',
                    'contact' => '+54 11 5555-5555',
                    'reward' => '50000',
                ],
            ]],
        ]]);

        $post = FoundPet::factory()->create();

        $this->service()->run($post, WebSearchIntent::LostMatch);

        $this->assertDatabaseHas('web_sightings', [
            'pet_id' => $post->petable_id,
            'intent' => WebSearchIntent::LostMatch->value,
            'extracted_name' => 'Toby',
            'extracted_owner' => 'María',
            'extracted_contact' => '+54 11 5555-5555',
            'extracted_reward' => '50000',
        ]);
    }
}
