<?php

namespace Tests\Feature;

use App\View\Components\Ui\Button;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(Button::class)]
class UiButtonComponentTest extends TestCase
{
    public function test_it_renders_a_button_by_default(): void
    {
        $html = Blade::render('<x-ui.button>Guardar</x-ui.button>');

        $this->assertStringContainsString('<button type="button"', $html);
        $this->assertStringContainsString('dui-btn dui-btn-primary', $html);
        $this->assertStringContainsString('Guardar', $html);
    }

    public function test_it_renders_an_anchor_when_href_is_given(): void
    {
        $html = Blade::render('<x-ui.button href="/admin" variant="secondary" size="sm">Panel</x-ui.button>');

        $this->assertStringContainsString('<a href="/admin"', $html);
        $this->assertStringContainsString('dui-btn dui-btn-secondary dui-btn-sm', $html);
    }

    public function test_it_supports_outline_and_merges_extra_classes(): void
    {
        $html = Blade::render('<x-ui.button variant="neutral" :outline="true" class="mt-4">Cancelar</x-ui.button>');

        $this->assertStringContainsString('dui-btn-outline', $html);
        $this->assertStringContainsString('mt-4', $html);
    }

    public function test_it_forwards_the_submit_type(): void
    {
        $html = Blade::render('<x-ui.button type="submit">Enviar</x-ui.button>');

        $this->assertStringContainsString('<button type="submit"', $html);
    }
}
