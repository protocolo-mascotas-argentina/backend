<?php

namespace Tests\Feature\API\V1;

use App\Http\Controllers\API\V1\PublicPetController;
use App\Http\Requests\API\V1\PetMatchRequest;
use App\Mcp\Servers\PublicPetServer;
use App\Mcp\Tools\FindMatchingPetsTool;
use App\Models\AiUsageEvent;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Comparison\CaseMatchSearch;
use App\Services\PublicApi\AgentPetMatch;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Laravel\Mcp\Server\Attributes\Instructions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(AgentPetMatch::class)]
#[CoversClass(CaseMatchSearch::class)]
#[CoversClass(FindMatchingPetsTool::class)]
#[CoversClass(PetMatchRequest::class)]
#[CoversClass(PublicPetController::class)]
class AgentPetMatchTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * A medium, short-haired, brown and white male dog lost on 2026-11-15 in
     * Quilmes, as an agent would describe him.
     *
     * @var array<string, mixed>
     */
    private const array QUERY = [
        'kind' => 'lost',
        'species' => 'dog',
        'date' => '2026-11-15',
        'lat' => -34.72,
        'lng' => -58.26,
        'sex' => 'male',
        'size' => 'medium',
        'coat_length' => 'short',
        'coat_colors' => ['dark_brown', 'white'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-20 12:00:00');
        config(['biz.agent_search.enabled' => true, 'biz.agent_search.per_minute' => 10, 'biz.agent_search.per_day' => 200]);
        app(MatchingSettings::class)->comparisonThreshold = 600;
        app(MatchingSettings::class)->matchThreshold = 80;
        RateLimiter::clear('agent-search:127.0.0.1:minute');
        RateLimiter::clear('agent-search:127.0.0.1:day');
    }

    public function test_it_is_invisible_while_off(): void
    {
        config(['biz.agent_search.enabled' => false]);

        $this->match(self::QUERY)->assertNotFound();
        $this->assertFalse((new FindMatchingPetsTool)->shouldRegister());
        $this->getJson('/api/v1/meta')->assertOk()->assertJsonMissingPath('match');
    }

    public function test_a_lost_dog_finds_our_found_dog_nearby_with_reasons(): void
    {
        $found = $this->ours(FoundPet::class);

        $result = $this->match(self::QUERY)->assertOk()->json('results.0');

        $this->assertSame($found->petable_id, $result['pet']['id']);
        $this->assertSame('found', $result['pet']['type']);
        $this->assertNull($result['pet']['contact']);
        $this->assertGreaterThanOrEqual(64, $result['score']);
        $this->assertContains('same size', $result['reasons']);
        $this->assertContains('same coat length', $result['reasons']);
        $this->assertContains('shares coat color: white, dark_brown', $result['reasons']);
        $this->assertContains('same sex', $result['reasons']);
        $this->assertContains('2 days apart', $result['reasons']);
        $this->assertNotEmpty(preg_grep('/^[\d.]+ km away$/', $result['reasons']));
    }

    public function test_only_plausible_cases_of_the_opposite_kind_come_back_whatever_their_privacy_level(): void
    {
        $this->ours(LostPet::class);
        $repost = $this->ours(FoundPet::class, attributes: ['source' => Source::Instagram->value]);
        $this->ours(FoundPet::class, attributes: ['found_at' => '2026-11-10']);
        $this->ours(FoundPet::class, attributes: ['status' => PostStatus::REUNITED->value]);
        $this->ours(FoundPet::class, pet: ['species' => 'C']);
        $this->ours(FoundPet::class, location: ['lat' => -31.4167, 'lng' => -64.1833, 'state' => 'Córdoba']);
        $optedOut = $this->ours(FoundPet::class, attributes: ['exchange_opted_out_at' => now()]);
        $contactHidden = $this->ours(FoundPet::class, attributes: ['privacy_level' => 3]);
        $seen = $this->ours(SeenPet::class);

        $ids = collect($this->match(self::QUERY)->assertOk()->json('results'))->pluck('pet.id')->sort()->values()->all();

        $this->assertSame(collect([$optedOut->petable_id, $contactHidden->petable_id, $repost->petable_id, $seen->petable_id])->sort()->values()->all(), $ids);

        $reasons = collect($this->match(self::QUERY)->json('results'))->mapWithKeys(fn (array $result): array => [$result['pet']['id'] => $result['reasons']]);
        $this->assertContains('repost from Instagram', $reasons[$repost->petable_id]);
        $this->assertNotContains('repost from Instagram', $reasons[$seen->petable_id]);
    }

    public function test_the_candidate_pool_takes_the_cases_closest_in_time_first(): void
    {
        DB::enableQueryLog();

        $this->match(self::QUERY)->assertOk();
        $this->match([...self::QUERY, 'kind' => 'found'])->assertOk();

        $sql = collect(DB::getQueryLog())->pluck('query')->implode("\n");

        $this->assertStringContainsString('order by `found_at` asc limit 500', $sql);
        $this->assertStringContainsString('order by `seen_at` asc limit 500', $sql);
        $this->assertStringContainsString('order by `lost_at` desc limit 500', $sql);
    }

    public function test_candidates_count_from_eighty_percent_of_the_match_threshold(): void
    {
        $found = $this->ours(FoundPet::class);
        $score = $this->match(self::QUERY)->json('results.0.score');
        $settings = app(MatchingSettings::class);

        $settings->matchThreshold = $score + 1;
        $this->match(self::QUERY)->assertOk()->assertJsonPath('results.0.pet.id', $found->petable_id);

        $settings->matchThreshold = (int) ceil(($score + 1) / 0.8);
        $this->match(self::QUERY)->assertOk()->assertJsonPath('results', []);
    }

    public function test_a_recent_nearby_case_ranks_above_an_old_one_that_scores_a_little_higher(): void
    {
        $old = $this->ours(LostPet::class, location: ['lat' => -34.721, 'lng' => -58.261], attributes: ['lost_at' => '2024-01-10']);
        $recent = $this->ours(LostPet::class, pet: ['coat_length' => 2], location: ['lat' => -34.721, 'lng' => -58.261], attributes: ['lost_at' => '2026-11-15']);

        $results = $this->match([...self::QUERY, 'kind' => 'found', 'date' => '2026-11-17'])->assertOk()->json('results');
        $scores = collect($results)->pluck('score', 'pet.id');

        $this->assertGreaterThan($scores[$recent->petable_id], $scores[$old->petable_id]);
        $this->assertSame([$recent->petable_id, $old->petable_id], collect($results)->pluck('pet.id')->all());
    }

    public function test_a_found_dog_finds_our_lost_dog_by_province_and_city(): void
    {
        $lost = $this->ours(LostPet::class, attributes: ['lost_at' => '2026-11-12']);
        $this->ours(LostPet::class, location: ['city' => 'Bernal'], attributes: ['lost_at' => '2026-11-12']);

        $query = [...array_diff_key(self::QUERY, array_flip(['lat', 'lng'])), 'kind' => 'found', 'province' => 'Buenos Aires', 'city' => 'Quilmes'];

        $response = $this->match($query)->assertOk();

        $this->assertSame([$lost->petable_id], collect($response->json('results'))->pluck('pet.id')->all());
        $this->assertContains('same province', $response->json('results.0.reasons'));
    }

    public function test_the_response_says_which_lists_were_searched(): void
    {
        $this->ours(FoundPet::class);

        $this->match(self::QUERY)->assertOk()
            ->assertJsonPath('searched', ['kind' => 'lost', 'among' => ['found', 'seen']])
            ->assertJsonCount(1, 'results');

        $this->match([...self::QUERY, 'kind' => 'found'])->assertOk()
            ->assertJsonPath('searched', ['kind' => 'found', 'among' => ['lost']])
            ->assertJsonPath('results', []);

        $this->match([...self::QUERY, 'kind' => 'seen'])->assertOk()
            ->assertJsonPath('searched.among', ['lost']);
    }

    public function test_every_agent_surface_says_who_found_a_pet_searches_the_lost(): void
    {
        $cue = 'quién lo busca';
        $spec = json_decode((string) file_get_contents(public_path('api/v1/openapi.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertStringContainsString($cue, (string) $this->get('/llms.txt')->getContent());
        $this->assertStringContainsString($cue, $spec['components']['schemas']['MatchQuery']['properties']['kind']['description']);
        $this->assertStringContainsString($cue, (new \ReflectionClass(PublicPetServer::class))->getAttributes(Instructions::class)[0]->newInstance()->value);
        $this->assertStringContainsString($cue, app(FindMatchingPetsTool::class)->description());
        $this->assertStringContainsString($cue, AgentPetMatch::vocabulary()['kinds']['found']);
        $this->get(route('how-it-works'))->assertOk()->assertSee($cue);
    }

    public function test_types_and_kinds_point_opposite_ways_for_the_same_situation(): void
    {
        $meta = $this->getJson('/api/v1/meta')->assertOk();

        $this->assertStringContainsString('your user (the human you are chatting with) found or saw', $meta->json('types.lost'));
        $this->assertStringContainsString('your user lost their pet', $meta->json('types.found'));
        $this->assertStringContainsString('your user (the human you are chatting with) lost their pet', $meta->json('match.kinds.lost'));
        $this->assertStringContainsString('looks among lost posts', $meta->json('match.kinds.found'));
    }

    public function test_a_thin_description_asks_for_more_traits(): void
    {
        $this->match([...array_diff_key(self::QUERY, array_flip(['size', 'coat_length', 'coat_colors'])), 'sex' => 'male'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('traits');

        $this->match([...self::QUERY, 'size' => null, 'coat_length' => null, 'coat_colors' => null, 'sex' => 'unknown', 'breed' => 'Raza inventada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('traits');
    }

    public function test_fetch_only_agents_can_search_with_a_query_string(): void
    {
        $found = $this->ours(FoundPet::class);
        $query = http_build_query([...self::QUERY, 'coat_colors' => 'dark_brown, white']);

        $this->getJson('/api/v1/pets/match?'.$query)
            ->assertOk()
            ->assertJsonPath('results.0.pet.id', $found->petable_id)
            ->assertJsonPath('results.0.reasons.2', 'shares coat color: white, dark_brown');

        $this->getJson('/api/v1/pets/match?'.http_build_query([...self::QUERY, 'coat_colors' => 'purple']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('coat_colors.0');
        $this->assertSame(1, AiUsageEvent::query()->count());
    }

    public function test_a_meidam_document_finds_the_same_case_and_its_extra_traits_count(): void
    {
        $found = $this->ours(FoundPet::class);

        $result = $this->postJson('/api/v1/pets/match', $this->meidamDocument())->assertOk()->json('results.0');

        $this->assertSame($found->petable_id, $result['pet']['id']);
        $this->assertContains('shares coat color: white, dark_brown', $result['reasons']);
        $this->assertEmpty(preg_grep('/collar|rojo|#FF0000/i', $result['reasons']));

        $plain = $this->match(self::QUERY)->json('results.0.score');
        $this->assertGreaterThanOrEqual($plain, $result['score']);

        $logged = AiUsageEvent::query()->orderBy('id')->first();
        $this->assertSame('meidam', $logged->filters['format']);
        $this->assertSame(['dark_brown', 'white'], $logged->filters['coat_colors']);
        $this->assertStringNotContainsString('FF0000', json_encode($logged->filters));
        $this->assertStringNotContainsString('Rivadavia', json_encode($logged->filters));
    }

    public function test_a_meidam_document_is_checked_against_its_version_and_errors_name_its_paths(): void
    {
        $document = $this->meidamDocument();
        $document['pet']['gender'] = 'X';
        $this->postJson('/api/v1/pets/match', $document)->assertUnprocessable()->assertJsonValidationErrors('pet.gender');

        $document = $this->meidamDocument();
        unset($document['lost_pet']['location']['state']);
        $this->postJson('/api/v1/pets/match', $document)->assertUnprocessable()->assertJsonValidationErrors('lost_pet.location.state');

        $document = $this->meidamDocument();
        $document['lost_pet']['lost_at'] = '2024-01-01';
        $this->postJson('/api/v1/pets/match', $document)->assertUnprocessable()->assertJsonValidationErrors('lost_pet.lost_at');

        $document = $this->meidamDocument();
        $document['pet'] = ['species' => 'D', 'size' => 3];
        $this->postJson('/api/v1/pets/match', $document)->assertUnprocessable()->assertJsonValidationErrors('pet');

        $document = $this->meidamDocument();
        unset($document['lost_pet']);
        $this->postJson('/api/v1/pets/match', $document)->assertUnprocessable()->assertJsonValidationErrors('lost_pet,found_pet,seen_pet');

        $this->postJson('/api/v1/pets/match', [...$this->meidamDocument(), 'meidam_version' => '9.9.9'])->assertUnprocessable()->assertJsonValidationErrors('meidam_version');
    }

    public function test_the_mcp_tool_takes_a_meidam_document(): void
    {
        $found = $this->ours(FoundPet::class);

        PublicPetServer::tool(FindMatchingPetsTool::class, ['meidam_document' => $this->meidamDocument()])
            ->assertOk()
            ->assertSee(route('pet.profile', $found->petable_id));

        $document = $this->meidamDocument();
        $document['pet']['gender'] = 'X';

        PublicPetServer::tool(FindMatchingPetsTool::class, ['meidam_document' => $document])->assertHasErrors(['No es un valor admitido']);
    }

    public function test_bad_codes_and_missing_place_are_rejected(): void
    {
        $this->match([...self::QUERY, 'size' => 'huge'])->assertUnprocessable()->assertJsonValidationErrors('size');
        $this->match([...self::QUERY, 'coat_colors' => ['purple']])->assertUnprocessable()->assertJsonValidationErrors('coat_colors.0');
        $this->match(array_diff_key(self::QUERY, array_flip(['lat', 'lng'])))->assertUnprocessable()->assertJsonValidationErrors('province');
        $this->match([...self::QUERY, 'date' => '2026-12-01'])->assertUnprocessable()->assertJsonValidationErrors('date');
    }

    public function test_no_match_suggests_publishing_the_case(): void
    {
        $this->match(self::QUERY)
            ->assertOk()
            ->assertJsonPath('results', [])
            ->assertJsonPath('next_step.publish_url', route('lost-dogs.create'));
    }

    public function test_the_search_is_logged_without_identifying_details(): void
    {
        $this->ours(FoundPet::class);

        $this->withHeader('User-Agent', 'Claude-User/1.0')->match([...self::QUERY, 'lat' => -34.72345])->assertOk();
        $this->match([...self::QUERY, 'city' => 'Quilmes 1878'])->assertOk();

        [$event, $withCity] = AiUsageEvent::query()->orderBy('id')->get()->all();

        $this->assertSame(AiUsageEvent::ACTION_MATCH, $event->action);
        $this->assertSame(AiUsageEvent::CHANNEL_API, $event->channel);
        $this->assertSame('Claude-User/1.0', $event->user_agent);
        $this->assertSame(1, $event->result_count);
        $this->assertGreaterThanOrEqual(64, $event->top_score);
        $this->assertSame(-34.72, $event->filters['lat']);
        $this->assertSame('Quilmes', $withCity->filters['city']);
        $this->assertSame(0, $withCity->result_count);
        $this->assertNull($withCity->top_score);
    }

    public function test_old_searches_are_pruned_but_other_usage_stays(): void
    {
        AiUsageEvent::create(['channel' => 'api', 'action' => AiUsageEvent::ACTION_MATCH, 'created_at' => now()->subDays(91)]);
        AiUsageEvent::create(['channel' => 'api', 'action' => AiUsageEvent::ACTION_MATCH, 'created_at' => now()->subDays(10)]);
        AiUsageEvent::create(['channel' => 'api', 'action' => 'pets.index', 'created_at' => now()->subDays(91)]);

        $this->artisan('model:prune', ['--model' => [AiUsageEvent::class]])->assertSuccessful();

        $this->assertSame(['find_matching_pets', 'pets.index'], AiUsageEvent::query()->orderBy('action')->pluck('action')->all());
    }

    public function test_each_address_is_limited(): void
    {
        config(['biz.agent_search.per_minute' => 2]);

        $this->match(self::QUERY)->assertOk();
        $this->match(self::QUERY)->assertOk();
        $this->match(self::QUERY)->assertTooManyRequests()->assertHeader('Retry-After');

        PublicPetServer::tool(FindMatchingPetsTool::class, self::QUERY)->assertHasErrors(['Too many searches']);
    }

    public function test_the_mcp_tool_answers_the_same_and_explains_missing_traits(): void
    {
        $found = $this->ours(FoundPet::class);

        PublicPetServer::tool(FindMatchingPetsTool::class, self::QUERY)
            ->assertOk()
            ->assertSee('same size')
            ->assertSee(route('pet.profile', $found->petable_id));

        PublicPetServer::tool(FindMatchingPetsTool::class, [...self::QUERY, 'size' => null, 'coat_length' => null, 'coat_colors' => null])
            ->assertHasErrors(['Describe at least 2']);

        $this->assertSame(AiUsageEvent::CHANNEL_MCP, AiUsageEvent::query()->sole()->channel);
    }

    public function test_the_vocabulary_lists_the_match_codes(): void
    {
        $this->getJson('/api/v1/meta')
            ->assertOk()
            ->assertJsonPath('match.sizes', ['mini', 'small', 'medium', 'large', 'giant'])
            ->assertJsonPath('match.min_traits', 2)
            ->assertJsonPath('match.kinds', AgentPetMatch::KINDS);
    }

    public function test_the_static_openapi_document_follows_the_routes_and_codes(): void
    {
        $spec = json_decode((string) file_get_contents(public_path('api/v1/openapi.json')), true, flags: JSON_THROW_ON_ERROR);

        $routes = collect(app('router')->getRoutes()->getRoutesByName())
            ->filter(fn ($route, string $name): bool => str_starts_with($name, 'api.v1.') && ! str_starts_with($name, 'api.v1.app-'))
            ->map(fn ($route): string => '/'.str_replace(['api/v1/', '{pet}'], ['', '{id}'], $route->uri()))
            ->sort()->values()->all();

        $this->assertSame($routes, collect(array_keys($spec['paths']))->sort()->values()->all());

        $match = $spec['components']['schemas']['MatchQuery']['properties'];
        $this->assertSame(array_keys(AgentPetMatch::SIZES), $match['size']['enum']);
        $this->assertSame(array_keys(AgentPetMatch::COAT_LENGTHS), $match['coat_length']['enum']);
        $this->assertSame(array_keys(AgentPetMatch::COAT_COLORS), $match['coat_colors']['items']['enum']);
        $this->assertSame(array_keys(AgentPetMatch::SEXES), $match['sex']['enum']);
    }

    /**
     * The same dog as {@see self::QUERY}, as a MEIDAM-AR 0.3.0 document with
     * the extra traits the simple codes can't carry, and no origin or status.
     *
     * @return array<string, mixed>
     */
    private function meidamDocument(): array
    {
        return [
            'meidam_version' => '0.3.0',
            'pet' => [
                'species' => 'D', 'gender' => 'M', 'size' => 3, 'coat_length' => 1,
                'coat_color_1' => '#654321', 'coat_color_2' => '#FFFFFF',
                'eyes_color' => '#5A3C28', 'collar' => 'Y', 'collar_color' => '#FF0000', 'idtag' => 'N', 'is_neutered' => 'Y',
                'collar_description' => 'Collar rojo con su nombre',
            ],
            'lost_pet' => [
                'lost_at' => '2026-11-15',
                'location' => ['state' => 'Buenos Aires', 'city' => 'Quilmes', 'street' => 'Rivadavia 4500', 'lat' => -34.72, 'lng' => -58.26],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function match(array $query): TestResponse
    {
        return $this->postJson('/api/v1/pets/match', array_filter($query, fn (mixed $value): bool => $value !== null));
    }

    /**
     * One of our public cases: a brown and white medium male dog with a known
     * breed, collar and eye colour the agent never mentions, dated 2026-11-17
     * in Quilmes, about 4 km from the query.
     *
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<string, mixed>  $pet
     * @param  array<string, mixed>  $location
     * @param  array<string, mixed>  $attributes
     */
    private function ours(string $model, array $pet = [], array $location = [], array $attributes = []): LostPet|FoundPet|SeenPet
    {
        $pet = Pet::factory()->create([
            'species' => 'D', 'gender' => 'M', 'size' => 3, 'coat_length' => 1,
            'coat_color_1' => '#654321', 'coat_color_2' => '#FFFFFF', 'coat_color_3' => null,
            'eyes_color' => '#5A3C28', 'collar' => 'Y', 'collar_color' => '#FF0000', 'idtag' => 'N', 'is_neutered' => 'Y',
            'tail_length' => null, 'date_of_birth' => '2021-03-01',
            ...$pet,
        ]);
        $location = Location::factory()->create(['lat' => -34.7203, 'lng' => -58.2546, 'state' => 'Buenos Aires', 'city' => 'Quilmes', ...$location]);

        return $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
            'source' => Source::Internal->value,
            (new $model)->kind()->dateColumn() => '2026-11-17',
            ...$attributes,
        ])->refresh();
    }
}
