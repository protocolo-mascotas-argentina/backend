<?php

namespace Tests\Feature;

use App\Http\Controllers\ListingSeenController;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Feed\WallFilters;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ListingSeenController::class)]
class ListingSeenControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        SeenPet::query()->update(['status' => PostStatus::EXPIRED->value]);
    }

    public function test_fetch_lists_active_seen_pets_for_any_species(): void
    {
        $dog = SeenPet::factory()->create(['species' => Species::DOG->value]);
        $cat = SeenPet::factory()->create(['species' => Species::CAT->value]);

        $response = $this->postJson(route('api.listing.seen.fetch'), [
            'pet_species' => Species::ANY->value,
            'page' => 1,
            'page_size' => 10,
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $this->assertEqualsCanonicalizing(
            [$dog->id, $cat->id],
            collect($response->json('pets'))->pluck('post_id')->all(),
        );
    }

    public function test_fetch_filters_by_species(): void
    {
        $dog = SeenPet::factory()->create(['petable_id' => Pet::factory()->create(['species' => Species::DOG->value])->id]);
        SeenPet::factory()->create(['petable_id' => Pet::factory()->create(['species' => Species::CAT->value])->id]);

        $response = $this->withUnencryptedCookie(WallFilters::COOKIE, json_encode(['s' => Species::DOG->value]))
            ->withCredentials()
            ->postJson(route('api.listing.seen.fetch'));

        $response->assertOk();
        $this->assertSame([$dog->id], collect($response->json('pets'))->pluck('post_id')->all());
    }

    public function test_fetch_skips_inactive_posts_and_orders_newest_first(): void
    {
        $older = SeenPet::factory()->create(['created_at' => now()->subDays(3)]);
        $newer = SeenPet::factory()->create(['created_at' => now()->subDay()]);
        SeenPet::factory()->create(['status' => PostStatus::EXPIRED->value]);

        $response = $this->postJson(route('api.listing.seen.fetch'), [
            'pet_species' => Species::ANY->value,
        ]);

        $response->assertOk();
        $this->assertSame([$newer->id, $older->id], collect($response->json('pets'))->pluck('post_id')->all());
        $response->assertJsonPath('has_more', false);
    }

    public function test_fetch_skips_posts_whose_pet_no_longer_exists(): void
    {
        $kept = SeenPet::factory()->create();
        $orphan = SeenPet::factory()->create();
        $orphan->petable->forceDelete();

        $response = $this->postJson(route('api.listing.seen.fetch'), [
            'pet_species' => Species::ANY->value,
        ]);

        $response->assertOk();
        $this->assertSame([$kept->id], collect($response->json('pets'))->pluck('post_id')->all());
    }
}
