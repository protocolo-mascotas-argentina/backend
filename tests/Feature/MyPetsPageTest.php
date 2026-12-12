<?php

namespace Tests\Feature;

use App\Http\Controllers\MyCredentialsController;
use App\Models\PetCredential;
use App\Models\User;
use App\Utils\Enums\CredentialExposure;
use App\View\Components\Credential\PetCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MyCredentialsController::class)]
#[CoversClass(PetCard::class)]
class MyPetsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_is_only_for_signed_in_families(): void
    {
        $this->get(route('pets.mine'))->assertRedirect(route('login'));
    }

    public function test_the_old_address_still_lands_on_the_new_page(): void
    {
        $this->get('/mis-idm')->assertRedirect('/mis-mascotas');
    }

    public function test_a_family_sees_its_documented_pets_and_what_it_can_do_with_them(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $credential = PetCredential::factory()->forPet()->create([
            'user_id' => $user->id,
            'pet_name' => 'Rocco',
        ]);

        $response = $this->actingAs($user)->get(route('pets.mine'));

        $response->assertOk()
            ->assertSee('Mis mascotas')
            ->assertSee('Rocco')
            ->assertSee($credential->reference())
            ->assertSee('Vigente')
            ->assertSee(route('credential.renew.show', ['petCredential' => $credential->token]))
            ->assertSee(route('credential.report-lost', ['petCredential' => $credential->token]))
            ->assertSee(route('pet.credential.pdf', ['petCredential' => $credential->token]))
            ->assertSee('Sólo comunidad');
    }

    public function test_another_familys_pets_never_show_up(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        PetCredential::factory()->forPet()->create(['pet_name' => 'Ajeno']);

        $this->actingAs($user)->get(route('pets.mine'))
            ->assertOk()
            ->assertDontSee('Ajeno')
            ->assertSee('Todavía no tenés mascotas documentadas');
    }

    public function test_what_needs_renewing_is_listed_before_what_is_settled(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        PetCredential::factory()->forPet()->create(['user_id' => $user->id, 'pet_name' => 'Vigente']);
        PetCredential::factory()->forPet()->inGrace()->create(['user_id' => $user->id, 'pet_name' => 'EnGracia']);

        $response = $this->actingAs($user)->get(route('pets.mine'))->assertOk();

        $body = $response->getContent();

        $this->assertLessThan(
            strpos($body, 'Vigente</h2>'),
            strpos($body, 'EnGracia</h2>'),
            'La credencial vencida tiene que aparecer primero.'
        );
    }

    public function test_visibility_can_be_changed_from_the_page(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $credential = PetCredential::factory()->forPet()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->from(route('pets.mine'))
            ->put(route('credential.settings.update', ['petCredential' => $credential->token]), [
                'exposure' => CredentialExposure::Apagada->value,
                'direct_access' => 1,
            ])
            ->assertRedirect(route('pets.mine'));

        $credential->refresh();

        $this->assertSame(CredentialExposure::Apagada, $credential->exposure);
        $this->assertTrue($credential->direct_access);
    }
}
