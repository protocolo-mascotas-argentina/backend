<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetPostMember;
use App\Models\User;
use App\Services\Gatherings\GatheringCaseAssignments;
use App\Utils\Enums\PostStatus;
use App\View\Components\Pet\V2\GatheringVolunteer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
#[CoversClass(GatheringVolunteer::class)]
#[CoversClass(GatheringCaseAssignments::class)]
class PetProfileRedesignGatheringVolunteerTest extends TestCase
{
    use DatabaseTransactions;

    private function makeLostPet(?int $userId = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => $userId ?? User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    private function gatheringAdmin(string $name = 'Rescatistas del Sur'): User
    {
        $user = User::factory()->create();
        $gathering = Gathering::factory()->create(['name' => $name, 'is_active' => true]);
        $gathering->users()->attach($user->id, ['role' => 'admin']);

        return $user;
    }

    public function test_non_owner_gathering_admin_sees_the_volunteer_cta(): void
    {
        $admin = $this->gatheringAdmin();
        $pet = $this->makeLostPet();

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('¿Tu agrupación puede ayudar con este caso?')
            ->assertSee('data-nav="Ofrecer ayuda"', false)
            ->assertSee('Rescatistas del Sur');
    }

    public function test_owner_does_not_see_the_volunteer_cta(): void
    {
        $admin = $this->gatheringAdmin();
        $pet = $this->makeLostPet($admin->id);

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('¿Tu agrupación puede ayudar con este caso?')
            ->assertDontSee('data-nav="Ofrecer ayuda"', false);
    }

    public function test_guest_does_not_see_the_volunteer_cta(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('¿Tu agrupación puede ayudar con este caso?');
    }

    public function test_user_without_admin_gathering_does_not_see_the_volunteer_cta(): void
    {
        $pet = $this->makeLostPet();

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('¿Tu agrupación puede ayudar con este caso?');
    }

    public function test_an_already_followed_case_shows_the_following_state(): void
    {
        $admin = $this->gatheringAdmin('Rescatistas del Sur');
        $gathering = $admin->gatherings()->first();
        $pet = $this->makeLostPet();
        $pet->lostPet->gatherings()->attach($gathering->id, ['status' => 'active', 'assigned_at' => now()]);

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('data-nav="Ofrecer ayuda"', false);

        $card = new GatheringVolunteer($pet->refresh());
        $this->assertTrue($card->gatherings[0]['following']);
    }

    public function test_a_withdrawn_gathering_is_offered_again(): void
    {
        $admin = $this->gatheringAdmin();
        $gathering = $admin->gatherings()->first();
        $pet = $this->makeLostPet();
        $pet->lostPet->gatherings()->attach($gathering->id, ['status' => 'withdrawn', 'assigned_at' => now()]);

        $this->actingAs($admin);

        $card = new GatheringVolunteer($pet->refresh());
        $this->assertTrue($card->show);
        $this->assertFalse($card->gatherings[0]['following']);
    }

    public function test_every_gathering_the_user_runs_is_listed(): void
    {
        $admin = $this->gatheringAdmin('Rescatistas del Sur');
        $other = Gathering::factory()->create(['name' => 'Patitas del Oeste', 'is_active' => true]);
        $other->users()->attach($admin->id, ['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('pet.profile', $this->makeLostPet()))
            ->assertOk()
            ->assertSee('Rescatistas del Sur')
            ->assertSee('Patitas del Oeste');
    }

    public function test_a_closed_case_offers_no_follow(): void
    {
        $admin = $this->gatheringAdmin();
        $pet = $this->makeLostPet();
        $pet->lostPet->update(['status' => PostStatus::REUNITED->value]);

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertDontSee('data-nav="Ofrecer ayuda"', false);
    }

    public function test_a_co_manager_does_not_see_the_follow_card(): void
    {
        $admin = $this->gatheringAdmin();
        $pet = $this->makeLostPet();
        PetPostMember::factory()->create([
            'post_type' => $pet->lostPet->getMorphClass(),
            'post_id' => $pet->lostPet->id,
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertDontSee('data-nav="Ofrecer ayuda"', false);
    }

    public function test_following_and_unfollowing_take_one_request_each(): void
    {
        $admin = $this->gatheringAdmin();
        $gathering = $admin->gatherings()->first();
        $post = $this->makeLostPet()->lostPet;

        $this->actingAs($admin)
            ->postJson(route('gatherings.lost-pets.attach', [$gathering->slug, $post->id]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertTrue($post->activeGatherings()->whereKey($gathering->id)->exists());

        $this->actingAs($admin)
            ->deleteJson(route('gatherings.lost-pets.detach', [$gathering->slug, $post->id]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertFalse($post->gatherings()->whereKey($gathering->id)->exists());
    }

    public function test_following_again_reactivates_a_withdrawn_assignment(): void
    {
        $admin = $this->gatheringAdmin();
        $gathering = $admin->gatherings()->first();
        $post = $this->makeLostPet()->lostPet;
        $post->gatherings()->attach($gathering->id, ['status' => 'withdrawn', 'notes' => 'nota previa', 'assigned_at' => now()->subMonth()]);

        $this->actingAs($admin)
            ->postJson(route('gatherings.lost-pets.attach', [$gathering->slug, $post->id]))
            ->assertOk();

        $pivot = $post->gatherings()->whereKey($gathering->id)->first()->pivot;
        $this->assertSame('active', $pivot->status);
        $this->assertSame('nota previa', $pivot->notes);
        $this->assertSame($admin->id, (int) $pivot->assigned_by);
        $this->assertSame(1, $post->gatherings()->count());
    }
}
