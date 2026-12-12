<?php

namespace Tests\Feature;

use App\Http\Controllers\ReunitedPetController;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ReunitedPetController::class)]
class ReunitedPetThanksPageTest extends TestCase
{
    use RefreshDatabase;

    private function makePetWithLostPost(): array
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value, 'name' => 'Firulais']);
        $lostPet = LostPet::factory()->create([
            'token' => date('Ymd').'-LD-'.Str::random(20),
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        return [$pet->refresh(), $lostPet];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function makeSubmission(LostPet $lostPet, array $payload = [], ?User $user = null): FormSubmission
    {
        return FormSubmission::create([
            'user_id' => $user?->id,
            'type' => FormType::REUNITED_PET->value,
            'form_id' => 'reunited-pet-v1',
            'event_id' => date('Ymd').'-RP-'.Str::random(20),
            'payload' => json_encode(array_merge([
                'pet_species' => Species::DOG->value,
                'pet_name' => 'Firulais',
                'pet_gender' => 'male',
                'lost_token' => $lostPet->token,
                'story' => 'Volvió a casa',
            ], $payload)),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
        ]);
    }

    public function test_processed_submission_shows_the_post_as_closed(): void
    {
        config(['donations.url' => 'https://donar.example.test/mision']);
        [$pet, $lostPet] = $this->makePetWithLostPost();
        $user = User::factory()->create();
        $submission = $this->makeSubmission($lostPet, [], $user);

        $reunitedPet = ReunitedPet::create([
            'token' => $submission->event_id,
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'pet_name' => 'Firulais',
            'reunited_at' => now(),
            'reported_at' => now(),
        ]);
        $submission->reportable()->associate($reunitedPet);
        $submission->save();

        $response = $this->actingAs($user)
            ->get(route('pet.action.reunited.thanks', [$pet, $submission->event_id]));

        $response->assertOk();
        $response->assertSee('La publicación quedó cerrada');
        $response->assertSee('Datos de contacto protegidos');
        $response->assertSee('https://donar.example.test/mision');
        $response->assertSee('Dejar mi testimonio');
    }

    public function test_the_donation_card_is_left_out_without_a_donation_url(): void
    {
        config(['donations.url' => '']);
        [$pet, $lostPet] = $this->makePetWithLostPost();
        $user = User::factory()->create();
        $submission = $this->makeSubmission($lostPet, [], $user);

        $this->actingAs($user)
            ->get(route('pet.action.reunited.thanks', [$pet, $submission->event_id]))
            ->assertOk()
            ->assertDontSee('Donar ahora');
    }

    public function test_the_family_is_invited_to_spread_calcos(): void
    {
        [$pet, $lostPet] = $this->makePetWithLostPost();
        $user = User::factory()->create();
        $submission = $this->makeSubmission($lostPet, [], $user);

        $this->actingAs($user)
            ->get(route('pet.action.reunited.thanks', [$pet, $submission->event_id]))
            ->assertOk()
            ->assertSee('¿Querés ayudar a que otras vuelvan?')
            ->assertSee(route('store.calcos.index'), false)
            ->assertSee(urlencode('Mi mascota volvió a casa'), false);
    }

    public function test_the_family_learns_their_story_joins_the_reunions_wall(): void
    {
        [$pet, $lostPet] = $this->makePetWithLostPost();
        LostPet::factory()->create(['status' => PostStatus::REUNITED->value, 'reunited_at' => now()]);
        $user = User::factory()->create();
        $submission = $this->makeSubmission($lostPet, [], $user);

        $this->actingAs($user)
            ->get(route('pet.action.reunited.thanks', [$pet, $submission->event_id]))
            ->assertOk()
            ->assertSee('La historia de Firulais se suma a 1 reencuentros que nos contaron')
            ->assertSee('Cuando el equipo lo confirme')
            ->assertSee('podés ocultarlo desde la ficha de Firulais')
            ->assertSee(route('reunions.index'), false);
    }

    public function test_guests_hear_about_the_wall_without_a_link_they_cannot_open(): void
    {
        [$pet, $lostPet] = $this->makePetWithLostPost();
        $submission = $this->makeSubmission($lostPet);

        $this->get(route('pet.action.reunited.thanks', [$pet, $submission->event_id]))
            ->assertOk()
            ->assertSee('muro de reencuentros')
            ->assertDontSee('Ver el muro de reencuentros');
    }

    public function test_pending_submission_explains_it_is_not_closed_yet(): void
    {
        [$pet, $lostPet] = $this->makePetWithLostPost();
        $submission = $this->makeSubmission($lostPet);

        $response = $this->get(route('pet.action.reunited.thanks', [$pet, $submission->event_id]));

        $response->assertOk();
        $response->assertSee('Pendiente de validación');
        $response->assertDontSee('La publicación quedó cerrada');
        $response->assertSee('Creá tu cuenta');
    }

    public function test_it_echoes_a_testimonial_left_with_consent(): void
    {
        [$pet, $lostPet] = $this->makePetWithLostPost();
        $submission = $this->makeSubmission($lostPet, [
            'testimonial' => 'Nunca pierdan la esperanza',
            'testimonial_consent' => '1',
        ]);

        $response = $this->get(route('pet.action.reunited.thanks', [$pet, $submission->event_id]));

        $response->assertOk();
        $response->assertSee('Tu testimonio quedó registrado');
        $response->assertSee('Nunca pierdan la esperanza');
        $response->assertDontSee('Dejar mi testimonio');
    }

    public function test_a_testimonial_without_consent_still_invites_to_leave_one(): void
    {
        [$pet, $lostPet] = $this->makePetWithLostPost();
        $submission = $this->makeSubmission($lostPet, [
            'testimonial' => 'Un mensaje privado',
        ]);

        $response = $this->get(route('pet.action.reunited.thanks', [$pet, $submission->event_id]));

        $response->assertOk();
        $response->assertSee('Dejar mi testimonio');
        $response->assertDontSee('Un mensaje privado');
    }

    public function test_it_rejects_a_submission_that_belongs_to_another_pet(): void
    {
        [$pet, $lostPet] = $this->makePetWithLostPost();
        [$otherPet] = $this->makePetWithLostPost();

        $submission = $this->makeSubmission($lostPet);

        $this->get(route('pet.action.reunited.thanks', [$otherPet, $submission->event_id]))
            ->assertNotFound();
    }

    public function test_it_rejects_a_submission_of_another_form_type(): void
    {
        [$pet, $lostPet] = $this->makePetWithLostPost();
        $submission = $this->makeSubmission($lostPet);
        $submission->update(['type' => FormType::LOST_DOG->value]);

        $this->get(route('pet.action.reunited.thanks', [$pet, $submission->event_id]))
            ->assertNotFound();
    }
}
