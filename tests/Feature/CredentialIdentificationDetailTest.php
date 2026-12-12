<?php

namespace Tests\Feature;

use App\Actions\GeoCodeLocation;
use App\Enums\OrderStatus;
use App\Events\OrderPaid;
use App\Models\LostPet;
use App\Models\Order;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\User;
use App\Services\Process\ProcessCredential;
use App\Utils\Enums\CoatPattern;
use App\Utils\Enums\EarType;
use App\Utils\Enums\TailType;
use Database\Seeders\ServiceProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

/**
 * The IDM asks for what identifies one animal, where a case form asks for what
 * compares two. These cover the difference.
 */
#[CoversClass(ProcessCredential::class)]
class CredentialIdentificationDetailTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeRecaptcha();
        Mail::fake();
        $this->seed(ServiceProductSeeder::class);

        $geocoder = Mockery::mock(GeoCodeLocation::class);
        $geocoder->shouldReceive('execute')->andReturn([]);
        $this->app->instance(GeoCodeLocation::class, $geocoder);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function formPayload(array $photos, array $overrides = []): array
    {
        return array_merge([
            'plan' => '1y',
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
            'uploaded_photos' => $photos,
            'g-recaptcha-response' => 'test-token',
        ], $overrides);
    }

    /**
     * @return array<int, string>
     */
    private function stagePhotos(User $user, string $eventId, int $count): array
    {
        $names = [];

        for ($i = 0; $i < $count; $i++) {
            $response = $this->actingAs($user)->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image("rocco-{$i}.jpg", 10 + $i, 10),
            ]);

            $response->assertOk();
            $names[] = $response->json('name');
        }

        return $names;
    }

    private function eventIdFor(User $user): string
    {
        return $this->actingAs($user)
            ->get(route('credential-dogs.create'))
            ->viewData('eventId');
    }

    public function test_the_form_demands_the_full_set_of_photos(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $eventId = $this->eventIdFor($user);
        $photos = $this->stagePhotos($user, $eventId, 2);

        $this->actingAs($user)
            ->post(route('credential-dogs.store'), $this->formPayload($photos, ['event_id' => $eventId]))
            ->assertSessionHasErrors('uploaded_photos');
    }

    public function test_photos_keep_the_angle_they_were_taken_from(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $eventId = $this->eventIdFor($user);
        $photos = $this->stagePhotos($user, $eventId, 4);

        $this->actingAs($user)->post(route('credential-dogs.store'), $this->formPayload($photos, [
            'event_id' => $eventId,
            'uploaded_photo_roles' => [
                $photos[0] => 'frente',
                $photos[1] => 'lomo',
                $photos[2] => 'cola',
                $photos[3] => 'inventado',
            ],
        ]))->assertOk();

        $order = Order::query()->firstOrFail();
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        OrderPaid::dispatch($order);

        $media = PetCredential::query()->firstOrFail()->petable->getMedia('photos');

        $this->assertCount(4, $media);
        $this->assertSame('frente', $media[0]->getCustomProperty('slot'));
        $this->assertSame('lomo', $media[1]->getCustomProperty('slot'));
        $this->assertSame('cola', $media[2]->getCustomProperty('slot'));
        $this->assertNull($media[3]->getCustomProperty('slot'), 'Un ángulo inventado no debe guardarse.');
    }

    public function test_an_exact_birth_date_beats_the_age_band(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $eventId = $this->eventIdFor($user);
        $photos = $this->stagePhotos($user, $eventId, 4);

        $this->actingAs($user)->post(route('credential-dogs.store'), $this->formPayload($photos, [
            'event_id' => $eventId,
            'pet_date_of_birth' => '2019-07-14',
        ]))->assertOk();

        $order = Order::query()->firstOrFail();
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        OrderPaid::dispatch($order);

        $pet = PetCredential::query()->firstOrFail()->petable;

        $this->assertSame('2019-07-14', $pet->date_of_birth->format('Y-m-d'));
        $this->assertTrue($pet->is_exact_dob);
    }

    public function test_the_tail_is_described_and_the_matching_flag_derived_from_it(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $eventId = $this->eventIdFor($user);
        $photos = $this->stagePhotos($user, $eventId, 4);

        $this->actingAs($user)->post(route('credential-dogs.store'), $this->formPayload($photos, [
            'event_id' => $eventId,
            'pet_tail_type' => TailType::Cortada->value,
            'pet_tail_notes' => 'Amputada de cachorro, queda un muñón de 4 cm.',
            'pet_ear_type' => EarType::Semierguidas->value,
            'pet_coat_pattern' => CoatPattern::Atigrado->value,
            'pet_weight_kg' => 18.4,
            'pet_height_cm' => 52,
        ]))->assertOk();

        $order = Order::query()->firstOrFail();
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        OrderPaid::dispatch($order);

        $pet = PetCredential::query()->firstOrFail()->petable;

        $this->assertSame(TailType::Cortada, $pet->tail_type);
        $this->assertSame('Amputada de cachorro, queda un muñón de 4 cm.', $pet->tail_notes);
        $this->assertSame(EarType::Semierguidas, $pet->ear_type);
        $this->assertSame(CoatPattern::Atigrado, $pet->coat_pattern);
        $this->assertSame('18.40', $pet->weight_kg);
        $this->assertSame(52, $pet->height_cm);

        // The flag the search filters and the comparison table already read.
        $this->assertSame(0, (int) $pet->tail_length);
    }

    public function test_the_paperwork_lands_on_the_document(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $eventId = $this->eventIdFor($user);
        $photos = $this->stagePhotos($user, $eventId, 4);

        $this->actingAs($user)->post(route('credential-dogs.store'), $this->formPayload($photos, [
            'event_id' => $eventId,
            'tattoo_code' => 'AR-99887',
            'sterilized_at' => '2021-05-10',
            'sterilized_by' => 'Veterinaria San Roque',
            'health_book_number' => 'LS-4512',
            'rabies_vaccinated_at' => '2026-03-02',
        ]))->assertOk();

        $order = Order::query()->firstOrFail();
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        OrderPaid::dispatch($order);

        $credential = PetCredential::query()->firstOrFail();

        $this->assertSame('AR-99887', $credential->tattoo_code);
        $this->assertSame('2021-05-10', $credential->sterilized_at->format('Y-m-d'));
        $this->assertSame('Veterinaria San Roque', $credential->sterilized_by);
        $this->assertSame('LS-4512', $credential->health_book_number);
        $this->assertSame('2026-03-02', $credential->rabies_vaccinated_at->format('Y-m-d'));
    }

    public function test_a_prefilled_document_enriches_the_pet_already_published(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = Pet::factory()->create([
            'species' => 'D',
            'name' => 'Rocco',
            'weight_kg' => null,
            'tail_type' => null,
        ]);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => $owner->id,
        ]);

        $eventId = $this->eventIdFor($owner);
        $photos = $this->stagePhotos($owner, $eventId, 4);

        $this->actingAs($owner)->post(route('credential-dogs.store'), $this->formPayload($photos, [
            'event_id' => $eventId,
            'pet_id' => $pet->id,
            'pet_weight_kg' => 9.2,
            'pet_tail_type' => TailType::Enroscada->value,
            'pet_date_of_birth' => '2018-01-20',
        ]))->assertOk();

        $order = Order::query()->firstOrFail();
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        OrderPaid::dispatch($order);

        $pet->refresh();

        $this->assertSame('9.20', $pet->weight_kg);
        $this->assertSame(TailType::Enroscada, $pet->tail_type);
        $this->assertSame('2018-01-20', $pet->date_of_birth->format('Y-m-d'));
        $this->assertTrue($pet->is_exact_dob);
        $this->assertCount(4, $pet->getMedia('photos'), 'Las fotos del documento se suman a la mascota publicada.');
    }

    public function test_the_upload_endpoint_lets_a_credential_stage_more_photos_than_a_case(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $eventId = $this->eventIdFor($user);

        $this->stagePhotos($user, $eventId, 11);

        $this->assertCount(11, Storage::disk('public')->files('uploads/'.$eventId));
    }

    public function test_a_case_form_keeps_its_own_lower_cap(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $eventId = date('Ymd').'-LD-'.Str::random(20);

        $this->withSession(['form_event_ids' => [$eventId]]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)
                ->withSession(['form_event_ids' => [$eventId]])
                ->post(route('form-photos.store', ['eventId' => $eventId]), [
                    'photo' => UploadedFile::fake()->image("dog-{$i}.jpg", 10 + $i, 10),
                ])->assertOk();
        }

        $this->actingAs($user)
            ->withSession(['form_event_ids' => [$eventId]])
            ->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('dog-11.jpg', 30, 10),
            ])
            ->assertStatus(422)
            ->assertJson(['error' => 'max_photos_reached']);
    }

    public function test_heterochromia_is_recorded_as_two_eye_colours(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $eventId = $this->eventIdFor($user);
        $photos = $this->stagePhotos($user, $eventId, 4);

        $this->actingAs($user)->post(route('credential-dogs.store'), $this->formPayload($photos, [
            'event_id' => $eventId,
            'pet_eyes_color' => '#4A90D9',
            'pet_eyes_color_2' => '#5A3C28',
        ]))->assertOk();

        $order = Order::query()->firstOrFail();
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        OrderPaid::dispatch($order);

        $pet = PetCredential::query()->firstOrFail()->petable;

        $this->assertSame('#4A90D9', $pet->eyes_color);
        $this->assertSame('#5A3C28', $pet->eyes_color_2);
    }

    public function test_the_eye_fields_live_together_behind_one_tap(): void
    {
        $response = $this->get(route('credential-dogs.create'));

        $response->assertOk()
            ->assertSee('Tiene un ojo de cada color')
            ->assertSee('Heterocromía: por ejemplo, un ojo zarco y el otro marrón.');

        // Both selects belong to the same block, so the colour is asked for once.
        $this->assertSame(1, substr_count($response->getContent(), 'id="pet_eyes_color"'));
        $this->assertSame(1, substr_count($response->getContent(), 'id="pet_eyes_color_2"'));
    }
}
