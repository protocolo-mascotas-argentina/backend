<?php

namespace Tests\Feature\Exchange;

use App\Enums\ExchangeInboundStatus;
use App\Http\Controllers\Exchange\InboundCasesController;
use App\Jobs\Exchange\ProcessInboundCaseJob;
use App\Models\ExchangeInboundCase;
use App\Models\ExchangePartner;
use App\Models\FoundPet;
use App\Models\Pet;
use App\Services\Exchange\Inbound\InboundCases;
use App\Services\Exchange\Inbound\InboundCaseValidator;
use App\Settings\ExchangeSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Exchange\Concerns\BuildsInboundDocuments;
use Tests\TestCase;

#[CoversClass(InboundCasesController::class)]
#[CoversClass(InboundCaseValidator::class)]
#[CoversClass(InboundCases::class)]
class ExchangeInboundApiTest extends TestCase
{
    use BuildsInboundDocuments, DatabaseTransactions;

    private ExchangePartner $partner;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([ProcessInboundCaseJob::class]);

        $this->partner = $this->pushingPartner();
        $this->key = $this->partner->issueKey();

        RateLimiter::clear("meidam:{$this->partner->id}:pushes:minute");
        RateLimiter::clear("meidam:{$this->partner->id}:pushes:day");
    }

    public function test_a_partner_pushes_a_found_case_and_gets_a_receipt(): void
    {
        $response = $this->push($this->document())
            ->assertStatus(202)
            ->assertJsonPath('status', 'received')
            ->assertJsonPath('origin', ['publisher' => 'otraplataforma.org', 'id' => 'F-5521', 'url' => 'https://otraplataforma.org/casos/F-5521']);

        $inbound = ExchangeInboundCase::query()->sole();

        $this->assertSame($inbound->reference(), $response->json('id'));
        $this->assertStringStartsWith('MMP ', $inbound->reference());
        $this->assertSame(ExchangeInboundStatus::Received, $inbound->status);
        $this->assertSame('F-5521', $inbound->origin_id);
        $this->assertSame(1, $inbound->payloads()->count());
        $this->assertSame(32, strlen((string) $inbound->event_id));
        Bus::assertDispatched(ProcessInboundCaseJob::class, fn (ProcessInboundCaseJob $job): bool => $job->inboundCaseId === $inbound->id);
    }

    public function test_pushing_the_same_case_again_updates_it(): void
    {
        $first = $this->push($this->document())->json('id');
        $second = $this->push($this->document(['pet.size' => 4]))->assertStatus(202)->json('id');

        $inbound = ExchangeInboundCase::query()->sole();

        $this->assertSame($first, $second);
        $this->assertSame(2, $inbound->pushes);
        $this->assertSame(2, $inbound->payloads()->count());
        $this->assertSame(4, $inbound->petDocument()['size']);
    }

    public function test_a_dry_run_validates_without_saving(): void
    {
        $this->push($this->document(), '?dry_run=1')->assertOk()->assertExactJson(['valid' => true]);
        $this->push($this->document(['pet.photos' => []]), '?dry_run=1')->assertStatus(422);
        $this->push($this->document(), '?dry_run=yes')->assertStatus(400)->assertJsonPath('type', 'urn:meidam-ar:problem:invalid-request');

        $this->assertSame(0, ExchangeInboundCase::query()->count());
        Bus::assertNotDispatched(ProcessInboundCaseJob::class);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPushes(): array
    {
        return [
            'a lost case' => [['found_pet' => null, 'lost_pet' => ['status' => 'A', 'lost_at' => '2026-11-28', 'origin' => ['publisher' => 'otraplataforma.org', 'id' => 'L-1', 'url' => 'https://otraplataforma.org/casos/L-1'], 'location' => ['state' => 'Buenos Aires']]], 'found_pet'],
            'someone else\'s case' => [['found_pet.origin.publisher' => 'tercera.org'], 'found_pet.origin.publisher'],
            'an origin url elsewhere' => [['found_pet.origin.url' => 'https://tercera.org/casos/F-5521'], 'found_pet.origin.url'],
            'a plain http origin url' => [['found_pet.origin.url' => 'http://otraplataforma.org/casos/F-5521'], 'found_pet.origin.url'],
            'no photos' => [['pet.photos' => []], 'pet.photos'],
            'seven photos' => [['pet.photos' => array_fill(0, 7, ['url' => 'https://otraplataforma.org/fotos/x.jpg'])], 'pet.photos'],
            'a plain http photo' => [['pet.photos' => [['url' => 'http://otraplataforma.org/fotos/x.jpg']]], 'pet.photos.0.url'],
            'a future date' => [['found_pet.found_at' => '2099-01-01'], 'found_pet.found_at'],
            'an old date' => [['found_pet.found_at' => '2020-01-01'], 'found_pet.found_at'],
            'no place to map' => [['found_pet.location' => ['state' => 'Buenos Aires']], 'found_pet.location'],
            'precise coordinates' => [['found_pet.location.lat' => -34.70612], 'found_pet.location.lat'],
            'a slash in the id' => [['found_pet.origin.id' => 'F/12'], 'found_pet.origin.id'],
            'a contact field' => [['found_pet.phone' => '1155550000'], 'found_pet.phone'],
            'another data version' => [['meidam_version' => '0.2.0'], 'meidam_version'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidPushes')]
    public function test_a_push_breaking_the_rules_is_an_invalid_document(array $overrides, string $field): void
    {
        $this->push($this->document($overrides))
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:meidam-ar:problem:invalid-document')
            ->assertJsonStructure(['errors' => [$field]]);

        $this->assertSame(0, ExchangeInboundCase::query()->count());
    }

    public function test_city_and_province_are_enough_without_coordinates(): void
    {
        $this->push($this->document(['found_pet.location.lat' => null, 'found_pet.location.lng' => null]))->assertStatus(202);
    }

    public function test_pushing_needs_the_ability_the_terms_and_receiving_switched_on(): void
    {
        $reader = ExchangePartner::factory()->active(['cases:read', 'search'])->create(['publisher' => 'lectora.org']);
        $this->withToken($reader->issueKey())->postJson('/meidam/v1/cases', $this->document())
            ->assertForbidden()
            ->assertJsonPath('detail', 'La clave no tiene el permiso cases:write.');

        $this->partner->update(['write_terms_accepted_at' => null]);
        $this->push($this->document())->assertForbidden()->assertJsonPath('type', 'urn:meidam-ar:problem:forbidden');

        $this->partner->update(['write_terms_accepted_at' => now()]);
        $settings = app(ExchangeSettings::class);
        $settings->inboundEnabled = false;
        $settings->save();

        $this->push($this->document())->assertForbidden()->assertJsonPath('detail', 'Todavía no recibimos casos de otras plataformas.');
        $this->withToken($this->key)->getJson('/meidam/v1/cases/inbound/F-5521')->assertForbidden();

        $this->assertSame(0, ExchangeInboundCase::query()->count());
    }

    public function test_a_rejected_case_is_not_reopened(): void
    {
        $this->push($this->document());
        ExchangeInboundCase::query()->sole()->update(['status' => ExchangeInboundStatus::Rejected, 'reason' => 'Las fotos no son del animal.']);

        $this->push($this->document())->assertStatus(409)->assertJsonPath('type', 'urn:meidam-ar:problem:rejected-case');

        $this->withToken($this->key)->getJson('/meidam/v1/cases/inbound/F-5521')
            ->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('reason', 'Las fotos no son del animal.');
    }

    public function test_a_withdrawn_or_failed_case_is_reopened_by_pushing_it(): void
    {
        $this->push($this->document());
        $inbound = ExchangeInboundCase::query()->sole();

        foreach ([ExchangeInboundStatus::Withdrawn, ExchangeInboundStatus::Failed] as $status) {
            $inbound->update(['status' => $status, 'reason' => 'x']);
            $this->push($this->document())->assertStatus(202)->assertJsonPath('status', 'received');
        }
    }

    public function test_the_status_names_only_the_partners_own_cases(): void
    {
        $this->push($this->document(['found_pet.origin.id' => 'F 12 ñ', 'found_pet.origin.url' => 'https://otraplataforma.org/casos/12']));

        $this->withToken($this->key)->getJson('/meidam/v1/cases/inbound/'.rawurlencode('F 12 ñ'))
            ->assertOk()
            ->assertJsonPath('status', 'received')
            ->assertJsonMissingPath('url');

        $other = $this->pushingPartner(['publisher' => 'tercera.org']);
        $this->withToken($other->issueKey())->getJson('/meidam/v1/cases/inbound/'.rawurlencode('F 12 ñ'))
            ->assertNotFound()
            ->assertJsonPath('type', 'urn:meidam-ar:problem:not-found');
    }

    public function test_a_published_case_reports_its_url_and_withdrawing_takes_it_down(): void
    {
        $this->push($this->document());
        $inbound = ExchangeInboundCase::query()->sole();
        $pet = Pet::factory()->create();
        $post = FoundPet::factory()->create(['petable_id' => $pet->id, 'petable_type' => Pet::class]);
        $inbound->update(['status' => ExchangeInboundStatus::Published, 'found_pet_id' => $post->id]);

        $this->withToken($this->key)->getJson('/meidam/v1/cases/inbound/F-5521')
            ->assertOk()
            ->assertJsonPath('status', 'published')
            ->assertJsonPath('url', route('pet.profile', $pet));

        $this->withToken($this->key)->deleteJson('/meidam/v1/cases/inbound/F-5521')
            ->assertOk()
            ->assertJsonPath('status', 'withdrawn');

        $this->assertModelMissing($post);
        $this->assertModelMissing($pet);
        $this->assertNull($inbound->refresh()->found_pet_id);
        $this->withToken($this->key)->deleteJson('/meidam/v1/cases/inbound/F-9999')->assertNotFound();
    }

    public function test_pushes_have_their_own_limit(): void
    {
        config(['biz.exchange.inbound.pushes_per_minute' => 2]);

        $this->push($this->document())->assertStatus(202);
        $this->push($this->document())->assertStatus(202);
        $this->push($this->document())->assertStatus(429)->assertHeader('Retry-After');

        $this->push($this->document(), '?dry_run=1')->assertOk();
    }

    public function test_the_discovery_file_announces_pushing_only_while_it_is_on(): void
    {
        $this->get('/.well-known/meidam.json')
            ->assertOk()
            ->assertJsonPath('capabilities', ['cases:write'])
            ->assertJsonPath('limits.pushes_per_day', 200)
            ->assertJsonPath('protocol_versions', ['0.3.0']);

        $settings = app(ExchangeSettings::class);
        $settings->inboundEnabled = false;
        $settings->save();

        $this->get('/.well-known/meidam.json')->assertOk()->assertJsonMissingPath('capabilities')->assertJsonMissingPath('limits.pushes_per_day');
    }

    private function push(array $document, string $query = ''): TestResponse
    {
        return $this->withToken($this->key)->postJson('/meidam/v1/cases'.$query, $document);
    }
}
