<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class ThemeScriptTest extends TestCase
{
    use DatabaseTransactions;

    public function test_landing_layout_sets_dark_class_and_daisyui_theme(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee("classList.toggle('dark', isDark)", false);
        $response->assertSee("isDark ? 'mmdark' : 'mm'", false);
    }

    public function test_guest_layout_sets_dark_class_and_daisyui_theme(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee("classList.toggle('dark', isDark)", false);
        $response->assertSee("isDark ? 'mmdark' : 'mm'", false);
    }
}
