<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Inbox\Inbox;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignAlertsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @param  array<string, mixed>  $lostPetAttributes
     */
    private function makeLostPet(array $lostPetAttributes = []): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => User::factory()->create()->id,
        ], $lostPetAttributes));

        return $pet->refresh();
    }

    public function test_no_alerts_render_on_a_healthy_active_post(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertDontSee('Publicación Vencida')
            ->assertDontSee('Por Vencer')
            ->assertDontSee('Hay Mensajes')
            ->assertDontSee('Activación pendiente')
            ->assertDontSee('Fotos Rechazadas');
    }

    public function test_expired_post_shows_expired_alert(): void
    {
        $pet = $this->makeLostPet(['expires_at' => now()->subDays(3)]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Publicación Vencida')
            ->assertDontSee('Por Vencer');
    }

    public function test_post_close_to_expiry_shows_expiring_alert(): void
    {
        $pet = $this->makeLostPet(['expires_at' => now()->addDays(3)]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Por Vencer')
            ->assertDontSee('Publicación Vencida');
    }

    public function test_reunited_post_shows_reunited_alert(): void
    {
        $pet = $this->makeLostPet(['status' => PostStatus::REUNITED->value]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('¡Reencuentro!');
    }

    public function test_messages_alert_is_only_visible_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet(['user_id' => $owner->id]);
        app(Inbox::class)->startAbout(User::factory()->create(), $pet->lostPet, 'La vi en la plaza.');

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Hay Mensajes');

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Hay Mensajes');
    }

    public function test_invalid_photo_alert_is_only_visible_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet(['user_id' => $owner->id]);
        $pet->markPhotoAsInvalid('La foto está borrosa.');

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Fotos Rechazadas')
            ->assertDontSee('La foto está borrosa.');

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Fotos Rechazadas')
            ->assertSee('La foto está borrosa.')
            ->assertSee(route('help.photo-guidelines'), false);
    }

    public function test_post_with_an_unsettled_upgrade_renders_the_profile_unblurred(): void
    {
        $pet = $this->makeLostPet([]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertDontSee('Activación pendiente')
            ->assertDontSee('blur-[12px]', false);
    }

    public function test_owner_of_a_live_post_is_offered_the_extras(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Extras de tu aviso')
            ->assertSee(route('pet.extras.show', [$pet, 'desde' => 'perfil']), false);
    }

    public function test_visitors_are_not_offered_the_extras(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Extras de tu aviso');
    }

    public function test_owner_of_an_expired_post_is_not_offered_the_extras_card(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet([
            'user_id' => $owner->id,
            'status' => PostStatus::EXPIRED->value,
            'expires_at' => now()->subDays(5),
        ]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Extras de tu aviso');
    }
}
