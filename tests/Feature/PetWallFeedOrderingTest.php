<?php

namespace Tests\Feature;

use App\Events\PostRenewed;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Feed\PetWallFeed;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetWallFeed::class)]
class PetWallFeedOrderingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        LostPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        FoundPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        SeenPet::query()->update(['status' => PostStatus::EXPIRED->value]);
    }

    public function test_new_posts_are_bumped_on_creation(): void
    {
        $post = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $this->assertNotNull($post->bumped_at);
        $this->assertTrue($post->bumped_at->equalTo($post->created_at));
    }

    public function test_wall_lists_the_newest_posts_first(): void
    {
        $old = $this->activeLostPet(daysAgo: 10);
        $recent = $this->activeLostPet(daysAgo: 2);
        $newest = $this->activeLostPet(daysAgo: 0);

        $this->assertSame(
            [$newest->id, $recent->id, $old->id],
            $this->wallOrder(LostPet::class),
        );
    }

    public function test_a_renewed_post_climbs_back_over_newer_ones(): void
    {
        $renewed = $this->activeLostPet(daysAgo: 20);
        $newer = $this->activeLostPet(daysAgo: 1);

        PostRenewed::dispatch(User::factory()->create(), null, $renewed);

        $this->assertSame(
            [$renewed->id, $newer->id],
            $this->wallOrder(LostPet::class),
        );
    }

    public function test_a_supported_post_climbs_back_over_newer_ones(): void
    {
        $supported = $this->activeLostPet(daysAgo: 20);
        $newer = $this->activeLostPet(daysAgo: 1);

        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('pet.support.toggle'), [
            'post_type' => 'lost',
            'post_id' => $supported->id,
        ])->assertOk();

        $this->assertSame(
            [$supported->id, $newer->id],
            $this->wallOrder(LostPet::class),
        );
    }

    public function test_removing_support_does_not_push_a_post_back_down(): void
    {
        $supported = $this->activeLostPet(daysAgo: 20);
        $newer = $this->activeLostPet(daysAgo: 1);

        $user = User::factory()->create();
        $payload = ['post_type' => 'lost', 'post_id' => $supported->id];

        $this->actingAs($user)->postJson(route('pet.support.toggle'), $payload)->assertOk();
        $this->actingAs($user)->postJson(route('pet.support.toggle'), $payload)->assertOk();

        $this->assertSame(
            [$supported->id, $newer->id],
            $this->wallOrder(LostPet::class),
        );
    }

    public function test_bumps_are_ordered_across_all_three_post_types(): void
    {
        $lost = $this->activeLostPet(daysAgo: 30);
        $found = FoundPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'created_at' => now()->subDays(3),
            'bumped_at' => now()->subDays(3),
        ]);
        $seen = SeenPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'created_at' => now()->subDay(),
            'bumped_at' => now()->subDay(),
        ]);

        $lost->recordBump();

        [$posts] = app(PetWallFeed::class)->chunk(null);

        $this->assertSame(
            [$lost->id, $seen->id, $found->id],
            $posts->map(fn ($post) => $post->id)->all(),
        );
    }

    public function test_cursor_pagination_follows_the_bumped_order_without_duplicates(): void
    {
        $perPage = 4;

        foreach (range(1, 10) as $day) {
            $this->activeLostPet(daysAgo: $day);
        }

        $feed = app(PetWallFeed::class);
        $seen = [];
        $cursor = null;

        do {
            [$posts, $cursor] = $feed->chunk($cursor, $perPage);
            $seen = array_merge($seen, $posts->map(fn ($post) => $post->id)->all());
        } while ($cursor !== null);

        $this->assertCount(10, $seen);
        $this->assertSame($seen, array_unique($seen));
        $this->assertSame($this->wallOrder(LostPet::class), $seen);
    }

    private function activeLostPet(int $daysAgo): LostPet
    {
        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'created_at' => now()->subDays($daysAgo),
            'bumped_at' => now()->subDays($daysAgo),
        ]);
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $modelClass
     * @return array<int, int>
     */
    private function wallOrder(string $modelClass): array
    {
        return $modelClass::query()
            ->where('status', PostStatus::ACTIVE->value)
            ->latestBumped()
            ->pluck('id')
            ->all();
    }
}
