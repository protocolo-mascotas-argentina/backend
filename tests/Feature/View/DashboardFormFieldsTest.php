<?php

namespace Tests\Feature\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * The dashboard form controls are shared by every admin form, so the behaviour
 * each screen stopped hand-rolling — old input, error state, required marker —
 * is asserted once here.
 */
#[CoversNothing]
class DashboardFormFieldsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Real requests get $errors from the web middleware; Blade::render() does not.
        $this->shareErrors([]);
    }

    public function test_an_input_renders_its_label_and_value(): void
    {
        $html = Blade::render(
            '<x-dashboard.input name="email" label="Email" value="hola@example.com" />'
        );

        $this->assertStringContainsString('Email', $html);
        $this->assertStringContainsString('value="hola@example.com"', $html);
        $this->assertStringContainsString('name="email"', $html);
        $this->assertStringNotContainsString('dui-input-error', $html);
    }

    public function test_an_input_prefers_old_input_over_the_model_value(): void
    {
        session()->put('_old_input', ['email' => 'tipeado@example.com']);
        request()->setLaravelSession(session()->driver());

        $html = Blade::render(
            '<x-dashboard.input name="email" label="Email" value="guardado@example.com" />'
        );

        $this->assertStringContainsString('value="tipeado@example.com"', $html);
    }

    public function test_a_required_input_marks_itself_and_shows_the_asterisk(): void
    {
        $html = Blade::render('<x-dashboard.input name="nombre" label="Nombre" required />');

        $this->assertStringContainsString('required', $html);
        $this->assertStringContainsString('text-error', $html);
    }

    public function test_a_control_shows_the_validation_message_for_its_field(): void
    {
        $this->shareErrors(['email' => 'El email es inválido.']);

        $html = Blade::render('<x-dashboard.input name="email" label="Email" />');

        $this->assertStringContainsString('El email es inválido.', $html);
        $this->assertStringContainsString('dui-input-error', $html);
    }

    public function test_a_control_ignores_errors_belonging_to_other_fields(): void
    {
        $this->shareErrors(['email' => 'El email es inválido.']);

        $html = Blade::render('<x-dashboard.input name="nombre" label="Nombre" />');

        $this->assertStringNotContainsString('El email es inválido.', $html);
        $this->assertStringNotContainsString('dui-input-error', $html);
    }

    public function test_a_select_marks_the_current_option(): void
    {
        $html = Blade::render(
            '<x-dashboard.select name="gender" label="Género" selected="F" :options="$options" />',
            ['options' => ['M' => 'Masculino', 'F' => 'Femenino']]
        );

        $this->assertMatchesRegularExpression('/<option value="F"[^>]*selected/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="M"[^>]*selected/', $html);
    }

    public function test_a_select_can_offer_an_empty_placeholder(): void
    {
        $html = Blade::render(
            '<x-dashboard.select name="tipo" placeholder="Todos" :options="$options" />',
            ['options' => ['a' => 'A']]
        );

        $this->assertStringContainsString('<option value="">Todos</option>', $html);
    }

    public function test_a_textarea_keeps_its_value_inside_the_tag(): void
    {
        $html = Blade::render(
            '<x-dashboard.textarea name="notas" label="Notas" value="Una nota" />'
        );

        $this->assertStringContainsString('>Una nota</textarea>', $html);
    }

    public function test_a_checkbox_starts_checked_when_asked(): void
    {
        $html = Blade::render(
            '<x-dashboard.checkbox name="activo" label="Activo" :checked="true" />'
        );

        $this->assertStringContainsString('checked', $html);
    }

    public function test_a_hint_renders_next_to_the_control(): void
    {
        $html = Blade::render(
            '<x-dashboard.input name="url" label="Enlace" hint="Debe empezar con https://" />'
        );

        $this->assertStringContainsString('Debe empezar con https://', $html);
    }

    /**
     * @param  array<string, string>  $messages
     */
    private function shareErrors(array $messages): void
    {
        $bag = new ViewErrorBag;
        $bag->put('default', new MessageBag($messages));

        View::share('errors', $bag);
    }
}
