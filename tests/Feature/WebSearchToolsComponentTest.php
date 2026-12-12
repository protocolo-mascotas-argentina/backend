<?php

namespace Tests\Feature;

use App\Enums\WebSearchFrequency;
use App\Enums\WebSearchIntent;
use App\Models\LostPet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class WebSearchToolsComponentTest extends TestCase
{
    use RefreshDatabase;

    private function render(LostPet $post): string
    {
        return Blade::render('<x-pet.web-search-tools :pet="$pet" />', ['pet' => $post->petable]);
    }

    public function test_trigger_button_renders_even_when_schedule_disabled(): void
    {
        config()->set('biz.web_search.enabled', true);
        $post = LostPet::factory()->create();

        $this->assertFalse($post->scheduleFor(WebSearchIntent::Origin)->enabled);

        $html = $this->render($post);

        $this->assertStringContainsString('Buscar ahora', $html);
        $this->assertStringContainsString('petWebSearchIntent(', $html);
        $this->assertStringContainsString(
            route('admin.pets.web-search.trigger', [$post->petable, WebSearchIntent::Origin->value]),
            $html
        );
        $this->assertStringContainsString('canRun: true', $html);
    }

    public function test_trigger_is_not_runnable_when_web_search_disabled_globally(): void
    {
        config()->set('biz.web_search.enabled', false);
        $post = LostPet::factory()->create();

        $html = $this->render($post);

        $this->assertStringContainsString('Buscar ahora', $html);
        $this->assertStringContainsString('canRun: false', $html);
        $this->assertStringContainsString('deshabilitada globalmente', $html);
    }

    public function test_schedule_state_renders_as_a_switch_instead_of_a_button_pair(): void
    {
        config()->set('biz.web_search.enabled', true);
        $post = LostPet::factory()->create();

        $html = $this->render($post);

        $this->assertStringContainsString('dui-toggle dui-toggle-sm dui-toggle-success', $html);
        $this->assertStringContainsString('Activar o desactivar la búsqueda', $html);
        $this->assertStringContainsString('Desactivada', $html);
        $this->assertStringNotContainsString('dui-btn-warning', $html);
    }

    public function test_a_schedule_that_never_ran_says_so(): void
    {
        config()->set('biz.web_search.enabled', true);
        $post = LostPet::factory()->create();

        $this->assertNull($post->scheduleFor(WebSearchIntent::Origin)->last_run_at);

        $html = $this->render($post);

        $this->assertStringContainsString('Última búsqueda', $html);
        $this->assertStringContainsString('Nunca', $html);
    }

    public function test_frequency_selector_offers_every_option(): void
    {
        config()->set('biz.web_search.enabled', true);
        $post = LostPet::factory()->create();

        $html = $this->render($post);

        $this->assertStringContainsString('dui-select dui-select-bordered dui-select-sm', $html);
        // daisyUI sizes selects with line-height == height, which clips the option text without this.
        $this->assertStringContainsString('leading-none', $html);

        foreach (WebSearchFrequency::options() as $value => $label) {
            $this->assertStringContainsString('value="'.$value.'"', $html);
            $this->assertStringContainsString($label, $html);
        }
    }
}
