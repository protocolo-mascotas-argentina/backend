<?php

namespace Tests\Feature;

use App\Http\Requests\FoundDogRequest;
use App\Http\Requests\LostDogRequest;
use App\Models\Breed;
use App\Models\User;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

/**
 * The collar answer is mandatory on the public lost/found forms, and the
 * chapita is only ever asked alongside a collar.
 */
#[CoversClass(LostDogRequest::class)]
#[CoversClass(FoundDogRequest::class)]
class PetFormAccessoriesTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeRecaptcha();
        Storage::fake('public');
        Queue::fake();

        $this->actingAs(User::factory()->create());
    }

    public function test_lost_form_rejects_a_submission_without_a_collar_answer(): void
    {
        $response = $this->post(route('lost-dogs.store'), $this->payload('LD'));

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['collar']);
    }

    public function test_found_form_rejects_a_submission_without_a_collar_answer(): void
    {
        $response = $this->post(route('found-dogs.store'), $this->payload('FD'));

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['collar']);
    }

    public function test_a_collar_demands_its_colour_description_and_chapita_answer(): void
    {
        $response = $this->post(route('lost-dogs.store'), $this->payload('LD', ['collar' => 'Y']));

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['collar_color', 'collar_description', 'idtag']);
    }

    public function test_a_chapita_demands_what_is_written_on_it(): void
    {
        $response = $this->post(route('lost-dogs.store'), $this->payload('LD', [
            'collar' => 'Y',
            'collar_color' => '#00FF00',
            'collar_description' => 'Collar verde de tela',
            'idtag' => 'Y',
        ]));

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['idtag_description']);
    }

    public function test_no_collar_means_the_chapita_is_never_demanded(): void
    {
        $response = $this->post(route('lost-dogs.store'), $this->payload('LD', ['collar' => 'N']));

        $response->assertStatus(200);
        $response->assertJson(['status' => 'OK']);
    }

    public function test_an_unsure_collar_answer_is_accepted_with_the_mirrored_chapita(): void
    {
        $response = $this->post(route('found-dogs.store'), $this->payload('FD', [
            'collar' => 'U',
            'idtag' => 'U',
        ]));

        $response->assertStatus(200);
        $response->assertJson(['status' => 'OK']);
    }

    public function test_a_complete_collar_and_chapita_answer_is_accepted(): void
    {
        $response = $this->post(route('lost-dogs.store'), $this->payload('LD', [
            'collar' => 'Y',
            'collar_color' => '#00FF00',
            'collar_description' => 'Collar verde de tela',
            'idtag' => 'Y',
            'idtag_description' => 'Bobby - 11 5555 5555',
        ]));

        $response->assertStatus(200);
        $response->assertJson(['status' => 'OK']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $prefix, array $overrides = []): array
    {
        $eventId = date('Ymd').'-'.$prefix.'-'.str()->random(20);

        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Labrador',
            'enabled' => true,
        ]);

        return array_merge([
            'event_id' => $eventId,
            'contact_name' => 'Juan Perez',
            'contact_phone' => '1234567890',
            'contact_phone_confirmation' => '1234567890',
            'contact_email' => 'juan@example.com',
            'contact_email_confirmation' => 'juan@example.com',
            'day' => (int) date('d'),
            'month' => (int) date('n'),
            'year' => (int) date('Y'),
            'pet_name' => 'Bobby',
            'pet_gender' => 'M',
            'pet_breed_id' => $breed->id,
            'pet_age_estimate' => 'A',
            'pet_coat_color_1' => '#000000',
            'storytelling' => 'Se escapó del patio cuando entró el repartidor y salió corriendo hacia la avenida.',
            'uploaded_photos' => $this->stagePhotos($eventId),
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'location_zone' => 'Centro',
            'location_street' => 'Calle 50',
            'location_number' => 123,
            'location_postal_code' => '1900',
            'g-recaptcha-response' => 'test-token',
        ], $overrides);
    }

    /**
     * @return array<int, string>
     */
    private function stagePhotos(string $eventId): array
    {
        return array_map(function () use ($eventId) {
            $name = 'photo_'.md5(uniqid((string) mt_rand(), true)).'.jpg';
            Storage::disk('public')->put('uploads/'.$eventId.'/'.$name, 'fake-image-'.$name);

            return $name;
        }, range(1, (int) config('biz.form_photos.min')));
    }
}
