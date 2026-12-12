<?php

namespace Tests\Feature;

use App\Http\Controllers\QuickSightingController;
use App\Jobs\ProcessQuickSightseeingJob;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Settings\QuickSightingSettings;
use App\Utils\Enums\SightseeingVisibility;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(QuickSightingController::class)]
class QuickSightingControllerTest extends TestCase
{
    use DatabaseTransactions;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'event_id' => date('Ymd').'-QS-'.Str::random(20),
            'pet_species' => 'DOG',
            'pet_gender' => 'M',
            'description' => 'Vi un perro marrón mediano corriendo por la calle',
            'gps_latitude' => '-34.603722',
            'gps_longitude' => '-58.381592',
            'gps_accuracy' => '10',
            'photos' => [
                UploadedFile::fake()->image('photo1.jpg', 800, 600),
                UploadedFile::fake()->image('photo2.jpg', 800, 600),
            ],
        ], $overrides);
    }

    public function test_create_explains_what_is_missing_instead_of_disabling_the_submit_button(): void
    {
        QuickSightingSettings::fake(['liveFollowupV2' => false, 'delayMinutes' => 5]);

        $response = $this->get(route('quick-sighting.create'));

        $response->assertOk();
        $response->assertSee('id="quickSightingForm" enctype="multipart/form-data" novalidate', false);
        $response->assertSee('<button type="submit" class="submit-btn is-incomplete" id="submitBtn" data-label="Enviar reporte">', false);
        $response->assertSee('id="missingSummary"', false);
        $response->assertSee('id="descriptionError"', false);
        $response->assertSee('Falta la descripción');
        $response->assertSeeInOrder(['¿Cómo es?', '¿Tenía collar, chapita o ropa?', '¿Dónde estaba?', '¿Qué hacía y hacia dónde iba?']);
    }

    public function test_create_drops_the_purple_browser_bar_with_the_live_followup_switch(): void
    {
        QuickSightingSettings::fake(['liveFollowupV2' => true, 'delayMinutes' => 5]);

        $this->get(route('quick-sighting.create'))
            ->assertOk()
            ->assertSee('<meta name="theme-color" content="#f3f4f6">', false)
            ->assertSee('<body class="mm-v2">', false);
    }

    public function test_create_keeps_the_purple_look_without_the_live_followup_switch(): void
    {
        QuickSightingSettings::fake(['liveFollowupV2' => false, 'delayMinutes' => 5]);

        $this->get(route('quick-sighting.create'))
            ->assertOk()
            ->assertSee('<meta name="theme-color" content="#667eea">', false)
            ->assertDontSee('class="mm-v2"', false);
    }

    public function test_create_only_mentions_publishing_a_retained_animal_as_found(): void
    {
        $this->get(route('quick-sighting.create'))
            ->assertOk()
            ->assertSee('Si tenés a este animal retenido en tu casa (en tránsito)')
            ->assertDontSee('id="retentionToggle"', false)
            ->assertDontSee(route('found-dogs.create'), false)
            ->assertDontSee(route('found-cats.create'), false);
    }

    public function test_create_asks_for_city_and_province(): void
    {
        $response = $this->get(route('quick-sighting.create'));

        $response->assertOk();
        $response->assertSee('id="localityNudge"', false);
        $response->assertSee('ciudad o localidad y la provincia', false);
    }

    public function test_store_rejects_a_single_photo(): void
    {
        Queue::fake();

        $payload = $this->validPayload([
            'photos' => [UploadedFile::fake()->image('photo1.jpg', 800, 600)],
        ]);

        $response = $this->postJson(route('quick-sighting.store'), $payload);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['photos' => 'Se requieren al menos 2 fotos.']);
        $this->assertDatabaseMissing('form_submissions', ['event_id' => $payload['event_id']]);
    }

    public function test_store_creates_quick_sightseeing_record(): void
    {
        Queue::fake();
        $payload = $this->validPayload();

        $response = $this->postJson(route('quick-sighting.store'), $payload);

        $response->assertOk();
        $response->assertJson(['status' => 'OK']);

        $this->assertDatabaseHas('quick_sightseeings', [
            'description' => $payload['description'],
            'species' => 'DOG',
            'gender' => 'M',
            'visibility' => SightseeingVisibility::Auth->value,
        ]);

        Queue::assertNotPushed(ProcessQuickSightseeingJob::class);
    }

    public function test_store_keeps_the_urgency_toggles(): void
    {
        Queue::fake();
        $payload = $this->validPayload([
            'pet_injured' => '1',
            'can_hold_soon' => '1',
            'holder_name' => 'Lucía',
            'holder_phone' => '11 5555 1234',
        ]);

        $this->postJson(route('quick-sighting.store'), $payload)->assertOk();

        $this->assertDatabaseHas('quick_sightseeings', [
            'description' => $payload['description'],
            'is_injured' => true,
            'can_hold_soon' => true,
            'holder_name' => 'Lucía',
            'holder_phone' => '11 5555 1234',
        ]);
    }

    public function test_offering_to_hold_it_needs_a_name_and_phone(): void
    {
        Queue::fake();

        $this->postJson(route('quick-sighting.store'), $this->validPayload(['can_hold_soon' => '1']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['holder_name', 'holder_phone']);

        $this->postJson(route('quick-sighting.store'), $this->validPayload([
            'can_hold_soon' => '1',
            'holder_name' => 'Lucía',
            'holder_phone' => 'llamame',
        ]))->assertJsonValidationErrors(['holder_phone']);
    }

    public function test_a_signed_in_sighter_without_a_phone_keeps_the_one_they_left(): void
    {
        Queue::fake();
        $user = User::factory()->create(['phone' => null]);

        $this->actingAs($user)->postJson(route('quick-sighting.store'), $this->validPayload([
            'can_hold_soon' => '1',
            'holder_name' => 'Lucía',
            'holder_phone' => '11 5555 1234',
        ]))->assertOk();

        $this->assertSame('11 5555 1234', $user->fresh()->phone);
    }

    public function test_the_name_and_phone_are_ignored_without_the_toggle(): void
    {
        Queue::fake();
        $payload = $this->validPayload(['holder_name' => 'Lucía', 'holder_phone' => '11 5555 1234']);

        $this->postJson(route('quick-sighting.store'), $payload)->assertOk();

        $this->assertDatabaseHas('quick_sightseeings', [
            'description' => $payload['description'],
            'holder_name' => null,
            'holder_phone' => null,
        ]);
    }

    public function test_store_leaves_the_urgency_toggles_off_by_default(): void
    {
        Queue::fake();
        $payload = $this->validPayload();

        $this->postJson(route('quick-sighting.store'), $payload)->assertOk();

        $this->assertDatabaseHas('quick_sightseeings', [
            'description' => $payload['description'],
            'is_injured' => false,
            'can_hold_soon' => false,
        ]);
    }

    public function test_create_offers_the_urgency_toggles(): void
    {
        $this->get(route('quick-sighting.create'))
            ->assertOk()
            ->assertSee('La mascota está herida')
            ->assertSee('Puedo retenerla en los próximos 10 minutos si aparece su familia')
            ->assertSee('name="pet_injured"', false)
            ->assertSee('name="can_hold_soon"', false)
            ->assertSee('name="holder_name"', false)
            ->assertSee('name="holder_phone"', false);
    }

    public function test_create_registers_the_service_worker_without_the_http_cache(): void
    {
        $this->get(route('quick-sighting.create'))
            ->assertOk()
            ->assertSee("register('/avistaje-sw.js', { scope: '/avistaje', updateViaCache: 'none' })", false);
    }

    public function test_the_service_worker_never_serves_a_stale_form_while_online(): void
    {
        $worker = file_get_contents(public_path('avistaje-sw.js'));

        $this->assertStringNotContainsString('addAll', $worker, 'A precache that fails blocks every new worker from installing.');
        $this->assertStringContainsString("request.mode !== 'navigate'", $worker);
        $this->assertStringContainsString('await fetch(request)', $worker);
        $this->assertStringContainsString('self.skipWaiting()', $worker);
        $this->assertStringContainsString('self.clients.claim()', $worker);
    }

    public function test_the_site_wide_worker_has_no_fetch_handler_so_navigations_never_wait_on_it(): void
    {
        $worker = (string) file_get_contents(public_path('sw.js'));

        $this->assertStringNotContainsString("addEventListener('fetch'", $worker);
        $this->assertStringContainsString("addEventListener('push'", $worker);
        $this->assertStringContainsString("addEventListener('notificationclick'", $worker);
    }

    public function test_store_creates_quick_sightseeing_for_authenticated_user(): void
    {
        Queue::fake();
        /** @var User $user */
        $user = User::factory()->create();
        $payload = $this->validPayload();

        $response = $this->actingAs($user)->postJson(route('quick-sighting.store'), $payload);

        $response->assertOk();

        $this->assertDatabaseHas('quick_sightseeings', [
            'user_id' => $user->id,
            'description' => $payload['description'],
            'visibility' => SightseeingVisibility::Auth->value,
        ]);

        Queue::assertPushed(ProcessQuickSightseeingJob::class);
    }

    public function test_store_creates_quick_sightseeing_with_manual_location(): void
    {
        $payload = $this->validPayload([
            'gps_latitude' => null,
            'gps_longitude' => null,
            'gps_accuracy' => null,
            'manual_location' => 'Av. Corrientes y Florida, CABA, Buenos Aires',
        ]);

        $response = $this->postJson(route('quick-sighting.store'), $payload);

        $response->assertOk();

        $this->assertDatabaseHas('quick_sightseeings', [
            'manual_location' => 'Av. Corrientes y Florida, CABA, Buenos Aires',
        ]);
    }

    public function test_store_is_idempotent_with_same_event_id(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);
        $payload = $this->validPayload(['event_id' => $eventId]);

        $this->postJson(route('quick-sighting.store'), $payload);
        $this->postJson(route('quick-sighting.store'), $payload);

        $this->assertCount(1, QuickSightseeing::all());
    }

    public function test_store_throttles_guest_users(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $response = $this->postJson(route('quick-sighting.store'), $this->validPayload());
            $response->assertOk();
        }

        $response = $this->postJson(route('quick-sighting.store'), $this->validPayload());
        $response->assertStatus(429);
    }

    public function test_store_does_not_throttle_authenticated_users(): void
    {
        Queue::fake();
        /** @var User $user */
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $response = $this->actingAs($user)->postJson(route('quick-sighting.store'), $this->validPayload());
            $response->assertOk();
        }
    }
}
