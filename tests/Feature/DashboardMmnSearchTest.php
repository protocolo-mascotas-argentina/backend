<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class DashboardMmnSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_topbar_offers_the_mmn_jump_widget(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('id="panel-mmn-search-form"', false);
        $response->assertSee('id="panel-mmn-case-number"', false);
        $response->assertSee('id="panel-mmn-error-message"', false);
        $response->assertSee('data-pet-route="'.route('pet.profile', ['pet' => 'PET_ID']).'"', false);
    }

    public function test_topbar_dropdowns_span_the_header_on_narrow_screens(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('dui-dropdown static sm:relative', false);
        $response->assertSee('dui-dropdown-content inset-x-3 top-full z-40 mt-2 w-auto', false);
        $response->assertSee('class="static shrink-0 sm:relative"', false);
        $response->assertSee('absolute inset-x-3 top-full z-50 mt-2 w-auto', false);
    }

    public function test_panel_topbar_ships_the_shared_mmn_search_script(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('handleMmnSearch', false);
        $response->assertSee('"formId":"panel-mmn-search-form"', false);
    }
}
