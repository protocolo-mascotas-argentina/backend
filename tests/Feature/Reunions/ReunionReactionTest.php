<?php

namespace Tests\Feature\Reunions;

use App\Http\Controllers\ReunionReactionController;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Reunions\ReunionReactions;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ReunionReactionController::class)]
#[CoversClass(ReunionReactions::class)]
class ReunionReactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_adds_and_takes_back_a_reaction(): void
    {
        $user = User::factory()->create();
        $post = $this->reunitedPost();
        $url = route('reunions.react', ['type' => 'lost', 'id' => $post->id]);

        $this->actingAs($user)
            ->postJson($url, ['kind' => 'heart'])
            ->assertOk()
            ->assertJson(['reacted' => true, 'counts' => ['heart' => 1, 'party' => 0, 'paw' => 0]]);

        $this->actingAs($user)
            ->postJson($url, ['kind' => 'heart'])
            ->assertOk()
            ->assertJson(['reacted' => false, 'counts' => ['heart' => 0]]);

        $this->assertDatabaseCount('reunion_reactions', 0);
    }

    public function test_reactions_from_different_members_add_up(): void
    {
        $post = $this->reunitedPost();
        $url = route('reunions.react', ['type' => 'lost', 'id' => $post->id]);

        $this->actingAs(User::factory()->create())->postJson($url, ['kind' => 'party']);

        $this->actingAs(User::factory()->create())
            ->postJson($url, ['kind' => 'party'])
            ->assertJson(['counts' => ['party' => 2]]);
    }

    public function test_the_reacting_member_is_never_exposed(): void
    {
        $user = User::factory()->create(['name' => 'Persona Reservada']);
        $post = $this->reunitedPost();

        $this->actingAs($user)
            ->postJson(route('reunions.react', ['type' => 'lost', 'id' => $post->id]), ['kind' => 'paw'])
            ->assertJsonMissingPath('users')
            ->assertDontSee('Persona Reservada');
    }

    public function test_guests_cannot_react(): void
    {
        $post = $this->reunitedPost();

        $this->postJson(route('reunions.react', ['type' => 'lost', 'id' => $post->id]), ['kind' => 'heart'])
            ->assertUnauthorized();
    }

    public function test_an_unknown_reaction_is_rejected(): void
    {
        $post = $this->reunitedPost();

        $this->actingAs(User::factory()->create())
            ->postJson(route('reunions.react', ['type' => 'lost', 'id' => $post->id]), ['kind' => 'angry'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kind');
    }

    public function test_posts_off_the_wall_cannot_be_reacted_to(): void
    {
        $active = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $hidden = $this->reunitedPost(['reunions_wall_hidden_at' => now()]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('reunions.react', ['type' => 'lost', 'id' => $active->id]), ['kind' => 'heart'])
            ->assertNotFound();

        $this->actingAs($user)
            ->postJson(route('reunions.react', ['type' => 'lost', 'id' => $hidden->id]), ['kind' => 'heart'])
            ->assertNotFound();

        $this->actingAs($user)
            ->postJson("/reencuentros/seen/{$active->id}/reaccion", ['kind' => 'heart'])
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function reunitedPost(array $attributes = []): LostPet
    {
        return LostPet::factory()->create(array_merge([
            'status' => PostStatus::REUNITED->value,
            'species' => 'D',
            'reunited_at' => now(),
        ], $attributes));
    }
}
