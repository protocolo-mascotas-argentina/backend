<?php

namespace Tests\Feature;

use App\Http\Controllers\DevelopersController;
use App\Services\Standards\MeidamExchange;
use App\Services\Standards\MeidamExchangeMarkdown;
use App\Services\Standards\MeidamStandard;
use App\View\Components\Developers\JsonExample;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\AssertsMeidamDocuments;
use Tests\TestCase;

#[CoversClass(DevelopersController::class)]
#[CoversClass(MeidamExchange::class)]
#[CoversClass(MeidamExchangeMarkdown::class)]
#[CoversClass(JsonExample::class)]
class DevelopersExchangePageTest extends TestCase
{
    use AssertsMeidamDocuments;

    public function test_the_developers_landing_points_to_the_protocol(): void
    {
        $this->get(route('developers.index'))
            ->assertOk()
            ->assertSee('MEIDAM-AR Intercambio')
            ->assertSee(route('developers.exchange'), false);
    }

    public function test_the_protocol_page_shows_every_endpoint_and_its_data_version(): void
    {
        $response = $this->get(route('developers.exchange'))
            ->assertOk()
            ->assertSee('Protocolo de intercambio de casos entre plataformas de MEIDAM-AR')
            ->assertSee('Borrador')
            ->assertSee('/.well-known/meidam.json')
            ->assertSee('urn:meidam-ar:problem:insufficient-pet')
            ->assertSee(route('developers.standard', ['version' => '0.3.0']), false)
            ->assertSee(config('biz.meidam.repository_url'), false)
            ->assertSee('noindex', false)
            ->assertSee('<link rel="alternate" type="application/json" href="'.route('developers.exchange.openapi', ['version' => '0.3.0']).'"', false)
            ->assertSee('<link rel="alternate" type="text/markdown" href="'.route('developers.exchange', ['version' => '0.3.0']).'.md"', false);

        foreach ($this->protocol()['endpoints'] as $endpoint) {
            $response->assertSee('/meidam/v1'.$endpoint['path'])->assertSee($endpoint['summary']);
        }
    }

    public function test_examples_come_from_the_data_standard(): void
    {
        $this->get(route('developers.exchange'))
            ->assertOk()
            ->assertSee('&quot;meidam_version&quot;: &quot;0.3.0&quot;', false)
            ->assertSee('MMN 1842')
            ->assertDontSee('@example:', false);
    }

    public function test_the_page_and_the_markdown_carry_the_comparison_annex(): void
    {
        $this->get(route('developers.exchange'))
            ->assertOk()
            ->assertSee('Anexo: Comparación de casos')
            ->assertSee('misionmascota-petcompare/14')
            ->assertSee('A. Puntaje')
            ->assertSee('B. Preselección')
            ->assertSee('C. Búsqueda entre plataformas')
            ->assertSee('D. Vectores de referencia')
            ->assertSee('coat_colors')
            ->assertSee('Emparejamiento común');

        $markdown = $this->get('/desarrolladores/intercambio/0.2.0.md')->assertOk()->getContent();

        $this->assertStringContainsString('## Anexo: Comparación de casos', $markdown);
        $this->assertStringContainsString('| `size` | 100 | `size` | lineal(\|a − b\|, 2) | 0 | Sí |', $markdown);
        $this->assertStringContainsString('#### Mismo animal (`identicos`)', $markdown);
        $this->assertStringContainsString('## Previsto', $markdown);

        $this->get(route('developers.exchange', ['version' => '0.1.0']))->assertOk()->assertDontSee('Anexo: Comparación de casos');
    }

    public function test_an_unknown_version_is_not_found(): void
    {
        $this->get('/desarrolladores/intercambio/9.9.9')->assertNotFound();
        $this->get('/desarrolladores/intercambio/9.9.9.md')->assertNotFound();
        $this->get('/desarrolladores/intercambio/9.9.9/openapi.json')->assertNotFound();
    }

    public function test_the_markdown_carries_the_whole_protocol(): void
    {
        $response = $this->get('/desarrolladores/intercambio/0.1.0.md')->assertOk();

        $this->assertStringStartsWith('text/markdown', $response->headers->get('Content-Type'));

        $markdown = $response->getContent();

        $this->assertStringStartsWith('# MEIDAM-AR Intercambio 0.1.0', $markdown);
        $this->assertStringContainsString('## `POST /meidam/v1/search` · Buscar casos parecidos', $markdown);
        $this->assertStringContainsString('Permiso: `search`.', $markdown);
        $this->assertStringContainsString('| `radius_km` | query | number | Radio. Hasta 50 km. |', $markdown);
        $this->assertStringContainsString('| `urn:meidam-ar:problem:gone` | 410 |', $markdown);
        $this->assertStringContainsString('"event": "delete"', $markdown);
        $this->assertStringNotContainsString('<html', $markdown);
        $this->assertStringNotContainsString('"@', $markdown);

        $this->get(route('developers.exchange'), ['Accept' => 'text/markdown'])
            ->assertOk()
            ->assertSee('# MEIDAM-AR Intercambio 0.3.0', false);
    }

    public function test_the_openapi_document_describes_every_endpoint(): void
    {
        $openApi = $this->get(route('developers.exchange.openapi', ['version' => '0.1.0']))->assertOk()->json();
        $dataSchema = route('developers.standard.schema', ['version' => '0.3.0']);

        $this->assertSame('3.1.0', $openApi['openapi']);
        $this->assertSame('0.1.0', $openApi['info']['version']);
        $this->assertSame('https://{host}/meidam/v1', $openApi['servers'][0]['url']);
        $this->assertSame(['type' => 'http', 'scheme' => 'bearer'], Arr::only($openApi['components']['securitySchemes']['bearer'], ['type', 'scheme']));
        $this->assertSame($dataSchema, $openApi['components']['schemas']['Document']['$ref']);
        $this->assertSame($dataSchema.'#/$defs/origin', $openApi['components']['schemas']['Change']['oneOf'][1]['properties']['origin']['$ref']);

        $this->assertSame([], $openApi['paths']['/.well-known/meidam.json']['get']['security']);
        $this->assertSame('https://{host}', $openApi['paths']['/.well-known/meidam.json']['servers'][0]['url']);
        $this->assertSame('search', $openApi['paths']['/search']['post']['x-meidam-ability']);
        $this->assertSame('#/components/schemas/Document', $openApi['paths']['/search']['post']['requestBody']['content']['application/json']['schema']['$ref']);
        $this->assertArrayHasKey('202', $openApi['paths']['/matches']['post']['responses']);
        $this->assertSame(['type', 'title', 'status'], $openApi['components']['schemas']['Problem']['required']);

        $invalid = $openApi['paths']['/cases']['get']['responses']['400'];

        $this->assertStringContainsString('urn:meidam-ar:problem:invalid-request', $invalid['description']);
        $this->assertStringContainsString('urn:meidam-ar:problem:invalid-cursor', $invalid['description']);
        $this->assertSame('#/components/schemas/Problem', $invalid['content']['application/problem+json']['schema']['$ref']);
    }

    public function test_every_reference_in_the_protocol_resolves(): void
    {
        $protocol = $this->protocol();
        $data = app(MeidamStandard::class)->jsonSchema(app(MeidamStandard::class)->read($protocol['data_version']), 'x');
        $errors = array_column($protocol['errors'], 'code');
        $abilities = array_column($protocol['abilities'], 'code');

        foreach ($protocol['endpoints'] as $endpoint) {
            $this->assertContains($endpoint['ability'], $abilities, "{$endpoint['key']} uses an undefined ability.");
            $this->assertEmpty(array_diff($endpoint['errors'], $errors), "{$endpoint['key']} uses an undefined error.");
            $this->assertArrayHasKey($endpoint['response']['schema'], $protocol['schemas']);

            if (isset($endpoint['request'])) {
                $this->assertArrayHasKey($endpoint['request']['schema'], $protocol['schemas']);
            }
        }

        preg_match_all('/"\$ref":"([^"]+)"/', json_encode($protocol['schemas'], JSON_UNESCAPED_SLASHES), $references);

        foreach ($references[1] as $reference) {
            match (true) {
                str_starts_with($reference, '#/components/schemas/') => $this->assertArrayHasKey(substr($reference, 21), $protocol['schemas']),
                str_starts_with($reference, '@data#/$defs/') => $this->assertArrayHasKey(substr($reference, 13), $data['$defs']),
                default => $this->assertSame('@data', $reference),
            };
        }
    }

    public function test_examples_hold_valid_documents_without_contact_data(): void
    {
        $resolved = app(MeidamExchange::class)->resolve($this->protocol(), 'https://example.org/schema.json');
        $endpoints = collect($resolved['endpoints'])->keyBy('key');
        $search = $endpoints['search'];

        $this->assertMeidamDocument($search['request']['example']);
        $this->assertNotSame('misionmascota.org', $search['request']['example']['found_pet']['origin']['publisher'], 'A search request comes from a partner.');
        $this->assertArrayNotHasKey('name', $search['request']['example']['pet'], 'A finder rarely knows the name.');

        foreach ([
            $endpoints['case']['response']['example'],
            $endpoints['cases']['response']['example']['data'][0],
            $endpoints['changes']['response']['example']['changes'][0]['document'],
            $search['response']['example']['candidates'][0]['document'],
        ] as $document) {
            $this->assertMeidamDocument($document);
        }

        foreach ([$endpoints['matches']['request']['example']['case'], $endpoints['matches']['request']['example']['candidate'], $endpoints['changes']['response']['example']['changes'][1]['origin']] as $origin) {
            $this->assertDocumented('0.3.0', 'origin', $origin);
        }

        $this->assertSame($search['request']['example']['found_pet']['origin'], $endpoints['matches']['request']['example']['candidate']);
        $this->assertArrayNotHasKey('photos', $search['response']['example']['candidates'][0]['document']['pet']);
        $this->assertLessThanOrEqual(20, count($search['response']['example']['candidates']));
        $this->assertNotEmpty($endpoints['media']['response']['example']['photos']);
        $this->assertSame(
            $endpoints['case']['response']['example']['lost_pet']['origin'],
            $endpoints['changes']['response']['example']['changes'][0]['origin'],
        );

        $examples = json_encode($resolved['endpoints'], JSON_UNESCAPED_UNICODE);

        foreach (['contact', 'phone', 'email', 'whatsapp'] as $key) {
            $this->assertStringNotContainsString('"'.$key, $examples, "An endpoint example carries {$key}.");
        }
    }

    public function test_the_protocol_targets_a_released_data_version_with_origin_and_photos(): void
    {
        $data = app(MeidamStandard::class)->read($this->protocol()['data_version']);

        $this->assertNotNull($data);
        $this->assertContains('origin', array_column($data['entities'], 'key'));
        $this->assertContains('photo', array_column($data['entities'], 'key'));
    }

    public function test_the_obligations_keep_the_agreed_safeguards(): void
    {
        $obligations = implode(' ', $this->protocol()['obligations']);

        $this->assertStringContainsString('nunca datos de contacto', $obligations);
        $this->assertStringContainsString('24 horas', $obligations);
        $this->assertStringContainsString('tres decimales', $obligations);
        $this->assertStringContainsString('20 candidatos', $obligations);
        $this->assertStringContainsString('revisión humana', $obligations);
    }

    /**
     * @return array<string, mixed>
     */
    private function protocol(): array
    {
        return app(MeidamExchange::class)->read('0.2.0');
    }
}
