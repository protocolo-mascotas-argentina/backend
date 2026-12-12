<?php

namespace Tests\Feature;

use App\Http\Controllers\CredentialLostReportController;
use App\Http\Controllers\CredentialSettingsController;
use App\Http\Controllers\MyCredentialsController;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\User;
use App\Services\Credential\CredentialPrefillService;
use App\Utils\Enums\CredentialExposure;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CredentialSettingsController::class)]
#[CoversClass(CredentialLostReportController::class)]
#[CoversClass(MyCredentialsController::class)]
#[CoversClass(CredentialPrefillService::class)]
class CredentialOwnerToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_family_switches_the_exposure_of_their_own_card(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $credential = PetCredential::factory()->forPet(Pet::factory()->create())->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->put(
            route('credential.settings.update', ['petCredential' => $credential->token]),
            ['exposure' => CredentialExposure::Apagada->value, 'direct_access' => '1']
        )->assertRedirect();

        $credential->refresh();

        $this->assertSame(CredentialExposure::Apagada, $credential->exposure);
        $this->assertTrue($credential->direct_access);
    }

    public function test_a_stranger_cannot_change_the_exposure(): void
    {
        $credential = PetCredential::factory()->forPet(Pet::factory()->create())->create();

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->put(route('credential.settings.update', ['petCredential' => $credential->token]),
                ['exposure' => CredentialExposure::Publica->value])
            ->assertForbidden();
    }

    public function test_reporting_a_credentialed_pet_as_lost_opens_the_form_prefilled(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = Pet::factory()->create(['species' => Species::DOG->value, 'name' => 'Rocco']);

        $credential = PetCredential::factory()->forPet($pet)->create([
            'user_id' => $owner->id,
            'species' => Species::DOG->value,
        ]);

        $this->actingAs($owner)
            ->get(route('credential.report-lost', ['petCredential' => $credential->token]))
            ->assertRedirect(route('lost-dogs.create'))
            ->assertSessionHas('_old_input');

        $this->assertSame('Rocco', session('_old_input')['pet_name']);
    }

    public function test_the_prefill_carries_the_contact_and_zone_of_the_post(): void
    {
        $pet = Pet::factory()->create(['name' => 'Rocco']);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'contact_id' => Contact::factory()->create(['firstname' => 'Laura', 'email' => 'a@example.com'])->id,
            'location_id' => Location::factory()->create(['city' => 'La Plata', 'state' => 'Buenos Aires'])->id,
        ]);

        $values = resolve(CredentialPrefillService::class)->forPet($pet);

        $this->assertSame('Rocco', $values['pet_name']);
        $this->assertSame('Laura', $values['contact_name']);
        $this->assertSame('a@example.com', $values['contact_email_confirmation']);
        $this->assertSame('La Plata', $values['location_city']);
        $this->assertSame($pet->id, $values['pet_id']);
    }

    public function test_the_family_sees_its_own_credentials_listed(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        PetCredential::factory()->forPet(Pet::factory()->create())->create([
            'user_id' => $owner->id,
            'pet_name' => 'Rocco',
        ]);

        PetCredential::factory()->forPet(Pet::factory()->create())->create(['pet_name' => 'Ajeno']);

        $this->actingAs($owner)
            ->get(route('pets.mine'))
            ->assertOk()
            ->assertSee('Rocco')
            ->assertDontSee('Ajeno');
    }

    public function test_the_landing_page_shows_both_plans(): void
    {
        $this->get(route('credential.landing'))
            ->assertOk()
            ->assertSee('Identificación de Mascota');
    }

    public function test_the_landing_nav_links_to_the_idm_page(): void
    {
        $this->get(route('credential.landing'))
            ->assertOk()
            ->assertSee(route('credential.landing'), false)
            ->assertSee('IDM · Identificación de Mascota');
    }
}
