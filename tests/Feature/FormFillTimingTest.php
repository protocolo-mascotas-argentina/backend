<?php

namespace Tests\Feature;

use App\Models\Breed;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Forms\FormTimingService;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(FormTimingService::class)]
class FormFillTimingTest extends TestCase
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

    public function test_the_clock_runs_from_the_moment_the_form_is_served(): void
    {
        $eventId = $this->openLostDogForm();

        $this->travel(4)->minutes();

        $this->post(route('lost-dogs.store'), $this->lostDogPayload($eventId))->assertStatus(200);

        $submission = FormSubmission::where('event_id', $eventId)->firstOrFail();

        $this->assertNotNull($submission->form_started_at);
        $this->assertSame(240, $submission->fill_seconds);
    }

    public function test_a_submission_without_a_matching_open_form_carries_no_timing(): void
    {
        $eventId = date('Ymd').'-LD-'.Str::random(20);

        $this->post(route('lost-dogs.store'), $this->lostDogPayload($eventId))->assertStatus(200);

        $submission = FormSubmission::where('event_id', $eventId)->firstOrFail();

        $this->assertNull($submission->form_started_at);
        $this->assertNull($submission->fill_seconds);
    }

    public function test_a_form_left_open_past_the_cap_is_not_counted_as_a_fill_time(): void
    {
        $eventId = $this->openLostDogForm();

        $this->travel(config('biz.form_timing.max_seconds') + 60)->seconds();

        $this->post(route('lost-dogs.store'), $this->lostDogPayload($eventId))->assertStatus(200);

        $submission = FormSubmission::where('event_id', $eventId)->firstOrFail();

        $this->assertNotNull($submission->form_started_at);
        $this->assertNull($submission->fill_seconds);
    }

    public function test_the_wizard_step_times_are_stored_and_kept_out_of_the_payload(): void
    {
        $eventId = $this->openLostDogForm();

        $this->post(route('lost-dogs.store'), $this->lostDogPayload($eventId, [
            'step_timings' => json_encode(['mascota' => 90, 'lugar' => 45, 'fotos' => 120]),
        ]))->assertStatus(200);

        $submission = FormSubmission::where('event_id', $eventId)->firstOrFail();

        // MySQL reorders the keys of a JSON column, so compare by content.
        $this->assertEquals(['mascota' => 90, 'lugar' => 45, 'fotos' => 120], $submission->step_seconds);
        $this->assertArrayNotHasKey('step_timings', $submission->getPayload());
    }

    public function test_step_times_the_browser_made_up_are_discarded(): void
    {
        $eventId = $this->openLostDogForm();

        $this->post(route('lost-dogs.store'), $this->lostDogPayload($eventId, [
            'step_timings' => json_encode([
                'mascota' => 30,
                'no_such_step' => 500,
                'lugar' => 'un rato',
                'fotos' => -10,
                'contacto' => config('biz.form_timing.max_seconds') + 1,
            ]),
        ]))->assertStatus(200);

        $submission = FormSubmission::where('event_id', $eventId)->firstOrFail();

        $this->assertSame(['mascota' => 30], $submission->step_seconds);
    }

    public function test_a_form_submitted_without_step_times_stores_none(): void
    {
        $eventId = $this->openLostDogForm();

        $this->post(route('lost-dogs.store'), $this->lostDogPayload($eventId))->assertStatus(200);

        $this->assertNull(FormSubmission::where('event_id', $eventId)->firstOrFail()->step_seconds);
    }

    /**
     * Open the form the way a family does, and hand back the event id it minted.
     */
    private function openLostDogForm(): string
    {
        // Frozen so that travelling forward measures exactly the interval asked
        // for, instead of that plus however long the request itself took.
        $this->freezeTime();

        $response = $this->get(route('lost-dogs.create'));
        $response->assertStatus(200);

        return $response->viewData('eventId');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function lostDogPayload(string $eventId, array $overrides = []): array
    {
        $breed = Breed::firstOrCreate(
            ['species' => Species::DOG->value, 'name' => 'Labrador'],
            ['enabled' => true]
        );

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
            'collar' => 'N',
            'uploaded_photos' => $this->stageUploadedPhotos($eventId),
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
    private function stageUploadedPhotos(string $eventId): array
    {
        return array_map(
            fn (): string => $this->stageUploadedPhoto($eventId),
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
