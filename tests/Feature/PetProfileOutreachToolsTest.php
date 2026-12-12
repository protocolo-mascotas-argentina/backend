<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\OutreachPlanController;
use App\Models\LostPet;
use App\Models\OutreachPlan;
use App\Models\OutreachTarget;
use App\Models\Pet;
use App\Models\SocialGroup;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use App\View\Components\Pet\V2\OutreachTools;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(OutreachTools::class)]
#[CoversClass(OutreachPlanController::class)]
class PetProfileOutreachToolsTest extends TestCase
{
    use DatabaseTransactions;

    private function moderator(): User
    {
        Permission::findOrCreate('manage social groups');

        $user = User::factory()->create();
        $user->givePermissionTo('manage social groups');

        return $user;
    }

    private function createLostPet(): Pet
    {
        $pet = Pet::factory()->create();

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
        ]);

        return $pet->refresh();
    }

    public function test_a_moderator_sees_the_build_button_on_the_pet_profile(): void
    {
        $pet = $this->createLostPet();

        $this->actingAs($this->moderator())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Plan de difusión')
            ->assertSee('Armar plan de difusión');
    }

    public function test_a_user_without_the_permission_does_not_see_it(): void
    {
        $pet = $this->createLostPet();

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Armar plan de difusión');
    }

    public function test_the_button_builds_the_plan_and_opens_it(): void
    {
        $pet = $this->createLostPet();

        $this->actingAs($this->moderator())
            ->post(route('admin.outreach.store'), ['mmn' => $pet->id])
            ->assertRedirect(route('pet.outreach.show', $pet))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('outreach_plans', ['pet_id' => $pet->id]);
    }

    public function test_an_existing_plan_is_summarised_with_a_link_to_it(): void
    {
        $pet = $this->createLostPet();

        $plan = OutreachPlan::factory()->create(['pet_id' => $pet->id]);
        OutreachTarget::factory()->create([
            'outreach_plan_id' => $plan->id,
            'social_group_id' => SocialGroup::factory()->create()->id,
        ]);

        $this->actingAs($this->moderator())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('1 grupo')
            ->assertSee('0 publicados')
            ->assertSee('Todavía no se le envió a la familia.')
            ->assertSee('Abrir el plan')
            ->assertSee(route('pet.outreach.show', $pet));
    }
}
