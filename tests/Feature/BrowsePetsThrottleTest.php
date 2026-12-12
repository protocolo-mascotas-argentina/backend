<?php

namespace Tests\Feature;

use App\Exceptions\Handler;
use App\Http\Controllers\BrowsePetsController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(BrowsePetsController::class)]
#[CoversClass(Handler::class)]
class BrowsePetsThrottleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_browse_allows_three_requests_per_minute(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->get(route('browse-pets.index'))->assertStatus(200);
        }
    }

    public function test_browse_returns_429_after_limit(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->get(route('browse-pets.index'));
        }

        $this->get(route('browse-pets.index'))->assertStatus(429);
    }

    public function test_browse_throttle_response_includes_retry_after_header(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->get(route('browse-pets.index'));
        }

        $response = $this->get(route('browse-pets.index'));

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
    }

    public function test_browser_request_over_the_limit_gets_the_html_page(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->get(route('browse-pets.index'));
        }

        $response = $this->get(route('browse-pets.index'));

        $response->assertStatus(429);
        $this->assertStringStartsWith('text/html', (string) $response->headers->get('Content-Type'));
        $response->assertSee('Demasiadas solicitudes - Misión Mascota', false);
    }

    public function test_json_request_over_the_limit_gets_json(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->getJson(route('browse-pets.index'));
        }

        $this->getJson(route('browse-pets.index'))
            ->assertStatus(429)
            ->assertJsonPath('message', 'Demasiadas solicitudes. Por favor, intentá en unos segundos.');
    }
}
