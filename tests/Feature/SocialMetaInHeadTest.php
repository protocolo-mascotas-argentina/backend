<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A block element inside <head> closes it: the browser is forgiving about it,
 * but every scraper then finds the Open Graph tags in the body and ignores
 * them. Facebook reports exactly that as an inferred og:image.
 */
#[CoversNothing]
class SocialMetaInHeadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function publicPages(): array
    {
        return [
            'home' => ['/'],
            'idm landing' => ['/credencial'],
        ];
    }

    #[DataProvider('publicPages')]
    public function test_the_open_graph_tags_are_inside_the_head(string $path): void
    {
        $response = $this->get($path);

        $response->assertOk();

        $head = Str::before($response->getContent(), '</head>');

        $this->assertStringContainsString('og:image', $head, 'The social card must be declared inside <head>.');
        $this->assertStringNotContainsString('<div', $head, 'A <div> in <head> closes it and orphans every tag after it.');
        $this->assertStringNotContainsString('<body', $head);
    }
}
