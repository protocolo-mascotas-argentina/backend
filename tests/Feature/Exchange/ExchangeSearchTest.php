<?php

namespace Tests\Feature\Exchange;

use App\Http\Controllers\Exchange\SearchController;
use App\Models\ExchangePartner;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Exchange\ExchangeSearch;
use App\Services\Standards\MeidamDocumentValidator;
use App\Services\Standards\MeidamStandard;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SearchController::class)]
#[CoversClass(ExchangeSearch::class)]
class ExchangeSearchTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * The traits of Toby, the dog in the standard's examples.
     *
     * @var array<string, mixed>
     */
    private const array TOBY = [
        'species' => 'D', 'gender' => 'M', 'size' => 3, 'coat_length' => 1, 'coat_pattern' => 'B',
        'coat_color_1' => '#654321', 'coat_color_2' => '#FFFFFF', 'eyes_color' => '#5A3C28',
        'tail_type' => 'L', 'ear_type' => 'C', 'collar' => 'Y', 'collar_color' => '#FF0000', 'idtag' => 'N',
        'is_neutered' => 'Y', 'breed' => 'Mestizo',
    ];

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        config(['biz.exchange.enabled' => true, 'biz.exchange.publisher' => 'misionmascota.org']);
        app(MatchingSettings::class)->comparisonThreshold = 600;
        app(MatchingSettings::class)->matchThreshold = 80;

        $this->key = ExchangePartner::factory()->active()->create(['publisher' => 'otraplataforma.org'])->issueKey();
    }

    public function test_a_lost_dog_finds_our_found_dog_nearby(): void
    {
        $found = $this->ours(FoundPet::class);

        $response = $this->searchWith($this->partnerCase())->assertOk()->assertJsonPath('engine', 'misionmascota-petcompare/14');
        $candidate = $response->json('candidates.0');

        $this->assertSame($found->petable->reference(), $candidate['document']['found_pet']['origin']['id']);
        $this->assertGreaterThanOrEqual(64, $candidate['score']);
        $this->assertLessThanOrEqual(100, $candidate['score']);
        $this->assertArrayHasKey('physical', $candidate['breakdown']);
        $this->assertLessThan(10, $candidate['breakdown']['distance_km']);
        $this->assertSame(2, $candidate['breakdown']['days_apart']);
        $this->assertArrayNotHasKey('photos', $candidate['document']['pet']);
        $this->assertSame([], app(MeidamDocumentValidator::class)->validate($candidate['document'], '0.3.0'));
    }

    public function test_only_plausible_shared_cases_of_the_opposite_kind_come_back(): void
    {
        $this->ours(LostPet::class);
        $this->ours(FoundPet::class, attributes: ['exchange_opted_out_at' => now()]);
        $this->ours(FoundPet::class, pet: ['species' => 'C']);
        $this->ours(FoundPet::class, attributes: ['found_at' => '2026-11-10']);
        $this->ours(FoundPet::class, location: ['lat' => -31.4167, 'lng' => -64.1833, 'state' => 'Córdoba']);
        $this->ours(FoundPet::class, attributes: ['status' => PostStatus::REUNITED->value]);
        $seen = $this->ours(SeenPet::class);

        $origins = collect($this->searchWith($this->partnerCase())->assertOk()->json('candidates'))
            ->map(fn (array $candidate): string => ($candidate['document']['found_pet'] ?? $candidate['document']['seen_pet'] ?? $candidate['document']['lost_pet'])['origin']['id']);

        $this->assertSame([$seen->petable->reference()], $origins->all());
    }

    public function test_a_found_dog_finds_our_lost_dog(): void
    {
        $lost = $this->ours(LostPet::class, attributes: ['lost_at' => '2026-11-14']);

        $query = $this->partnerCase();
        $query['found_pet'] = [...Arr::except($query['lost_pet'], ['lost_at', 'reward_optin']), 'found_at' => '2026-11-17'];
        unset($query['lost_pet']);

        $this->searchWith($query)->assertOk()->assertJsonPath('candidates.0.document.lost_pet.origin.id', $lost->petable->reference());
    }

    public function test_a_weak_resemblance_is_not_returned(): void
    {
        $this->ours(FoundPet::class, pet: ['gender' => 'F', 'size' => 5, 'coat_color_1' => '#FFFFFF', 'coat_color_2' => null, 'coat_length' => 3]);

        $this->searchWith($this->partnerCase())->assertOk()->assertJsonPath('candidates', []);
    }

    public function test_an_invalid_document_is_a_problem_with_its_errors(): void
    {
        $query = $this->partnerCase();
        $query['pet']['gender'] = 'X';

        $this->searchWith($query)
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:meidam-ar:problem:invalid-document')
            ->assertJsonPath('errors', ['pet.gender' => ['No es un valor admitido.']]);
    }

    public function test_a_search_carries_one_of_the_partners_own_cases(): void
    {
        $query = $this->partnerCase();
        unset($query['lost_pet']);

        $this->searchWith($query)->assertStatus(422)->assertJsonPath('errors.lost_pet,found_pet,seen_pet.0', 'Una búsqueda lleva uno de tus casos.');

        $query = $this->partnerCase();
        $query['lost_pet']['origin']['publisher'] = 'misionmascota.org';

        $this->searchWith($query)
            ->assertStatus(422)
            ->assertJsonPath('errors', ['lost_pet.origin.publisher' => ['Solo se busca con casos propios: se espera otraplataforma.org.']]);
    }

    public function test_a_pet_without_enough_traits_is_refused(): void
    {
        $query = $this->partnerCase();
        unset($query['pet']['size'], $query['pet']['coat_color_1']);

        $this->searchWith($query)
            ->assertStatus(422)
            ->assertJsonPath('type', 'urn:meidam-ar:problem:insufficient-pet')
            ->assertJsonPath('detail', 'Falta pet.size, pet.coat_color_1.');
    }

    public function test_each_key_has_a_daily_search_budget(): void
    {
        config(['biz.exchange.limits.searches_per_day' => 1]);

        $this->searchWith($this->partnerCase())->assertOk();

        $this->searchWith($this->partnerCase())
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('detail', 'Límite diario de búsquedas alcanzado.');
    }

    public function test_searching_needs_the_search_ability(): void
    {
        $readOnly = ExchangePartner::factory()->active(['cases:read'])->create(['publisher' => 'lectora.org']);

        $this->withToken($readOnly->issueKey())->postJson('/meidam/v1/search', $this->partnerCase())
            ->assertForbidden()
            ->assertJsonPath('detail', 'La clave no tiene el permiso search.');
    }

    public function test_the_log_records_whose_case_searched_and_how_many_came_back(): void
    {
        $this->ours(FoundPet::class);

        $this->searchWith($this->partnerCase())->assertOk();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'meidam',
            'description' => 'POST /meidam/v1/search',
            'properties->origin' => 'F-5521',
            'properties->candidates' => 1,
        ]);
    }

    private function searchWith(array $document): TestResponse
    {
        return $this->withToken($this->key)->postJson('/meidam/v1/search', $document);
    }

    /**
     * The standard's lost Toby, published by the partner.
     *
     * @return array<string, mixed>
     */
    private function partnerCase(): array
    {
        $standard = app(MeidamStandard::class);
        $document = collect($standard->examples($standard->read('0.3.0')))->firstWhere('key', 'lost_pet')['document'];

        unset($document['pet']['photos']);
        $document['lost_pet']['origin'] = ['publisher' => 'otraplataforma.org', 'id' => 'F-5521', 'url' => 'https://otraplataforma.org/casos/F-5521'];

        return $document;
    }

    /**
     * One of our shared cases, Toby by default, found two days after he went
     * missing about four kilometres away.
     *
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<string, mixed>  $pet
     * @param  array<string, mixed>  $location
     * @param  array<string, mixed>  $attributes
     */
    private function ours(string $model, array $pet = [], array $location = [], array $attributes = []): LostPet|FoundPet|SeenPet
    {
        $pet = Pet::factory()->create([...self::TOBY, 'tail_length' => null, 'date_of_birth' => '2021-03-01', ...$pet]);
        $location = Location::factory()->create(['lat' => -34.733, 'lng' => -58.352, 'state' => 'Buenos Aires', ...$location]);
        $date = (new $model)->kind()->dateColumn();

        return $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'status' => PostStatus::ACTIVE->value,
            $date => '2026-11-17',
            ...$attributes,
        ])->refresh();
    }
}
