<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * The footer credit required by ANEXO-LICENCIA.md (clause 1.2) and the
 * AGPL source link.
 */
#[CoversNothing]
class SourceCodeLinkTest extends TestCase
{
    use DatabaseTransactions;

    private const string UPSTREAM = 'https://github.com/protocolo-mascotas-argentina/backend';

    private const string FORK = 'https://git.example.org/fork/mascotas';

    public function test_public_pages_credit_the_project_and_link_the_configured_source(): void
    {
        config(['biz.source_code_url' => self::FORK]);

        foreach ([route('how-it-works'), route('password.request')] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('href="'.self::UPSTREAM.'"', false)
                ->assertSee('Misión Mascota</a>', false)
                ->assertSee('AGPL-3.0')
                ->assertSee('href="'.self::FORK.'"', false);
        }
    }

    public function test_the_credit_stays_when_the_source_link_is_turned_off(): void
    {
        config(['biz.source_code_url' => '']);

        foreach ([route('how-it-works'), route('password.request')] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('href="'.self::UPSTREAM.'"', false)
                ->assertDontSee('código fuente');
        }
    }
}
