<?php

namespace Tests\Feature;

use App\Http\Controllers\Store\CalcosController;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CalcosController::class)]
class CalcosControllerTest extends TestCase
{
    public function test_calcos_page_loads_successfully(): void
    {
        $response = $this->get(route('store.calcos.index'));

        $response->assertStatus(200);
        $response->assertSee('Calcos Adhesivas');
        $response->assertSee('WhatsApp');
    }

    public function test_calcos_page_displays_pricing_bundles(): void
    {
        $response = $this->get(route('store.calcos.index'));

        $response->assertStatus(200);
        $response->assertSee('Quiero 5 calcos');
        $response->assertSee('Quiero 10 calcos');
        $response->assertSee('Quiero 15 calcos');
    }

    public function test_calcos_page_contains_whatsapp_link(): void
    {
        $response = $this->get(route('store.calcos.index'));

        $response->assertStatus(200);
        $response->assertSee('wa.me', false);
    }

    public function test_instrucciones_page_loads_successfully(): void
    {
        $response = $this->get(route('store.calcos.instrucciones'));

        $response->assertStatus(200);
        $response->assertSee('Ya tengo mis calcos');
    }

    public function test_instrucciones_page_displays_registration_info(): void
    {
        $response = $this->get(route('store.calcos.instrucciones'));

        $response->assertStatus(200);
        $response->assertSee('vienen numeradas', false);
        $response->assertSee('Registrar un local');
    }

    public function test_instrucciones_page_displays_venue_rules(): void
    {
        $response = $this->get(route('store.calcos.instrucciones'));

        $response->assertStatus(200);
        $response->assertSee('Sin restricción', false);
        $response->assertSee('Consultanos antes');
        $response->assertSee('Veterinarias reconocidas');
    }

    public function test_instrucciones_page_contains_whatsapp_links(): void
    {
        $response = $this->get(route('store.calcos.instrucciones'));

        $response->assertStatus(200);
        $response->assertSee('wa.me', false);
        $response->assertSee('Quiero colaborar');
    }

    public function test_instrucciones_page_links_back_to_calcos_index(): void
    {
        $response = $this->get(route('store.calcos.instrucciones'));

        $response->assertStatus(200);
        $response->assertSee(route('store.calcos.index'), false);
    }
}
