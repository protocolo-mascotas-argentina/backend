<?php

namespace Tests\Feature;

use App\Http\Controllers\DevelopersController;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DevelopersController::class)]
class DevelopersSourceRepositoriesTest extends TestCase
{
    public function test_developers_page_lists_the_site_and_app_repositories(): void
    {
        config([
            'biz.source_code_url' => 'https://git.example.org/fork/backend',
            'services.mobile_app.source_url' => 'https://git.example.org/fork/app',
        ]);

        $this->get(route('developers.index'))
            ->assertOk()
            ->assertSee('data-source-repositories', false)
            ->assertSee('Código abierto')
            ->assertSee('href="https://git.example.org/fork/backend"', false)
            ->assertSee('git.example.org/fork/backend</a>', false)
            ->assertSee('href="https://git.example.org/fork/app"', false);
    }

    public function test_an_unset_repository_is_left_out(): void
    {
        config([
            'biz.source_code_url' => 'https://git.example.org/fork/backend',
            'services.mobile_app.source_url' => '',
        ]);

        $this->get(route('developers.index'))
            ->assertOk()
            ->assertSee('href="https://git.example.org/fork/backend"', false)
            ->assertDontSee('App para el celular');
    }

    public function test_the_section_is_hidden_when_no_repository_is_set(): void
    {
        config(['biz.source_code_url' => '', 'services.mobile_app.source_url' => '']);

        $this->get(route('developers.index'))
            ->assertOk()
            ->assertDontSee('data-source-repositories', false);
    }
}
