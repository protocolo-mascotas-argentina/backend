<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignSeenPetTest extends TestCase
{
    use DatabaseTransactions;

    private function makeSeenPet(?int $userId = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Manchas']);
        SeenPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'seen_at' => now()->subDays(2),
            'user_id' => $userId ?? User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    public function test_seen_pet_renders_redesign_with_seen_semantics(): void
    {
        $pet = $this->makeSeenPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Avistado')
            ->assertSee('Se vio')
            ->assertSee('¿La reconocés?');
    }

    public function test_seen_pet_does_not_show_lost_or_found_copy(): void
    {
        $pet = $this->makeSeenPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Se perdió')
            ->assertDontSee('Se encontró')
            ->assertDontSee('data-nav="Sumar ayuda"', false)
            ->assertDontSee('data-nav="Ofrecer ayuda"', false);
    }

    public function test_seen_pet_lists_its_matches_without_lazy_loading(): void
    {
        $pet = $this->makeSeenPet();

        foreach (['Firulais', 'Toby'] as $name) {
            $lostPet = LostPet::factory()->create([
                'petable_id' => Pet::factory()->create()->id,
                'pet_name' => $name,
                'petable_type' => Pet::class,
                'lost_at' => now()->subDays(5),
            ]);
            PetSightseeing::create([
                'lost_pet_id' => $lostPet->id,
                'seen_pet_id' => $pet->seenPet->id,
                'score' => 900,
                'match' => 90,
                'version' => 6,
                'distance' => 2,
            ]);
        }

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Firulais')
            ->assertSee('Toby');
    }
}
