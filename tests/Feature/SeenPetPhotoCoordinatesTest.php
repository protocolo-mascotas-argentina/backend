<?php

namespace Tests\Feature;

use App\Http\Controllers\SeenPetsController;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(SeenPetsController::class)]
class SeenPetPhotoCoordinatesTest extends TestCase
{
    use DatabaseTransactions;
    use MocksRecaptcha;

    private string $eventId = '20260414-SP-abcdefghijklmnopqrst';

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->fakeRecaptcha();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('storage/uploads/'.$this->eventId));

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'g-recaptcha-response' => 'test-token',
            'event_id' => $this->eventId,
            'pet_gender' => 'U',
            'pet_remarks' => 'Perro marrón suelto en la plaza, con collar rojo.',
            'sighting_datetime' => now()->subHour()->format('Y-m-d\TH:i'),
            'photo-front' => UploadedFile::fake()->image('avistaje.jpg'),
        ], $overrides);
    }

    public function test_the_form_carries_the_coordinates_the_browser_read_from_the_photo(): void
    {
        $response = $this->actingAs(User::factory()->create())->postJson(
            route('seen-pets.store'),
            $this->payload([
                'gps_latitude' => '-34.6037',
                'gps_longitude' => '-58.3816',
            ])
        );

        $response->assertOk();

        $payload = FormSubmission::where('event_id', $this->eventId)->sole()->getPayload();

        $this->assertSame('-34.6037', $payload['gps_latitude']);
        $this->assertSame('-58.3816', $payload['gps_longitude']);
    }

    public function test_a_sighting_without_coordinates_is_still_accepted(): void
    {
        $response = $this->actingAs(User::factory()->create())->postJson(
            route('seen-pets.store'),
            $this->payload()
        );

        $response->assertOk();
        $this->assertDatabaseHas('form_submissions', ['event_id' => $this->eventId]);
    }

    public function test_impossible_coordinates_are_rejected(): void
    {
        $response = $this->actingAs(User::factory()->create())->postJson(
            route('seen-pets.store'),
            $this->payload(['gps_latitude' => '-134.6', 'gps_longitude' => 'north'])
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['gps_latitude', 'gps_longitude']);
    }
}
