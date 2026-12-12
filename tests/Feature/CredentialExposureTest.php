<?php

namespace Tests\Feature;

use App\Http\Controllers\PetCredentialController;
use App\Mail\CredentialRevealAlertEmail;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\PetCredentialReveal;
use App\Models\User;
use App\Utils\Enums\CredentialExposure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(PetCredentialController::class)]
class CredentialExposureTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeRecaptcha();
        Mail::fake();
    }

    private function credential(CredentialExposure $exposure = CredentialExposure::Publica): PetCredential
    {
        $pet = Pet::factory()->create(['name' => 'Rocco']);

        return PetCredential::factory()
            ->forPet($pet)
            ->exposure($exposure)
            ->create(['pet_name' => 'Rocco']);
    }

    public function test_a_public_credential_shows_the_pet_to_a_stranger(): void
    {
        $credential = $this->credential();

        $this->get($credential->publicUrl())
            ->assertOk()
            ->assertSee('Rocco')
            ->assertSee($credential->reference())
            ->assertSee('Ver datos de contacto');
    }

    public function test_a_community_credential_hides_the_pet_from_guests_but_not_from_accounts(): void
    {
        $credential = $this->credential(CredentialExposure::Comunidad);

        $this->get($credential->publicUrl())
            ->assertOk()
            ->assertDontSee('Ver datos de contacto')
            ->assertSee('ficha privada');

        $this->actingAs(User::factory()->create())
            ->get($credential->publicUrl())
            ->assertOk()
            ->assertSee('Rocco');
    }

    public function test_a_switched_off_credential_only_takes_a_message(): void
    {
        $credential = $this->credential(CredentialExposure::Apagada);

        $this->get($credential->publicUrl())
            ->assertOk()
            ->assertDontSee('Rocco')
            ->assertSee('Avisar a la familia');

        $this->post(route('pet.credential.message', ['petCredential' => $credential->token]), [
            'finder_name' => 'Vecina',
            'finder_phone' => '1122334455',
            'message' => 'Está en mi patio, en Berisso, sana y salva.',
            'g-recaptcha-response' => 'test-token',
        ])->assertRedirect();

        $reveal = PetCredentialReveal::query()->firstOrFail();
        $this->assertSame(PetCredentialReveal::KIND_MESSAGE, $reveal->kind);
        $this->assertSame('Vecina', $reveal->finder_name);

        Mail::assertSent(CredentialRevealAlertEmail::class);
    }

    public function test_asking_for_the_contact_is_recorded_and_the_family_is_told(): void
    {
        $credential = $this->credential();

        $this->post(route('pet.credential.reveal', ['petCredential' => $credential->token]))
            ->assertRedirect();

        $this->assertSame(1, PetCredentialReveal::query()->where('kind', PetCredentialReveal::KIND_REVEAL)->count());

        Mail::assertSent(CredentialRevealAlertEmail::class);
    }

    public function test_a_switched_off_credential_refuses_the_reveal_endpoint(): void
    {
        $credential = $this->credential(CredentialExposure::Apagada);

        $this->post(route('pet.credential.reveal', ['petCredential' => $credential->token]))
            ->assertForbidden();
    }

    public function test_an_expired_credential_past_grace_shows_no_data(): void
    {
        $credential = $this->credential();
        $credential->update(['expires_at' => now()->subDays(45)]);

        $this->get($credential->publicUrl())
            ->assertOk()
            ->assertDontSee('Rocco')
            ->assertSee('Este IDM no está vigente');
    }

    public function test_a_credential_inside_its_grace_window_still_shows_the_pet(): void
    {
        $credential = $this->credential();
        $credential->update(['expires_at' => now()->subDays(5)]);

        $this->get($credential->publicUrl())
            ->assertOk()
            ->assertSee('Rocco')
            ->assertSee('Vencida');
    }

    public function test_the_printed_number_only_resolves_when_direct_access_is_on(): void
    {
        $credential = $this->credential();

        $this->get('/idm/'.$credential->referenceCompact())->assertNotFound();

        $credential->update(['direct_access' => true]);

        $this->get('/idm/'.$credential->referenceCompact())->assertOk()->assertSee('Rocco');
    }

    public function test_old_numeric_links_redirect_to_the_token_url(): void
    {
        $credential = $this->credential();

        $this->get('/idm/'.$credential->id)
            ->assertRedirect($credential->publicUrl());
    }

    public function test_the_printable_card_is_only_for_the_family(): void
    {
        $credential = $this->credential();

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('pet.credential.pdf', ['petCredential' => $credential->token]))
            ->assertForbidden();

        $owner = $credential->user;
        $owner->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($owner)
            ->get(route('pet.credential.pdf', ['petCredential' => $credential->token]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
