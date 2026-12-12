<?php

namespace Tests\Feature;

use App\Actions\GeoCodeLocation;
use App\Http\Controllers\CredentialController;
use App\Mail\CredentialIssuedEmail;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\User;
use App\Services\Process\ProcessCredential;
use App\Utils\Enums\CredentialPlan;
use App\Utils\Enums\CredentialStatus;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(CredentialController::class)]
#[CoversClass(ProcessCredential::class)]
class CredentialIssuanceTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeRecaptcha();

        $geocoder = Mockery::mock(GeoCodeLocation::class);
        $geocoder->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $geocoder);

        Mail::fake();

    }

    /**
     * @return array<string, mixed>
     */
    private function formPayload(array $overrides = []): array
    {
        return array_merge([
            'event_id' => date('Ymd').'-CD-'.Str::random(20),
            'plan' => CredentialPlan::Annual->value,
            'exposure' => 'P',
            'contact_name' => 'Laura Gómez',
            'contact_phone' => '1122334455',
            'contact_phone_confirmation' => '1122334455',
            'contact_email' => 'familia@example.com',
            'contact_email_confirmation' => 'familia@example.com',
            'day' => 5,
            'month' => 3,
            'year' => 2020,
            'pet_name' => 'Rocco',
            'pet_gender' => 'M',
            'pet_age_estimate' => 'A',
            'pet_coat_color_1' => '#000000',
            'card_type' => 'P',
            'acquisition_type' => 'A',
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'location_zone' => 'Centro',
            'uploaded_photos' => [
                'photo_'.str_repeat('a', 32).'.jpg',
                'photo_'.str_repeat('b', 32).'.jpg',
                'photo_'.str_repeat('c', 32).'.jpg',
                'photo_'.str_repeat('d', 32).'.jpg',
            ],
            'g-recaptcha-response' => 'test-token',
        ], $overrides);
    }

    public function test_the_form_issues_an_annual_credential_for_free(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)
            ->post(route('credential-dogs.store'), $this->formPayload(['plan' => CredentialPlan::ThreeYear->value]));

        $submission = FormSubmission::query()->firstOrFail();
        $response->assertOk()->assertJsonPath('redirect', route('submissions.complete', ['token' => $submission->event_id]));
        $this->assertSame(FormType::CREDENTIAL_DOG->value, $submission->type);

        $credential = PetCredential::query()->sole();
        $this->assertTrue($submission->fresh()->reportable->is($credential));
        $this->assertSame('Rocco', $credential->pet_name);
        $this->assertSame(CredentialPlan::Annual, $credential->plan);
        $this->assertSame(CredentialStatus::Active, $credential->status);
        $this->assertSame($user->id, $credential->user_id);
        $this->assertEqualsWithDelta(now()->addYear()->timestamp, $credential->expires_at->timestamp, 60);
        Mail::assertSent(CredentialIssuedEmail::class);
    }

    public function test_processing_the_same_submission_twice_issues_one_credential(): void
    {
        $submission = FormSubmission::query()->create([
            'type' => FormType::CREDENTIAL_DOG->value,
            'form_id' => 'credential-D-v2',
            'event_id' => date('Ymd').'-CD-'.Str::random(20),
            'payload' => json_encode($this->formPayload()),
        ]);

        resolve(ProcessCredential::class)->execute($submission);
        resolve(ProcessCredential::class)->execute($submission->fresh());

        $this->assertSame(1, PetCredential::query()->count());
    }

    public function test_prefilled_form_is_refused_to_anyone_but_the_owner(): void
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $stranger = User::factory()->create(['email_verified_at' => now()]);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($stranger)
            ->get(route('credential-dogs.create', ['pet' => $pet->id]))
            ->assertForbidden();
    }

    public function test_a_pet_that_already_has_a_credential_cannot_get_a_second_one(): void
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $owner = User::factory()->create(['email_verified_at' => now()]);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => $owner->id,
        ]);

        PetCredential::factory()->forPet($pet)->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->get(route('credential-dogs.create', ['pet' => $pet->id]))
            ->assertStatus(409);
    }

    public function test_the_prefilled_credential_attaches_to_the_pet_that_was_posted(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = Pet::factory()->create(['species' => Species::DOG->value, 'name' => 'Rocco']);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)->post(
            route('credential-dogs.store'),
            $this->formPayload(['pet_id' => $pet->id])
        );

        $credential = PetCredential::query()->firstOrFail();

        $this->assertSame($pet->id, $credential->petable_id);
        $this->assertSame(1, Pet::query()->count());
    }

    public function test_the_blank_form_renders_for_both_species(): void
    {
        $this->get(route('credential-dogs.create'))->assertOk()->assertSee('IDM Canino');
        $this->get(route('credential-cats.create'))->assertOk()->assertSee('IDM Felino');
    }

    public function test_the_form_says_the_document_is_free_and_offers_no_plans(): void
    {
        $this->get(route('credential-dogs.create'))
            ->assertOk()
            ->assertSee('Es gratis y vale por un año.')
            ->assertDontSee('Servicio arancelado')
            ->assertDontSee('IDM por 3 años');
    }

    public function test_the_prefilled_form_arrives_with_the_pets_data_filled_in(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = Pet::factory()->create(['species' => Species::DOG->value, 'name' => 'Rocco']);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('credential-dogs.create', ['pet' => $pet->id]))
            ->assertOk()
            ->assertSee('Confirmá los datos de Rocco')
            ->assertSee('value="Rocco"', false);
    }

    public function test_the_form_registers_its_event_id_so_photos_can_be_staged(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get(route('credential-dogs.create'));
        $response->assertOk();

        $eventId = $response->viewData('eventId');

        $this->assertContains($eventId, (array) session('form_event_ids'));

        $this->actingAs($user)
            ->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('rocco.jpg'),
            ])
            ->assertOk()
            ->assertJsonStructure(['name', 'url']);

        $this->assertNotEmpty(Storage::disk('public')->files('uploads/'.$eventId));
    }
}
