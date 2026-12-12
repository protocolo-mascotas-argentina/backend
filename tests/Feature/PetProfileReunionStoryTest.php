<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileReunionStoryTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @param  array<string, mixed>  $reunionAttributes
     */
    private function makeReunitedPet(array $reunionAttributes = []): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby', 'species' => Species::DOG->value]);

        $reunitedPet = ReunitedPet::create(array_merge([
            'token' => date('Ymd').'-RP-'.Str::random(20),
            'species' => Species::DOG->value,
            'gender' => 'male',
            'pet_name' => 'Toby',
            'reunited_at' => now(),
            'reported_at' => now(),
            'story' => 'Toby apareció a tres cuadras y un vecino lo reconoció.',
            'acknowledgements' => 'Gracias al refugio Patitas.',
            'testimonial' => 'Nunca pierdan la fe, siempre vuelven.',
            'testimonial_author' => 'Familia Pérez',
            'testimonial_consent' => true,
        ], $reunionAttributes));

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::REUNITED->value,
            'expires_at' => now()->addDays(30),
            'reunited_pet_id' => $reunitedPet->id,
            'reunited_at' => now(),
            'user_id' => User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    public function test_reunion_card_shows_story_acknowledgements_and_consented_testimonial(): void
    {
        $pet = $this->makeReunitedPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('La historia del reencuentro')
            ->assertSee('un vecino lo reconoció', false)
            ->assertSee('Gracias al refugio Patitas.')
            ->assertSee('Nunca pierdan la fe, siempre vuelven.')
            ->assertSee('Familia Pérez');
    }

    public function test_reunion_card_hides_testimonial_without_consent(): void
    {
        $pet = $this->makeReunitedPet(['testimonial_consent' => false]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('La historia del reencuentro')
            ->assertSee('Gracias al refugio Patitas.')
            ->assertDontSee('Nunca pierdan la fe, siempre vuelven.');
    }
}
