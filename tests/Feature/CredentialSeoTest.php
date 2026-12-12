<?php

namespace Tests\Feature;

use App\Http\Controllers\CredentialLandingController;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Services\Sitemap\SitemapBuilder;
use Database\Seeders\ServiceProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CredentialLandingController::class)]
class CredentialSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_carries_its_own_title_description_and_social_card(): void
    {
        $response = $this->get(route('credential.landing'));

        $response->assertOk()
            ->assertSee('<title>IDM · Identificación de Mascota (DNI extraoficial) - Misión Mascota</title>', false)
            ->assertSee('storage/site/opengraph/idm.png', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('name="twitter:image" content="'.asset('/storage/site/opengraph/idm.png').'"', false)
            ->assertSee('rel="canonical" href="'.route('credential.landing').'"', false)
            ->assertSee('content="index,follow,max-image-preview:large"', false)
            ->assertSee('dni de mascota', false);
    }

    public function test_the_hero_promises_a_digital_document_holding_the_pet_details(): void
    {
        $response = $this->get(route('credential.landing'));

        $response->assertOk()
            ->assertSee('Un documento digital')
            ->assertSee('más fácil va a ser reconocerla mañana')
            ->assertSee('/img/icons/tarjeta-de-identificacion.png', false);
    }

    public function test_the_landing_lists_what_the_document_is_good_for(): void
    {
        $response = $this->get(route('credential.landing'));

        $response->assertOk()
            ->assertSee('Para qué te sirve')
            ->assertSee('/img/icons/familia-mascota.png', false)
            ->assertSee('/img/icons/mejoras.png', false)
            ->assertSeeInOrder([
                'Tu declaración, con fecha cierta',
                'Sus fotos, guardadas',
                'Datos que sirven para compararla',
                'Alerta inmediata si se pierde',
                'Tus datos de contacto, bajo control',
                'Las mejoras que vengan',
            ], false);
    }

    public function test_the_included_features_carry_their_own_icons(): void
    {
        $response = $this->get(route('credential.landing'));

        $response->assertOk()
            ->assertSee('Qué incluye')
            ->assertSee('/img/icons/qr.png', false)
            ->assertSee('/img/icons/carnet-impreso-mascota.png', false)
            ->assertSee('/img/icons/escudo-de-seguridad.png', false)
            ->assertSee('/img/icons/peligro.png', false);
    }

    public function test_the_social_image_is_declared_with_its_own_dimensions(): void
    {
        $image = public_path('/storage/site/opengraph/idm.png');

        if (! is_file($image)) {
            $this->markTestSkipped('The IDM social card is not present on this checkout.');
        }

        [$width, $height] = getimagesize($image);

        $this->get(route('credential.landing'))
            ->assertOk()
            ->assertSee('property="og:image" content="'.asset('/storage/site/opengraph/idm.png').'"', false)
            ->assertSee('property="og:image:width" content="'.$width.'"', false)
            ->assertSee('property="og:image:height" content="'.$height.'"', false)
            ->assertSee('property="og:image:type" content="image/png"', false);
    }

    public function test_the_open_graph_locale_drops_the_php_charset_suffix(): void
    {
        config(['app.locale' => 'es_AR.utf8']);

        $this->get(route('credential.landing'))
            ->assertOk()
            ->assertSee('property="og:locale" content="es_AR"', false)
            ->assertDontSee('utf8', false);
    }

    public function test_every_credential_social_card_exists_on_disk(): void
    {
        foreach (['idm.png'] as $card) {
            $this->assertFileExists(
                public_path('/storage/site/opengraph/'.$card),
                'Scrapers infer their own image when the declared one 404s.'
            );
        }
    }

    public function test_the_landing_quotes_the_real_prices_in_its_structured_data(): void
    {
        $this->seed(ServiceProductSeeder::class);

        $response = $this->get(route('credential.landing'));

        $response->assertOk()
            ->assertSee('"@type":"Service"', false)
            ->assertSee('"price":"15000.00"', false)
            ->assertSee('"priceCurrency":"ARS"', false)
            ->assertDontSee('"price":"36000.00"', false);
    }

    public function test_each_form_carries_the_social_card_of_its_species(): void
    {
        $this->get(route('credential-dogs.create'))
            ->assertOk()
            ->assertSee('storage/site/opengraph/idm.png', false)
            ->assertSee('dni de perro', false);

        $this->get(route('credential-cats.create'))
            ->assertOk()
            ->assertSee('storage/site/opengraph/idm.png', false)
            ->assertSee('dni de gato', false);
    }

    public function test_an_issued_document_is_never_indexed(): void
    {
        $credential = PetCredential::factory()->forPet(Pet::factory()->create())->create();

        $this->get($credential->publicUrl())
            ->assertOk()
            ->assertSee('content="noindex,nofollow"', false);
    }

    public function test_the_landing_is_listed_in_the_sitemap(): void
    {
        $urls = array_map(
            fn ($tag): string => $tag->url,
            app(SitemapBuilder::class)->build()->getTags()
        );

        $this->assertContains(route('credential.landing'), $urls);
    }
}
