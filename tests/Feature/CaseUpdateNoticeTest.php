<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(HomeController::class)]
class CaseUpdateNoticeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_landing_shows_the_case_update_notice(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertOk();
        $response->assertSee('Importante:');
        $response->assertSee('Actualizá el estado desde la ficha de tu caso');
        $response->assertSee('tus datos de contacto dejan de estar disponibles');
    }

    public function test_landing_notices_can_be_dismissed_and_remember_it(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertSee("localStorage.getItem('case_update_notice_dismissed')", false);
        $response->assertSee("localStorage.setItem('case_update_notice_dismissed', 'true')", false);
        $response->assertSee('aria-label="Cerrar"', false);
    }

    public function test_notice_does_not_expose_the_support_whatsapp(): void
    {
        $view = $this->blade('<x-case-update-notice />');

        $view->assertDontSee('wa.me', false);
        $view->assertDontSee('WhatsApp');
    }
}
