<?php

namespace Tests\Feature;

use App\Http\Controllers\LandingController;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(LandingController::class)]
class LandingShopBannerTest extends TestCase
{
    public function test_autogestion_landing_displays_shop_banner_section(): void
    {
        $response = $this->get('/autogestion');

        $response
            ->assertOk()
            ->assertSee('App de Seguimiento')
            ->assertSee(route('seguimiento.index'), false)
            ->assertSee('Sumate con una compra y ayudanos a sostener la busqueda')
            ->assertSee(route('store.shop.index'), false)
            ->assertSee(asset('storage/site/sections/tienda/tienda-solidaria.jpg'), false);
    }
}
