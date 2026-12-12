<?php

namespace Tests\Feature;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use App\View\Components\Pet\ReunionCta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ReunionCta::class)]
class PetReunionCtaTest extends TestCase
{
    use RefreshDatabase;

    protected function lostPetFor(?User $owner, array $attributes = []): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Luna']);

        LostPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner?->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
        ], $attributes));

        return $pet->refresh();
    }

    protected function reunionUrl(Pet $pet): string
    {
        return route('pet.action.reunited.create', $pet);
    }

    public function test_the_owner_sees_the_reunion_call_to_action_on_the_pet_profile(): void
    {
        $owner = User::factory()->create();
        $pet = $this->lostPetFor($owner);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canReportReunion', true)
            ->assertSee($this->reunionUrl($pet))
            ->assertSee('¿Volvió a casa Luna?');
    }

    public function test_a_visitor_does_not_see_the_reunion_call_to_action(): void
    {
        $pet = $this->lostPetFor(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canReportReunion', false)
            ->assertDontSee($this->reunionUrl($pet));
    }

    public function test_a_guest_does_not_see_the_reunion_call_to_action(): void
    {
        $pet = $this->lostPetFor(User::factory()->create());

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canReportReunion', false)
            ->assertDontSee($this->reunionUrl($pet));
    }

    public function test_staff_may_report_the_reunion_on_behalf_of_the_family(): void
    {
        Permission::findOrCreate('system');

        $staff = User::factory()->create();
        $staff->givePermissionTo('system');

        $pet = $this->lostPetFor(User::factory()->create());

        $this->actingAs($staff)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canReportReunion', true);
    }

    public function test_a_case_that_already_ended_hides_the_call_to_action(): void
    {
        $owner = User::factory()->create();
        $pet = $this->lostPetFor($owner, ['status' => PostStatus::REUNITED->value]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canReportReunion', false)
            ->assertDontSee($this->reunionUrl($pet));
    }

    public function test_the_expired_page_offers_the_reunion_before_renewing(): void
    {
        $owner = User::factory()->create();
        $pet = $this->lostPetFor($owner, [
            'status' => PostStatus::EXPIRED->value,
            'expires_at' => now()->subDays(120),
        ]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.expired')
            ->assertViewHas('canReportReunion', true)
            ->assertSee($this->reunionUrl($pet));
    }

    public function test_the_profile_frames_the_reunion_as_a_report_and_drops_the_floating_button(): void
    {
        $owner = User::factory()->create();
        $pet = $this->lostPetFor($owner);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Avisar el reencuentro')
            ->assertDontSee('Ya apareció')
            ->assertDontSee('aria-label="Avisar reencuentro"', false);
    }

    public function test_the_reunion_wording_follows_a_found_pet_post(): void
    {
        $owner = User::factory()->create();
        $pet = Pet::factory()->create(['name' => 'Toby']);

        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
        ]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('¿Toby volvió con su familia?');
    }
}
