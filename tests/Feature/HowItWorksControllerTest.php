<?php

namespace Tests\Feature;

use App\Http\Controllers\HowItWorksController;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(HowItWorksController::class)]
class HowItWorksControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_how_it_works_page_loads_successfully(): void
    {
        $response = $this->get(route('how-it-works'));

        $response->assertStatus(200);
    }

    public function test_how_it_works_page_contains_seo_meta(): void
    {
        $response = $this->get(route('how-it-works'));

        $response->assertStatus(200);
        $response->assertSee('Cómo Funciona', false);
        $response->assertSee('búsqueda de mascotas perdidas', false);
    }

    public function test_how_it_works_page_contains_key_sections(): void
    {
        $response = $this->get(route('how-it-works'));

        $response->assertStatus(200);
        $response->assertSee('Publicás tu caso', false);
        $response->assertSee('Comienza la búsqueda automática', false);
        $response->assertSee('Protegemos tus datos de contacto', false);
        $response->assertSee('¿Todavía no confiás?', false);
    }

    public function test_how_it_works_page_displays_approved_testimonials(): void
    {
        Cache::forget('how-it-works:testimonials');

        $testimonials = Testimonial::factory()->count(3)->create();
        $unapproved = Testimonial::factory()->unapproved()->create();

        $response = $this->get(route('how-it-works'));

        $response->assertStatus(200);
        $response->assertSee('Lo que dicen las familias', false);

        foreach ($testimonials as $testimonial) {
            $response->assertSee($testimonial->public_message, false);
        }

        $response->assertDontSee($unapproved->public_message, false);
    }

    public function test_how_it_works_page_excludes_testimonials_without_consent(): void
    {
        Cache::forget('how-it-works:testimonials');

        $withConsent = Testimonial::factory()->create();
        $withoutConsent = Testimonial::factory()->withoutConsent()->create();

        $response = $this->get(route('how-it-works'));

        $response->assertStatus(200);
        $response->assertSee($withConsent->public_message, false);
        $response->assertDontSee($withoutConsent->public_message, false);
    }

    public function test_how_it_works_page_hides_testimonials_section_when_none_exist(): void
    {
        Cache::forget('how-it-works:testimonials');

        $response = $this->get(route('how-it-works'));

        $response->assertStatus(200);
        $response->assertDontSee('Lo que dicen las familias', false);
    }

    public function test_how_it_works_page_caches_testimonials(): void
    {
        Cache::forget('how-it-works:testimonials');

        Testimonial::factory()->count(3)->create();

        $this->get(route('how-it-works'));

        $this->assertTrue(Cache::has('how-it-works:testimonials'));
    }
}
