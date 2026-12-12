<?php

namespace Tests\Feature\Forms;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * The collar / id tag partial is shared between the public wizards, where the
 * answers are optional, and the admin pet editor, where they are required.
 */
#[CoversNothing]
class AccessoriesPartialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Normally shared by the session error-bag middleware.
        View::share('errors', new ViewErrorBag);
    }

    private function render(array $data = []): string
    {
        return view('forms.partials._accessories', array_merge([
            'collarColors' => ['negro' => '#000000'],
        ], $data))->render();
    }

    public function test_the_questions_are_optional_by_default(): void
    {
        $html = $this->render();

        $this->assertStringNotContainsString('required', $this->selectFor($html, 'collar'));
        $this->assertStringNotContainsString('required', $this->selectFor($html, 'idtag'));
    }

    public function test_require_choice_marks_both_questions_as_mandatory(): void
    {
        $html = $this->render(['requireChoice' => true]);

        $this->assertStringContainsString('required', $this->selectFor($html, 'collar'));
        $this->assertStringContainsString('required', $this->selectFor($html, 'idtag'));
    }

    private function selectFor(string $html, string $name): string
    {
        $from = (int) strpos($html, 'name="'.$name.'"');
        $rest = substr($html, $from);

        return substr($rest, 0, (int) strpos($rest, '</select>'));
    }
}
