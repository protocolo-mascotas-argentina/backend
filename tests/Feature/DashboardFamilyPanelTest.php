<?php

namespace Tests\Feature;

use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Message;
use App\Models\PetComparison;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Services\Dashboard\FamilyPanel;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(FamilyPanel::class)]
class DashboardFamilyPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function family(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['email_verified_at' => now()], $attributes));
    }

    protected function lostPet(User $user, array $attributes = []): LostPet
    {
        return LostPet::factory()->create(array_merge([
            'user_id' => $user->id,
            'status' => PostStatus::ACTIVE->value,
        ], $attributes));
    }

    protected function comparison(LostPet $lost, int $match, array $attributes = []): PetComparison
    {
        return PetComparison::create(array_merge([
            'lost_pet_id' => $lost->id,
            'found_pet_id' => FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value])->id,
            'score' => $match,
            'match' => $match,
            'votes_balance' => 0,
            'version' => 1,
        ], $attributes));
    }

    public function test_each_post_carries_the_reunion_shortcut(): void
    {
        $user = $this->family();
        $post = $this->lostPet($user, ['pet_name' => 'Rocco']);

        $posts = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('posts');

        $this->assertSame(
            route('pet.action.reunited.create', $post->petable_id),
            $posts[0]['reunionUrl'],
        );
    }

    public function test_the_panel_shows_the_families_active_lost_posts(): void
    {
        $user = $this->family();
        $this->lostPet($user, ['pet_name' => 'Rocco', 'lost_at' => now()->subDays(6), 'expires_at' => now()->addDays(8)]);
        $this->lostPet($user, ['pet_name' => 'Vencido', 'status' => PostStatus::EXPIRED->value]);
        $this->lostPet($this->family(), ['pet_name' => 'De otra familia']);

        $posts = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('posts');

        $this->assertCount(1, $posts);
        $this->assertSame('Rocco', $posts[0]['name']);
        $this->assertSame(6, $posts[0]['searchDays']);
        $this->assertFalse($posts[0]['expired']);
        $this->assertStringContainsString('/mascota/ficha/', $posts[0]['url']);
    }

    public function test_a_post_without_a_name_falls_back_to_a_readable_title(): void
    {
        $user = $this->family();
        $this->lostPet($user, ['pet_name' => null]);

        $posts = $this->actingAs($user)->get(route('dashboard'))->viewData('posts');

        $this->assertSame('Mascota sin nombre', $posts[0]['name']);
    }

    public function test_an_expired_deadline_is_reported_as_past(): void
    {
        $user = $this->family();

        // Outside the AutoRenewPosts window (expires_at within 3 days of now),
        // which would otherwise renew the post as soon as the owner loads a page.
        $this->lostPet($user, ['expires_at' => now()->subDays(10)]);

        $posts = $this->actingAs($user)->get(route('dashboard'))->viewData('posts');

        $this->assertTrue($posts[0]['expired']);
    }

    public function test_matches_come_from_the_comparison_engine_best_first(): void
    {
        $user = $this->family();
        $lost = $this->lostPet($user);

        $this->comparison($lost, 95);
        $this->comparison($lost, 70);
        $this->comparison($lost, 85);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $matches = $response->viewData('matches');

        $this->assertCount(3, $matches);
        $this->assertSame('95%', $matches[0]['badge']);
        $this->assertSame('85%', $matches[1]['badge']);
        $this->assertSame('70%', $matches[2]['badge']);
        $this->assertStringContainsString('/similitudes/', $matches[0]['url']);

        $stats = collect($response->viewData('stats'))->keyBy('label');
        $this->assertSame('3', $stats['Coincidencias sugeridas']['value']);
    }

    public function test_weak_and_downvoted_comparisons_are_left_out(): void
    {
        $user = $this->family();
        $lost = $this->lostPet($user);

        $threshold = app(MatchingSettings::class)->matchThreshold;

        $this->comparison($lost, (int) ($threshold * 0.8) - 10);
        $this->comparison($lost, 90, ['votes_balance' => -2]);
        $this->comparison($lost, 90);

        $matches = $this->actingAs($user)->get(route('dashboard'))->viewData('matches');

        $this->assertCount(1, $matches);
        $this->assertSame('90%', $matches[0]['badge']);
    }

    public function test_matches_are_capped_and_report_distance_when_known(): void
    {
        $user = $this->family();
        $lost = $this->lostPet($user);

        foreach (range(1, 7) as $index) {
            $this->comparison($lost, 90, ['distance' => 3]);
        }

        $matches = $this->actingAs($user)->get(route('dashboard'))->viewData('matches');

        $this->assertCount(5, $matches);
        $this->assertStringContainsString('3 km', $matches[0]['meta']);
    }

    public function test_linked_sightings_are_listed_newest_first(): void
    {
        $user = $this->family();
        $lost = $this->lostPet($user);

        QuickSightseeing::factory()->create([
            'linked_post_type' => LostPet::class,
            'linked_post_id' => $lost->id,
            'manual_location' => 'Plaza Irlanda',
            'seen_at' => now()->subDays(4),
        ]);

        QuickSightseeing::factory()->create([
            'linked_post_type' => LostPet::class,
            'linked_post_id' => $lost->id,
            'manual_location' => 'Av. Corrientes 5400',
            'seen_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $sightings = $response->viewData('sightings');

        $this->assertCount(2, $sightings);
        $this->assertSame('Av. Corrientes 5400', $sightings[0]['title']);
        $this->assertSame('Plaza Irlanda', $sightings[1]['title']);

        $stats = collect($response->viewData('stats'))->keyBy('label');
        $this->assertSame('2', $stats['Avistamientos vinculados']['value']);
    }

    public function test_messages_on_the_families_posts_are_counted(): void
    {
        $user = $this->family();
        $lost = $this->lostPet($user);

        Message::factory()->count(2)->create([
            'messageable_type' => LostPet::class,
            'messageable_id' => $lost->id,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertSame(2, $response->viewData('messagesCount'));

        $stats = collect($response->viewData('stats'))->keyBy('label');
        $this->assertSame('2', $stats['Mensajes recibidos']['value']);
    }

    public function test_the_panel_is_empty_but_renders_without_matches_or_sightings(): void
    {
        $user = $this->family();
        $this->lostPet($user);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertSame([], $response->viewData('matches'));
        $this->assertSame([], $response->viewData('sightings'));
        $this->assertSame(0, $response->viewData('messagesCount'));
    }

    public function test_days_searching_reflects_the_longest_running_post(): void
    {
        $user = $this->family();
        $this->lostPet($user, ['lost_at' => now()->subDays(3)]);
        $this->lostPet($user, ['lost_at' => now()->subDays(21)]);

        $stats = collect($this->actingAs($user)->get(route('dashboard'))->viewData('stats'))->keyBy('label');

        $this->assertSame('21', $stats['Días de búsqueda']['value']);
        $this->assertSame('la búsqueda más larga', $stats['Días de búsqueda']['hint']);
    }

    public function test_matches_name_the_post_they_belong_to_when_there_is_more_than_one(): void
    {
        $user = $this->family();
        $first = $this->lostPet($user, ['pet_name' => 'Rocco', 'lost_at' => now()->subDays(2)]);
        $this->lostPet($user, ['pet_name' => 'Luna', 'lost_at' => now()->subDay()]);

        $this->comparison($first, 90);

        $matches = $this->actingAs($user)->get(route('dashboard'))->viewData('matches');

        $this->assertStringContainsString('para Rocco', $matches[0]['meta']);
    }

    public function test_the_matched_found_pet_area_is_shown(): void
    {
        $user = $this->family();
        $lost = $this->lostPet($user);

        $location = Location::factory()->create(['city' => 'CABA', 'zone' => 'Almagro']);
        $found = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'location_id' => $location->id]);

        $this->comparison($lost, 90, ['found_pet_id' => $found->id]);

        $matches = $this->actingAs($user)->get(route('dashboard'))->viewData('matches');

        $this->assertStringContainsString('Encontrada en', $matches[0]['title']);
        $this->assertStringContainsString($location->friendly_area, $matches[0]['title']);
    }
}
