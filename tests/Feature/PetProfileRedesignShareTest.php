<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignShareTest extends TestCase
{
    use DatabaseTransactions;

    private function makeLostPet(): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    public function test_share_card_renders_with_network_links(): void
    {
        $pet = $this->makeLostPet();
        $encodedUrl = rawurlencode(route('pet.profile', $pet));

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('data-nav="Compartir"', false)
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('https://t.me/share/url?url='.$encodedUrl, false)
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.$encodedUrl, false)
            ->assertSee('https://twitter.com/intent/tweet?text=', false);
    }

    public function test_share_card_uses_found_wording_for_found_pets(): void
    {
        $pet = Pet::factory()->create(['name' => 'Rocco']);
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $expected = rawurlencode('Ayudá a Rocco a reencontrar a su familia en Misión Mascota');

        $this->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('data-nav="Compartir"', false)
            ->assertSee($expected, false);
    }

    public function test_floating_action_stack_is_present(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Volver arriba', false)
            ->assertSee('petFloating(', false)
            ->assertSee('Apoyar esta búsqueda', false);
    }
}
