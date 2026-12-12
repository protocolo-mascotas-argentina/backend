<?php

namespace Tests\Feature\Reunions;

use App\Models\LostPet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Services\Reunions\ReunionReactions;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ReunionReactions::class)]
class ReunionMilestoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['biz.reunited.wall.reaction_milestones' => [2, 3]]);
    }

    public function test_the_owner_hears_once_when_a_milestone_is_reached(): void
    {
        [$owner, $post] = $this->reunitedPost('Toby');

        $first = User::factory()->create();
        $this->react($first, $post, 'heart');
        $this->react($first, $post, 'party');

        $this->assertSame(0, $owner->notifications()->count(), 'Una misma persona cuenta una sola vez.');

        $this->react(User::factory()->create(), $post, 'paw');

        $this->assertSame(1, $owner->notifications()->count());
        $notification = $owner->notifications()->first();
        $this->assertSame('2 personas celebraron el reencuentro de Toby 💜', $notification->data['title']);
        $this->assertSame(route('reunions.index'), $notification->data['url']);
        $this->assertSame(2, $post->fresh()->reunions_wall_milestone);
    }

    public function test_taking_a_reaction_back_never_replays_a_milestone(): void
    {
        [$owner, $post] = $this->reunitedPost();
        $second = User::factory()->create();

        $this->react(User::factory()->create(), $post, 'heart');
        $this->react($second, $post, 'heart');
        $this->react($second, $post, 'heart');
        $this->react($second, $post, 'heart');

        $this->assertSame(1, $owner->notifications()->count());
    }

    public function test_each_milestone_is_announced_in_turn(): void
    {
        [$owner, $post] = $this->reunitedPost();

        foreach (range(1, 3) as $ignored) {
            $this->react(User::factory()->create(), $post, 'heart');
        }

        $this->assertSame(2, $owner->notifications()->count());
        $this->assertSame(3, $post->fresh()->reunions_wall_milestone);
    }

    public function test_a_reunion_record_notifies_the_family_behind_the_lost_post(): void
    {
        $family = User::factory()->create();
        $lost = LostPet::factory()->create(['user_id' => $family->id, 'status' => PostStatus::REUNITED->value, 'species' => 'D']);
        $reunion = ReunitedPet::factory()->create(['lost_id' => $lost->id, 'pet_name' => 'Luna', 'reunited_at' => now()]);
        $lost->forceFill(['reunited_pet_id' => $reunion->id])->save();

        foreach (range(1, 2) as $ignored) {
            $this->actingAs(User::factory()->create())
                ->postJson(route('reunions.react', ['type' => 'reunion', 'id' => $reunion->id]), ['kind' => 'heart'])
                ->assertOk();
        }

        $this->assertSame('2 personas celebraron el reencuentro de Luna 💜', $family->notifications()->first()?->data['title']);
    }

    /**
     * @return array{0: User, 1: LostPet}
     */
    private function reunitedPost(string $name = 'Firulais'): array
    {
        $owner = User::factory()->create();
        $post = LostPet::factory()->create([
            'user_id' => $owner->id,
            'pet_name' => $name,
            'status' => PostStatus::REUNITED->value,
            'species' => 'D',
            'reunited_at' => now(),
        ]);

        return [$owner, $post];
    }

    private function react(User $user, LostPet $post, string $kind): void
    {
        $this->actingAs($user)
            ->postJson(route('reunions.react', ['type' => 'lost', 'id' => $post->id]), ['kind' => $kind])
            ->assertOk();
    }
}
