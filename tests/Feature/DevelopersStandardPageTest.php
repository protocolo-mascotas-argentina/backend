<?php

namespace Tests\Feature;

use App\Http\Controllers\DevelopersController;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Standards\MeidamMarkdown;
use App\Services\Standards\MeidamStandard;
use App\Utils\Enums\CoatPattern;
use App\Utils\Enums\Collar;
use App\Utils\Enums\EarType;
use App\Utils\Enums\Gender;
use App\Utils\Enums\IdTag;
use App\Utils\Enums\Neutered;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Source;
use App\Utils\Enums\Species;
use App\Utils\Enums\TailType;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\AssertsMeidamDocuments;
use Tests\TestCase;

#[CoversClass(DevelopersController::class)]
#[CoversClass(MeidamStandard::class)]
#[CoversClass(MeidamMarkdown::class)]
class DevelopersStandardPageTest extends TestCase
{
    use AssertsMeidamDocuments;

    /**
     * The enum each enumerated pet field is stored as.
     *
     * @var array<string, class-string<\BackedEnum>>
     */
    private const array ENUM_FIELDS = [
        'species' => Species::class,
        'gender' => Gender::class,
        'is_neutered' => Neutered::class,
        'coat_pattern' => CoatPattern::class,
        'tail_type' => TailType::class,
        'ear_type' => EarType::class,
        'collar' => Collar::class,
        'idtag' => IdTag::class,
    ];

    /**
     * The post model each case structure is stored as.
     *
     * @var array<string, class-string<LostPet|FoundPet|SeenPet>>
     */
    private const array CASE_MODELS = [
        'lost_pet' => LostPet::class,
        'found_pet' => FoundPet::class,
        'seen_pet' => SeenPet::class,
    ];

    /**
     * Stored columns that must never reach an open exchange document: contact
     * routes, private reward terms, moderation notes and exact addresses.
     *
     * @var list<string>
     */
    private const array SENSITIVE_FIELDS = [
        'token', 'contact_id', 'user_id', 'privacy_level', 'reserved_details', 'additional_notes',
        'reward_type', 'reward_amount', 'reward_text', 'payment_url', 'mp_preapproval_id',
        'title', 'number', 'floor', 'apt', 'extra', 'phone', 'notes', 'formatted_address', 'geocoding_response',
    ];

    public function test_the_developers_landing_points_to_the_standard(): void
    {
        $this->get(route('developers.index'))
            ->assertOk()
            ->assertSee('MEIDAM-AR')
            ->assertSee(route('developers.standard'), false)
            ->assertSee(config('biz.meidam.repository_url'), false)
            ->assertSee('noindex', false);
    }

    public function test_the_standard_page_shows_metadata_fields_and_spanish_labels(): void
    {
        $this->get(route('developers.standard', ['version' => '0.1.0']))
            ->assertOk()
            ->assertSee('Modelo Estándar de Intercambio de Datos Abiertos de Mascotas de Argentina')
            ->assertSee('0.1.0')
            ->assertSee('2026-11-19')
            ->assertSee('CC BY 4.0')
            ->assertSee('Borrador')
            ->assertSee('coat_pattern')
            ->assertSee('Atigrado / brindle')
            ->assertSee('obsoleto')
            ->assertSee(route('developers.standard.schema', ['version' => '0.1.0']), false)
            ->assertSee(config('biz.meidam.repository_url'), false)
            ->assertSee('noindex', false);
    }

    public function test_a_released_version_keeps_its_own_url(): void
    {
        $this->get(route('developers.standard', ['version' => '0.1.0']))
            ->assertOk()
            ->assertSee('0.1.0');
    }

    public function test_an_unknown_version_is_not_found(): void
    {
        $this->get('/desarrolladores/estandar/9.9.9')->assertNotFound();
        $this->get('/desarrolladores/estandar/9.9.9/pet.schema.json')->assertNotFound();
        $this->get('/desarrolladores/estandar/latest')->assertNotFound();
    }

    public function test_the_json_schema_describes_the_envelope_and_the_pet(): void
    {
        $response = $this->get(route('developers.standard.schema', ['version' => '0.1.0']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/schema+json');

        $schema = $response->json();

        $this->assertSame('https://json-schema.org/draft/2020-12/schema', $schema['$schema']);
        $this->assertSame(route('developers.standard.schema', ['version' => '0.1.0']), $schema['$id']);
        $this->assertSame(['const' => '0.1.0'], $schema['properties']['meidam_version']);
        $this->assertSame(['species'], $schema['$defs']['pet']['required']);
        $this->assertSame(['type' => 'null'], $schema['$defs']['pet']['properties']['gender']['anyOf'][1]);
        $this->assertSame('#/$defs/palette_coat', $schema['$defs']['pet']['properties']['coat_color_1']['anyOf'][0]['$ref']);
    }

    public function test_the_json_schema_alone_says_what_every_code_means(): void
    {
        $schema = $this->get(route('developers.standard.schema', ['version' => '0.1.0']))->json();
        $pet = $schema['$defs']['pet']['properties'];

        $this->assertSame([['const' => 'D', 'title' => 'Perro'], ['const' => 'C', 'title' => 'Gato']], $pet['species']['oneOf']);
        $this->assertSame('Especie', $pet['species']['title']);
        $this->assertContains(['const' => 'M', 'title' => 'Macho'], $pet['gender']['anyOf'][0]['oneOf']);
        $this->assertSame('Unidad: kg. Hasta dos decimales.', $pet['weight_kg']['anyOf'][0]['description']);
        $this->assertTrue($pet['tail_length']['anyOf'][0]['deprecated']);
        $this->assertStringContainsString('usar tail_type', $pet['tail_length']['anyOf'][0]['description']);
        $this->assertContains(['const' => '#000000', 'title' => 'Negro'], $schema['$defs']['palette_coat']['oneOf']);
        $this->assertStringContainsString('No reportado', $schema['description']);
        $this->assertStringContainsString('Observado, no determinable', $schema['description']);
    }

    public function test_the_page_advertises_its_machine_readable_versions(): void
    {
        $this->get(route('developers.standard', ['version' => '0.1.0']))
            ->assertOk()
            ->assertSee('<link rel="alternate" type="application/schema+json" href="'.route('developers.standard.schema', ['version' => '0.1.0']).'"', false)
            ->assertSee('<link rel="alternate" type="text/markdown" href="'.route('developers.standard', ['version' => '0.1.0']).'.md"', false);
    }

    public function test_the_md_url_serves_the_standard_as_plain_markdown(): void
    {
        $response = $this->get('/desarrolladores/estandar/0.1.0.md')->assertOk();

        $this->assertStringStartsWith('text/markdown', $response->headers->get('Content-Type'));

        $markdown = $response->getContent();

        $this->assertStringStartsWith('# MEIDAM-AR 0.1.0', $markdown);
        $this->assertStringContainsString('| `species` **requerido** | string | Especie | `D` Perro · `C` Gato |', $markdown);
        $this->assertStringContainsString('`tail_length` *obsoleto*', $markdown);
        $this->assertStringContainsString('- `#E5AA70` Arena / Beige', $markdown);
        $this->assertStringContainsString('"meidam_version": "0.1.0"', $markdown);
        $this->assertStringNotContainsString('<html', $markdown);
    }

    public function test_agents_asking_for_markdown_get_it_without_the_suffix(): void
    {
        $this->get(route('developers.standard'), ['Accept' => 'text/markdown'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertSee('# MEIDAM-AR 0.3.0', false);

        $this->get(route('developers.standard'), ['User-Agent' => 'Mozilla/5.0 (compatible; ClaudeBot/1.0)'])
            ->assertOk()
            ->assertSee('# MEIDAM-AR 0.3.0', false);
    }

    public function test_an_unknown_version_is_not_found_as_markdown_either(): void
    {
        $this->get('/desarrolladores/estandar/9.9.9.md')->assertNotFound();
    }

    public function test_the_latest_version_documents_the_three_case_structures(): void
    {
        $this->get(route('developers.standard'))
            ->assertOk()
            ->assertSee('0.2.0')
            ->assertSee('Mascota perdida')
            ->assertSee('Mascota encontrada')
            ->assertSee('Mascota avistada')
            ->assertSee('Excluyente')
            ->assertSee('href="#seen_pet"', false)
            ->assertSee('Estructura anidada')
            ->assertSee('href="#location"', false)
            ->assertSee('Ejemplos')
            ->assertSee('&quot;seen_pet&quot;: {', false);
    }

    public function test_a_version_without_cases_keeps_its_single_example(): void
    {
        $this->get(route('developers.standard', ['version' => '0.1.0']))
            ->assertOk()
            ->assertSee('Estás viendo la versión 0.1.0')
            ->assertDontSee('Ejemplos')
            ->assertDontSee('Mascota perdida');
    }

    public function test_the_json_schema_offers_one_case_structure_per_type(): void
    {
        $schema = $this->get(route('developers.standard.schema', ['version' => '0.2.0']))->assertOk()->json();

        $this->assertSame(['const' => '0.2.0'], $schema['properties']['meidam_version']);
        $this->assertSame(['$ref' => '#/$defs/pet'], $schema['properties']['pet']);
        $this->assertSame(['$ref' => '#/$defs/lost_pet'], $schema['properties']['lost_pet']);
        $this->assertSame(['$ref' => '#/$defs/found_pet'], $schema['properties']['found_pet']);
        $this->assertSame(['$ref' => '#/$defs/seen_pet'], $schema['properties']['seen_pet']);
        $this->assertArrayNotHasKey('location', $schema['properties']);
        $this->assertEqualsCanonicalizing([
            ['required' => ['found_pet', 'lost_pet']],
            ['required' => ['found_pet', 'seen_pet']],
            ['required' => ['lost_pet', 'seen_pet']],
        ], $schema['not']['anyOf']);

        $lost = $schema['$defs']['lost_pet'];

        $this->assertSame(['status', 'lost_at', 'location'], $lost['required']);
        $this->assertArrayNotHasKey('type', $lost['properties']);
        $this->assertContains(['const' => 'INSTAGRAM', 'title' => 'Instagram'], $lost['properties']['source']['anyOf'][0]['oneOf']);
        $this->assertSame('#/$defs/location', $lost['properties']['location']['$ref']);
        $this->assertContains(['const' => 'U', 'title' => 'No contactable'], $lost['properties']['status']['oneOf']);
        $this->assertSame(['state'], $schema['$defs']['location']['required']);
        $this->assertSame('^[A-Z]{2}$', $schema['$defs']['location']['properties']['country']['anyOf'][0]['pattern']);
        $this->assertSame(-90, $schema['$defs']['location']['properties']['lat']['anyOf'][0]['minimum']);
        $this->assertArrayNotHasKey('reward_optin', $schema['$defs']['found_pet']['properties']);
    }

    public function test_the_markdown_carries_the_cases_and_one_example_per_type(): void
    {
        $markdown = $this->get('/desarrolladores/estandar/0.2.0.md')->assertOk()->getContent();

        $this->assertStringContainsString('## `lost_pet` · Mascota perdida', $markdown);
        $this->assertStringContainsString('Excluyente: un documento no la lleva junto a `found_pet` ni `seen_pet`.', $markdown);
        $this->assertStringContainsString('Estructura anidada: no es una clave del documento.', $markdown);
        $this->assertStringContainsString('| `location` **requerido** | object | Lugar de la pérdida | Estructura `location` |', $markdown);
        $this->assertStringContainsString('## Ejemplos', $markdown);
        $this->assertStringContainsString('### Mascota avistada', $markdown);
        $this->assertSame(3, substr_count($markdown, '"meidam_version": "0.2.0"'));
    }

    public function test_cases_carry_their_origin_and_pets_their_photos(): void
    {
        $schema = $this->get(route('developers.standard.schema', ['version' => '0.3.0']))->assertOk()->json();

        foreach (array_keys(self::CASE_MODELS) as $entity) {
            $this->assertContains('origin', $schema['$defs'][$entity]['required']);
            $this->assertSame('#/$defs/origin', $schema['$defs'][$entity]['properties']['origin']['$ref']);
        }

        $this->assertSame(['publisher', 'id', 'url'], $schema['$defs']['origin']['required']);
        $this->assertSame('hostname', $schema['$defs']['origin']['properties']['publisher']['format']);
        $this->assertArrayNotHasKey('origin', $schema['properties']);
        $this->assertArrayNotHasKey('photo', $schema['properties']);
        $this->assertSame(
            ['type' => 'array', 'items' => ['$ref' => '#/$defs/photo'], 'maxItems' => 10],
            array_diff_key($schema['$defs']['pet']['properties']['photos']['anyOf'][0], array_flip(['title', 'description'])),
        );
        $this->assertStringContainsString('nunca forman parte del estándar', $schema['description']);
    }

    public function test_the_page_and_markdown_show_origin_and_photos(): void
    {
        $this->get(route('developers.standard'))
            ->assertOk()
            ->assertSee('0.3.0')
            ->assertSee('href="#origin"', false)
            ->assertSee('href="#photo"', false)
            ->assertSee('Lista de');

        $markdown = $this->get('/desarrolladores/estandar/0.3.0.md')->assertOk()->getContent();

        $this->assertStringContainsString('| `photos` | array | Fotos | Lista de `photo`, hasta 10.', $markdown);
        $this->assertStringContainsString('| `origin` **requerido** | object | Origen del caso | Estructura `origin` |', $markdown);
    }

    public function test_every_documented_field_is_a_real_pet_attribute(): void
    {
        $unknown = $this->meidamFields('pet')->keys()->diff(['photos'])->diff((new Pet)->getFillable());

        $this->assertEmpty($unknown, 'Documented but not on Pet: '.$unknown->implode(', '));
    }

    public function test_every_documented_case_field_is_a_real_post_attribute(): void
    {
        foreach (self::CASE_MODELS as $entity => $model) {
            $post = new $model;
            $unknown = $this->meidamFields($entity)->keys()
                ->diff(['location', 'origin'])
                ->diff([...$post->getFillable(), ...array_keys($post->getCasts())]);

            $this->assertEmpty($unknown, "Documented in {$entity} but not on {$model}: ".$unknown->implode(', '));
        }

        $unknown = $this->meidamFields('location')->keys()->diff((new Location)->getFillable());

        $this->assertEmpty($unknown, 'Documented but not on Location: '.$unknown->implode(', '));
    }

    public function test_documented_enum_values_are_the_stored_ones(): void
    {
        foreach (self::ENUM_FIELDS as $name => $enum) {
            $this->assertMatchesEnum($this->meidamFields('pet')[$name], $enum);
        }

        foreach (self::CASE_MODELS as $entity => $model) {
            $this->assertMatchesEnum($this->meidamFields($entity)['status'], PostStatus::class);
            $this->assertMatchesEnum($this->meidamFields($entity)['source'], Source::class);
        }
    }

    public function test_case_structures_are_named_after_their_models(): void
    {
        foreach (self::CASE_MODELS as $entity => $model) {
            $this->assertSame(str((new $model)->getTable())->singular()->toString(), $entity);
            $this->assertArrayHasKey((new $model)->kind()->dateColumn(), $this->meidamFields($entity)->all());
        }
    }

    public function test_no_sensitive_column_is_documented(): void
    {
        foreach ([...array_keys(self::CASE_MODELS), 'location'] as $entity) {
            $leaked = $this->meidamFields($entity)->keys()->intersect(self::SENSITIVE_FIELDS);

            $this->assertEmpty($leaked, "{$entity} documents sensitive ".$leaked->implode(', '));
        }

        $this->assertArrayNotHasKey('reward_optin', $this->meidamFields('found_pet')->all(), 'A finder accepting a reward is private.');
        $this->assertArrayNotHasKey('reward_optin', $this->meidamFields('seen_pet')->all(), 'A finder accepting a reward is private.');
    }

    public function test_documented_provinces_are_the_configured_ones(): void
    {
        $this->assertSame(array_keys(config('biz.geo.states')), array_column($this->meidamFields('location')['state']['values'], 'code'));
    }

    public function test_documented_palettes_are_the_configured_ones(): void
    {
        foreach ($this->meidamStandard()['palettes'] as $key => $colors) {
            $this->assertSame(config("biz.colors.{$key}"), array_column($colors, 'code'), "Palette {$key} drifted.");
        }
    }

    public function test_every_example_only_uses_documented_fields_and_values(): void
    {
        foreach (app(MeidamStandard::class)->versions() as $version) {
            foreach ($this->meidamStandard($version)['entities'] as $entity) {
                if (isset($entity['example'])) {
                    $this->assertDocumented($version, $entity['key'], $entity['example']);
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  class-string<\BackedEnum>  $enum
     */
    private function assertMatchesEnum(array $field, string $enum): void
    {
        $documented = collect($field['values'])->pluck('code');
        $stored = collect($enum::cases())->pluck('value');

        $this->assertEmpty($documented->diff($stored), "{$field['name']} documents values {$enum} doesn't have.");

        if (method_exists($enum, 'label')) {
            foreach ($field['values'] as $value) {
                $this->assertSame($enum::from($value['code'])->label(), $value['label'], "{$field['name']}={$value['code']} label drifted.");
            }
        }
    }
}
