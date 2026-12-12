<?php

namespace Tests\Unit\View\Components;

use App\Enums\PostRecency;
use App\Models\LostPet;
use App\View\Components\PetWallTile;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetWallTile::class)]
class PetWallTileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-13 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_recency_follows_the_event_date(): void
    {
        $post = (new LostPet)->forceFill(['lost_at' => now()->subDay(), 'created_at' => now()]);

        $this->assertSame(PostRecency::Yesterday, (new PetWallTile($post))->recency());
    }

    public function test_recency_falls_back_to_the_publication_date(): void
    {
        $post = (new LostPet)->forceFill(['lost_at' => null, 'created_at' => now()]);

        $this->assertSame(PostRecency::Today, (new PetWallTile($post))->recency());
    }

    public function test_an_old_post_has_no_recency(): void
    {
        $post = (new LostPet)->forceFill(['lost_at' => now()->subMonths(2)]);

        $this->assertNull((new PetWallTile($post))->recency());
    }

    public function test_a_boosted_post_omits_the_recency_badge(): void
    {
        $post = (new LostPet)->forceFill(['lost_at' => now()]);
        $post->setAttribute('_boosted', true);

        $this->assertNull((new PetWallTile($post))->recency());
    }
}
