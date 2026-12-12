<?php

namespace Tests\Feature\Reunions;

use App\Http\Controllers\ReunionVisibilityController;
use App\Http\Requests\ReunionVisibilityRequest;
use App\Models\LostPet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use App\View\Components\Pet\V2\OwnerTools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ReunionVisibilityController::class)]
#[CoversClass(ReunionVisibilityRequest::class)]
#[CoversClass(OwnerTools::class)]
class ReunionVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Permission::firstOrCreate(['name' => 'system']);
    }

    public function test_the_owner_hides_their_reunion_and_brings_it_back(): void
    {
        [$owner, $reunion] = $this->reunion();
        $url = route('reunions.visibility', ['type' => 'reunion', 'id' => $reunion->id]);

        $this->actingAs($owner)->post($url, ['hidden' => 1])->assertRedirect();
        $this->assertTrue($reunion->fresh()->isHiddenFromReunionsWall());

        $this->actingAs($owner)
            ->get(route('reunions.index'))
            ->assertDontSee("data-reunion=\"reunion-{$reunion->id}\"", false);

        $this->actingAs($owner)->post($url, ['hidden' => 0])->assertRedirect();
        $this->assertFalse($reunion->fresh()->isHiddenFromReunionsWall());

        $this->actingAs($owner)
            ->get(route('reunions.index'))
            ->assertSee("data-reunion=\"reunion-{$reunion->id}\"", false);
    }

    public function test_strangers_cannot_hide_someone_elses_reunion(): void
    {
        [, $reunion] = $this->reunion();

        $this->actingAs(User::factory()->create())
            ->post(route('reunions.visibility', ['type' => 'reunion', 'id' => $reunion->id]), ['hidden' => 1])
            ->assertForbidden();

        $this->assertFalse($reunion->fresh()->isHiddenFromReunionsWall());
    }

    public function test_the_system_team_hides_any_card_from_the_wall_itself(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');
        $post = LostPet::factory()->create(['status' => PostStatus::REUNITED->value, 'species' => 'D', 'reunited_at' => now()]);

        $this->actingAs($admin)
            ->get(route('reunions.index'))
            ->assertSee(route('reunions.visibility', ['type' => 'lost', 'id' => $post->id]), false);

        $this->actingAs($admin)
            ->post(route('reunions.visibility', ['type' => 'lost', 'id' => $post->id]), ['hidden' => 1])
            ->assertRedirect();

        $this->assertTrue($post->fresh()->isHiddenFromReunionsWall());
    }

    public function test_members_do_not_see_the_team_hide_button(): void
    {
        $post = LostPet::factory()->create(['status' => PostStatus::REUNITED->value, 'species' => 'D', 'reunited_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index'))
            ->assertDontSee(route('reunions.visibility', ['type' => 'lost', 'id' => $post->id]), false);
    }

    public function test_cards_that_never_qualified_cannot_be_toggled(): void
    {
        $owner = User::factory()->create();
        $active = LostPet::factory()->create(['user_id' => $owner->id, 'status' => PostStatus::ACTIVE->value]);

        $this->actingAs($owner)
            ->post(route('reunions.visibility', ['type' => 'lost', 'id' => $active->id]), ['hidden' => 1])
            ->assertNotFound();
    }

    public function test_the_choice_is_required(): void
    {
        [$owner, $reunion] = $this->reunion();

        $this->actingAs($owner)
            ->post(route('reunions.visibility', ['type' => 'reunion', 'id' => $reunion->id]))
            ->assertSessionHasErrors('hidden');
    }

    public function test_the_owner_finds_the_toggle_on_the_pet_profile(): void
    {
        [$owner, $reunion] = $this->reunion();
        $this->actingAs($owner);

        $this->component(OwnerTools::class, ['pet' => $reunion->lost->petable, 'isOwner' => true, 'postStatus' => PostStatus::REUNITED->value])
            ->assertSee('Muro de reencuentros')
            ->assertSee('No quiero que aparezca en el muro')
            ->assertSee(route('reunions.visibility', ['type' => 'reunion', 'id' => $reunion->id]), false);

        $reunion->update(['reunions_wall_hidden_at' => now()]);

        $this->component(OwnerTools::class, ['pet' => $reunion->lost->petable->refresh(), 'isOwner' => true, 'postStatus' => PostStatus::REUNITED->value])
            ->assertSee('Volver a mostrarlo en el muro');
    }

    public function test_active_posts_carry_no_wall_toggle(): void
    {
        $owner = User::factory()->create();
        $post = LostPet::factory()->create(['user_id' => $owner->id, 'status' => PostStatus::ACTIVE->value]);
        $this->actingAs($owner);

        $this->component(OwnerTools::class, ['pet' => $post->petable, 'isOwner' => true, 'postStatus' => PostStatus::ACTIVE->value])
            ->assertDontSee('Muro de reencuentros');
    }

    /**
     * @return array{0: User, 1: ReunitedPet}
     */
    private function reunion(): array
    {
        $owner = User::factory()->create();
        $lost = LostPet::factory()->create(['user_id' => $owner->id, 'status' => PostStatus::REUNITED->value, 'species' => 'D']);
        $reunion = ReunitedPet::factory()->create(['lost_id' => $lost->id, 'reunited_at' => now()]);
        $lost->forceFill(['reunited_pet_id' => $reunion->id, 'reunited_at' => now()])->save();

        return [$owner, $reunion];
    }
}
