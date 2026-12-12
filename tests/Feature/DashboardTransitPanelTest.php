<?php

namespace Tests\Feature;

use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Message;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\Dashboard\TransitPanel;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(TransitPanel::class)]
class DashboardTransitPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function holder(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['email_verified_at' => now()], $attributes));
    }

    protected function foundPet(User $user, array $attributes = []): FoundPet
    {
        return FoundPet::factory()->create(array_merge([
            'user_id' => $user->id,
            'status' => PostStatus::ACTIVE->value,
        ], $attributes));
    }

    protected function comparison(FoundPet $found, int $match, array $attributes = []): PetComparison
    {
        return PetComparison::create(array_merge([
            'lost_pet_id' => LostPet::factory()->create(['status' => PostStatus::ACTIVE->value])->id,
            'found_pet_id' => $found->id,
            'score' => $match,
            'match' => $match,
            'votes_balance' => 0,
            'version' => 1,
        ], $attributes));
    }

    public function test_each_post_carries_the_reunion_shortcut(): void
    {
        $user = $this->holder();
        $post = $this->foundPet($user);

        $posts = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('posts');

        $this->assertSame(
            route('pet.action.reunited.create', $post->petable_id),
            $posts[0]['reunionUrl'],
        );
    }

    public function test_the_panel_shows_the_holders_active_found_posts(): void
    {
        $user = $this->holder();
        $this->foundPet($user, ['pet_name' => 'Nina', 'found_at' => now()->subDays(4)]);
        $this->foundPet($user, ['pet_name' => 'Vencida', 'status' => PostStatus::EXPIRED->value]);
        $this->foundPet($this->holder(), ['pet_name' => 'De otra persona']);

        $posts = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('posts');

        $this->assertCount(1, $posts);
        $this->assertSame('Nina', $posts[0]['name']);
        $this->assertSame(4, $posts[0]['transitDays']);
        $this->assertStringContainsString('/mascota/ficha/', $posts[0]['url']);
        $this->assertStringContainsString('/similares/encontrado/', $posts[0]['matchesUrl']);
    }

    public function test_a_post_without_a_name_falls_back_to_a_readable_title(): void
    {
        $user = $this->holder();
        $this->foundPet($user, ['pet_name' => null]);

        $posts = $this->actingAs($user)->get(route('dashboard'))->viewData('posts');

        $this->assertSame('Mascota sin nombre', $posts[0]['name']);
    }

    public function test_an_expired_deadline_is_reported_as_past(): void
    {
        $user = $this->holder();

        // Outside the AutoRenewPosts window (expires_at within 3 days of now),
        // which would otherwise renew the post as soon as the holder loads a page.
        $this->foundPet($user, ['expires_at' => now()->subDays(10)]);

        $posts = $this->actingAs($user)->get(route('dashboard'))->viewData('posts');

        $this->assertTrue($posts[0]['expired']);
    }

    public function test_matches_are_the_active_searches_the_engine_paired_best_first(): void
    {
        $user = $this->holder();
        $found = $this->foundPet($user);

        $this->comparison($found, 95);
        $this->comparison($found, 70);
        $this->comparison($found, 85);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $matches = $response->viewData('matches');

        $this->assertCount(3, $matches);
        $this->assertSame('95%', $matches[0]['badge']);
        $this->assertSame('85%', $matches[1]['badge']);
        $this->assertSame('70%', $matches[2]['badge']);
        $this->assertStringContainsString('/similitudes/', $matches[0]['url']);

        $stats = collect($response->viewData('stats'))->keyBy('label');
        $this->assertSame('3', $stats['Búsquedas parecidas']['value']);
    }

    public function test_weak_and_downvoted_comparisons_are_left_out(): void
    {
        $user = $this->holder();
        $found = $this->foundPet($user);

        $threshold = app(MatchingSettings::class)->matchThreshold;

        $this->comparison($found, (int) ($threshold * 0.8) - 10);
        $this->comparison($found, 90, ['votes_balance' => -2]);
        $this->comparison($found, 90);

        $matches = $this->actingAs($user)->get(route('dashboard'))->viewData('matches');

        $this->assertCount(1, $matches);
        $this->assertSame('90%', $matches[0]['badge']);
    }

    public function test_matches_are_capped_at_five(): void
    {
        $user = $this->holder();
        $found = $this->foundPet($user);

        foreach (range(1, 7) as $index) {
            $this->comparison($found, 90);
        }

        $matches = $this->actingAs($user)->get(route('dashboard'))->viewData('matches');

        $this->assertCount(5, $matches);
    }

    public function test_a_match_names_the_searched_pet_with_its_area_and_distance(): void
    {
        $user = $this->holder();
        $found = $this->foundPet($user);

        $location = Location::factory()->create(['city' => 'CABA', 'zone' => 'Almagro']);
        $lost = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Rocco',
            'location_id' => $location->id,
        ]);

        $this->comparison($found, 90, ['lost_pet_id' => $lost->id, 'distance' => 3]);

        $matches = $this->actingAs($user)->get(route('dashboard'))->viewData('matches');

        $this->assertSame('Buscan a Rocco', $matches[0]['title']);
        $this->assertStringContainsString($location->friendly_area, $matches[0]['meta']);
        $this->assertStringContainsString('3 km', $matches[0]['meta']);
    }

    public function test_a_match_without_a_pet_name_stays_readable(): void
    {
        $user = $this->holder();
        $found = $this->foundPet($user);

        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'pet_name' => null]);

        $this->comparison($found, 90, ['lost_pet_id' => $lost->id]);

        $matches = $this->actingAs($user)->get(route('dashboard'))->viewData('matches');

        $this->assertSame('Búsqueda sin nombre', $matches[0]['title']);
    }

    public function test_matches_name_the_post_they_belong_to_when_there_is_more_than_one(): void
    {
        $user = $this->holder();
        $first = $this->foundPet($user, ['pet_name' => 'Nina', 'found_at' => now()->subDays(2)]);
        $this->foundPet($user, ['pet_name' => 'Simba', 'found_at' => now()->subDay()]);

        $this->comparison($first, 90);

        $matches = $this->actingAs($user)->get(route('dashboard'))->viewData('matches');

        $this->assertStringContainsString('contra Nina', $matches[0]['meta']);
    }

    public function test_messages_on_the_holders_posts_are_counted(): void
    {
        $user = $this->holder();
        $found = $this->foundPet($user);

        Message::factory()->count(3)->create([
            'messageable_type' => FoundPet::class,
            'messageable_id' => $found->id,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertSame(3, $response->viewData('messagesCount'));

        $stats = collect($response->viewData('stats'))->keyBy('label');
        $this->assertSame('3', $stats['Mensajes recibidos']['value']);
    }

    public function test_the_panel_renders_without_matches_or_messages(): void
    {
        $user = $this->holder();
        $this->foundPet($user);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertSame([], $response->viewData('matches'));
        $this->assertSame(0, $response->viewData('messagesCount'));
    }

    public function test_days_in_transit_reflects_the_longest_running_post(): void
    {
        $user = $this->holder();
        $this->foundPet($user, ['found_at' => now()->subDays(2)]);
        $this->foundPet($user, ['found_at' => now()->subDays(15)]);

        $stats = collect($this->actingAs($user)->get(route('dashboard'))->viewData('stats'))->keyBy('label');

        $this->assertSame('15', $stats['Días en tránsito']['value']);
        $this->assertSame('el tránsito más largo', $stats['Días en tránsito']['hint']);
    }
}
