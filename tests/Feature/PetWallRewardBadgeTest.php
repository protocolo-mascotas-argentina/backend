<?php

namespace Tests\Feature;

use App\Enums\FinderRewardPreference;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use App\View\Components\PetWallTile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetWallTile::class)]
class PetWallRewardBadgeTest extends TestCase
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

    /**
     * A badge on the grid would let scammers skim for posts worth targeting, so
     * the tile only hands the flag to the quick view opened on click.
     */
    public function test_home_tile_shows_no_reward_badge_but_feeds_the_quick_view(): void
    {
        $rewarded = $this->activeLostPet(['reward_optin' => true, 'reward_amount' => 75000]);
        $plain = $this->activeLostPet(['reward_optin' => false]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $rewardedTile = $this->tileMarkup($html, $rewarded->petable_id);

        $this->assertStringContainsString('data-reward="1"', $rewardedTile);
        $this->assertStringNotContainsString('Recompensa', $rewardedTile);
        $this->assertStringNotContainsString('75.000', $html);
        $this->assertStringContainsString('data-reward=""', $this->tileMarkup($html, $plain->petable_id));
        $this->assertStringContainsString('Hay Recompensa', $html);
    }

    /**
     * A found post's reward is what the finder would accept, not an offer: it
     * must never be advertised, not even in the quick view.
     */
    public function test_home_never_flags_a_found_post_reward_preference(): void
    {
        $found = FoundPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'bumped_at' => now(),
            'reward_optin' => true,
            'reward_type' => FinderRewardPreference::OnReunion,
            'reward_amount' => 30000,
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('data-reward=""', $this->tileMarkup($html, $found->petable_id));
    }

    public function test_masonry_shows_no_reward_badge(): void
    {
        $this->activeLostPet(['reward_optin' => true, 'reward_amount' => 75000]);

        $this->actingAs(User::factory()->create())
            ->get(route('browse-pets.masonry'))
            ->assertOk()
            ->assertDontSee('Recompensa')
            ->assertDontSee('75.000');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function activeLostPet(array $attributes = []): LostPet
    {
        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'bumped_at' => now(),
            ...$attributes,
        ]);
    }

    private function tileMarkup(string $html, int $mmn): string
    {
        $start = strrpos(substr($html, 0, (int) strpos($html, 'data-mmn="'.$mmn.'"')), '<a ');

        return substr($html, (int) $start, (int) strpos($html, '</a>', (int) $start) - (int) $start);
    }
}
