<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignDonateTest extends TestCase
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

    public function test_donate_card_is_visible_to_guests(): void
    {
        config(['donations.url' => 'https://donar.example.test/mision']);
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Invitar un cafecito')
            ->assertSee('https://donar.example.test/mision', false)
            ->assertSee('data-nav="Donar"', false);
    }

    public function test_donate_card_is_left_out_without_a_donation_url(): void
    {
        config(['donations.url' => '']);
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Invitar un cafecito')
            ->assertDontSee('data-nav="Donar"', false);
    }
}
