<?php

namespace Tests\Feature;

use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * Publishing without paying is the default offer, so it has to be visible before
 * anyone starts a form — not only inside the contribution step at the end.
 */
#[CoversNothing]
class FreePostingMessagingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_landing_says_publishing_is_free_on_the_tile_not_in_a_banner(): void
    {
        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->get(route('home.full'));

        $response->assertDontSee('Publicar tu caso es sin cargo.');
        $response->assertSeeInOrder(['id="mm-wall"', 'Publicar tu caso', 'Sin cargo'], false);
    }

    public function test_publish_tile_carries_a_free_badge(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertSeeInOrder(['Publicar tu caso', 'Sin cargo'], false);
    }

    public function test_report_modal_says_it_upfront_before_choosing_a_type(): void
    {
        $response = $this->get(route('home.full'));

        $response->assertSee('Publicar es sin cargo');
        $response->assertSee('en los tres casos.');
        $response->assertSee('id="step2FreeNote"', false);
    }

    public function test_report_modal_explains_the_free_terms_per_flow(): void
    {
        $response = $this->get(route('home.full'));
        $content = $response->getContent();

        $this->assertStringContainsString('Publicar sin cargo con tu cuenta gratuita (una por cuenta).', $content);
        $this->assertStringContainsString('Publicar una mascota encontrada siempre es sin cargo.', $content);
    }

    public function test_lost_dog_form_leads_with_the_free_option(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('lost-dogs.create'));

        $response->assertStatus(200);
        $response->assertSee('Publicar es sin cargo.', false);
        $response->assertDontSee('Bono Contribución');
    }

    public function test_lost_cat_form_leads_with_the_free_option(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('lost-cats.create'));

        $response->assertStatus(200);
        $response->assertSee('Publicar es sin cargo.', false);
        $response->assertDontSee('Bono Contribución');
    }

    public function test_found_forms_say_it_before_the_form_starts(): void
    {
        $user = User::factory()->create();

        foreach (['found-dogs.create', 'found-cats.create'] as $route) {
            $response = $this->actingAs($user)->get(route($route));

            $response->assertStatus(200);
            $response->assertSee('Publicar es sin cargo.', false);
        }
    }

    public function test_seen_forms_already_say_they_are_free(): void
    {
        $this->actingAs(User::factory()->create())->get(route('seen-pets.create'))->assertSee('Es gratis');
        $this->get(route('quick-sighting.create'))->assertStatus(200);
    }
}
