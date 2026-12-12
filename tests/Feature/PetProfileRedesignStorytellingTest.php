<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignStorytellingTest extends TestCase
{
    use DatabaseTransactions;

    private const STORY = 'La familia sospecha que se lo llevaron en una camioneta blanca.';

    private function makeLostPet(?string $storytelling = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => User::factory()->create()->id,
            'storytelling' => $storytelling,
        ]);

        return $pet->refresh();
    }

    private function userWithStorytellingAccess(): User
    {
        Permission::findOrCreate('view storytelling');
        $user = User::factory()->create();
        $user->givePermissionTo('view storytelling');

        return $user;
    }

    public function test_no_section_renders_when_there_is_no_storytelling(): void
    {
        $pet = $this->makeLostPet(null);

        $this->actingAs($this->userWithStorytellingAccess())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertDontSee('Historia del extravío')
            ->assertDontSee('data-nav="Historia"', false);
    }

    public function test_guest_sees_private_teaser_without_the_story(): void
    {
        $pet = $this->makeLostPet(self::STORY);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Historia del extravío')
            ->assertSee('Privado')
            ->assertSee('detalles reservados para la investigación')
            ->assertDontSee(self::STORY);
    }

    public function test_regular_user_without_permission_sees_only_the_teaser(): void
    {
        $pet = $this->makeLostPet(self::STORY);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Historia del extravío')
            ->assertDontSee(self::STORY);
    }

    public function test_user_with_permission_sees_the_full_story(): void
    {
        $pet = $this->makeLostPet(self::STORY);

        $this->actingAs($this->userWithStorytellingAccess())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Historia del extravío')
            ->assertSee(self::STORY)
            ->assertSee('Esta información es privada');
    }
}
