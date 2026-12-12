<?php

namespace Tests\Feature\ReviewLists;

use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * The photo swap is an anonymous Blade component: no class to cover.
 */
#[CoversNothing]
class ReviewListPhotoSwapTest extends TestCase
{
    public function test_several_photos_become_one_that_swaps_on_tap(): void
    {
        $view = $this->blade('<x-review-lists.photo-swap :photo-urls="$urls" label="Perdido" />', [
            'urls' => ['https://example.test/a.jpg', 'https://example.test/b.jpg', 'https://example.test/c.jpg'],
        ]);

        $view->assertSee('Ver la foto siguiente: Perdido')
            ->assertSee('@click="current = (current + 1) % urls.length"', false)
            ->assertSee('Foto 1 de 3: Perdido')
            ->assertSee('Foto 3 de 3: Perdido')
            ->assertSee('1/3')
            ->assertSee('Ver en grande');

        /* Only the first photo is visible before Alpine boots. */
        $this->assertSame(2, substr_count((string) $view, 'motion-safe:duration-300 opacity-0'));
    }

    public function test_a_single_photo_stays_a_plain_link(): void
    {
        $this->blade('<x-review-lists.photo-swap :photo-urls="$urls" label="Encontrado" />', [
            'urls' => ['https://example.test/a.jpg'],
        ])
            ->assertSee('href="https://example.test/a.jpg"', false)
            ->assertSee('Foto: Encontrado')
            ->assertDontSee('Ver la foto siguiente')
            ->assertDontSee('x-data', false);
    }
}
