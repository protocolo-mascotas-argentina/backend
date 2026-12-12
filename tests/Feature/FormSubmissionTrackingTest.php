<?php

namespace Tests\Feature;

use App\Models\Breed;
use App\Models\FormSubmission;
use App\Models\User;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Jenssegers\Agent\Agent;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(FormSubmission::class)]
class FormSubmissionTrackingTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeRecaptcha();
        Storage::fake('public');
        Queue::fake();

        // Publishing is restricted to verified accounts.
        $this->actingAs(User::factory()->create());
    }

    public function test_lost_dog_form_captures_ip_and_user_agent(): void
    {
        $eventId = date('Ymd').'-LD-'.str()->random(20);

        $breed = Breed::create([
            'species' => Species::DOG->value,
            'name' => 'Labrador',
            'enabled' => true,
        ]);

        $formData = [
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
            'collar' => 'N',
            'uploaded_photos' => $this->stageUploadedPhotos($eventId),
            'location_state' => 'Buenos Aires',
            'location_city' => 'La Plata',
            'location_zone' => 'Centro',
            'location_street' => 'Calle 50',
            'location_number' => 123,
            'location_postal_code' => '1900',
            'g-recaptcha-response' => 'test-token',
        ];

        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15',
        ])->post(route('lost-dogs.store'), $formData);

        $response->assertStatus(200);

        $formSubmission = FormSubmission::where('event_id', $eventId)->first();
        $this->assertNotNull($formSubmission);
        $this->assertNotNull($formSubmission->ip_address);
        $this->assertEquals(
            'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15',
            $formSubmission->user_agent
        );
    }

    public function test_quick_sighting_captures_ip_and_user_agent(): void
    {
        $eventId = date('Ymd').'-QS-'.str()->random(20);

        $formData = [
            'event_id' => $eventId,
            'pet_gender' => 'M',
            'pet_species' => 'DOG',
            'description' => 'Un perro mediano color marron visto en la plaza',
            'gps_latitude' => -34.6037,
            'gps_longitude' => -58.3816,
            'photos' => [
                UploadedFile::fake()->image('photo1.jpg', 800, 600),
                UploadedFile::fake()->image('photo2.jpg', 800, 600),
            ],
        ];

        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/110.0.0.0 Mobile Safari/537.36',
        ])->post(route('quick-sighting.store'), $formData);

        $response->assertStatus(200);

        $formSubmission = FormSubmission::where('event_id', $eventId)->first();
        $this->assertNotNull($formSubmission);
        $this->assertNotNull($formSubmission->ip_address);
        $this->assertEquals(
            'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/110.0.0.0 Mobile Safari/537.36',
            $formSubmission->user_agent
        );
    }

    public function test_parsed_agent_returns_agent_instance(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1',
        ]);

        $agent = $formSubmission->parsedAgent();

        $this->assertInstanceOf(Agent::class, $agent);
        $this->assertTrue($agent->isMobile());
        $this->assertEquals('Safari', $agent->browser());
        $this->assertEquals('iOS', $agent->platform());
    }

    public function test_parsed_agent_handles_null_user_agent(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'user_agent' => null,
        ]);

        $agent = $formSubmission->parsedAgent();

        $this->assertInstanceOf(Agent::class, $agent);
    }

    public function test_parsed_agent_detects_desktop_browser(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        ]);

        $agent = $formSubmission->parsedAgent();

        $this->assertFalse($agent->isMobile());
        $this->assertFalse($agent->isTablet());
        $this->assertTrue($agent->isDesktop());
        $this->assertEquals('Chrome', $agent->browser());
        $this->assertEquals('Windows', $agent->platform());
    }

    public function test_factory_generates_ip_and_user_agent(): void
    {
        $formSubmission = FormSubmission::factory()->create();

        $this->assertNotNull($formSubmission->ip_address);
        $this->assertNotNull($formSubmission->user_agent);
    }

    /**
     * @return array<int, string>
     */
    private function stageUploadedPhotos(string $eventId): array
    {
        return array_map(
            fn () => $this->stageUploadedPhoto($eventId),
            range(1, (int) config('biz.form_photos.min'))
        );
    }

    private function stageUploadedPhoto(string $eventId): string
    {
        $name = 'photo_'.md5(Str::random(32)).'.jpg';
        Storage::disk('public')->put('uploads/'.$eventId.'/'.$name, 'fake-'.$name);

        return $name;
    }
}
