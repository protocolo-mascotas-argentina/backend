<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\QuickSightingsController;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\QuickSightseeing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(QuickSightingsController::class)]
class QuickSightingsControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('view form submissions');
    }

    public function test_the_index_is_forbidden_without_the_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.quick-sightings.index'))
            ->assertForbidden();
    }

    public function test_the_index_lists_quick_sightings_with_their_counters(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        $sighting = $this->makeSighting($user, ['pet_species' => 'DOG']);

        $response = $this->actingAs($user)->get(route('admin.quick-sightings.index'));

        $response->assertOk();
        $response->assertViewIs('admin.quick-sightings.index');
        $response->assertSee(substr($sighting->event_id, -8));
        $this->assertGreaterThanOrEqual(1, $response->viewData('stats')['total']);
    }

    public function test_the_index_filters_by_species(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        $dog = $this->makeSighting($user, ['pet_species' => 'DOG']);
        $cat = $this->makeSighting($user, ['pet_species' => 'CAT']);

        $ids = $this->actingAs($user)
            ->get(route('admin.quick-sightings.index', ['species' => 'CAT']))
            ->assertOk()
            ->viewData('quickSightings')
            ->pluck('id')
            ->all();

        $this->assertContains($cat->id, $ids);
        $this->assertNotContains($dog->id, $ids);
    }

    public function test_the_index_filters_the_ones_without_a_generated_record(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        $pending = $this->makeSighting($user, ['pet_species' => 'DOG']);
        $generated = $this->makeSighting($user, ['pet_species' => 'DOG']);
        QuickSightseeing::factory()->create(['form_submission_id' => $generated->id]);

        $ids = $this->actingAs($user)
            ->get(route('admin.quick-sightings.index', ['status' => 'sin-registro']))
            ->assertOk()
            ->viewData('quickSightings')
            ->pluck('id')
            ->all();

        $this->assertContains($pending->id, $ids);
        $this->assertNotContains($generated->id, $ids);
    }

    public function test_the_index_falls_back_to_safe_sorting_and_paging(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        $response = $this->actingAs($user)->get(route('admin.quick-sightings.index', [
            'sort' => 'payload',
            'dir' => 'sideways',
            'per_page' => 7,
        ]));

        $response->assertOk();
        $this->assertSame('fecha', $response->viewData('sort'));
        $this->assertSame('desc', $response->viewData('direction'));
        $this->assertSame(20, $response->viewData('perPage'));
    }

    public function test_the_index_describes_each_row_without_touching_the_payload_in_the_view(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        $sighting = $this->makeSighting($user, [
            'pet_species' => 'CAT',
            'gps_latitude' => -34.6,
            'gps_longitude' => -58.4,
            'form_completion_time' => 42,
            'contact_info' => '11-5555-5555',
        ]);

        $rows = collect($this->actingAs($user)
            ->get(route('admin.quick-sightings.index'))
            ->assertOk()
            ->viewData('rows'));

        $row = $rows->firstWhere(fn (array $row): bool => $row['sighting']->id === $sighting->id);

        $this->assertSame('🐈 Gato', $row['species']);
        $this->assertSame('📍 GPS', $row['location']['label']);
        $this->assertSame('42s', $row['completion']['formatted']);
        $this->assertTrue($row['hasContact']);
    }

    public function test_the_detail_resolves_the_payload_labels_for_the_view(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        $sighting = $this->makeSighting($user, [
            'pet_species' => 'CAT',
            'pet_gender' => 'F',
            'description' => 'Gata blanca con collar rojo',
            'form_completion_time' => 30,
        ]);

        $response = $this->actingAs($user)->get(route('admin.quick-sightings.show', $sighting));

        $response->assertOk();
        $this->assertSame('🐈 Gato', $response->viewData('pet')['species']);
        $this->assertSame('Hembra', $response->viewData('pet')['gender']);
        $this->assertSame('30 segundos', $response->viewData('completionTimeData')['human']);
        $this->assertStringContainsString('Gata blanca con collar rojo', $response->viewData('payloadJson'));
        $this->assertNull($response->viewData('linked'));
    }

    public function test_the_detail_describes_the_post_the_sighting_was_linked_to(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        $sighting = $this->makeSighting($user, ['pet_species' => 'DOG']);
        $lostPet = LostPet::factory()->create(['pet_name' => 'Rocco', 'species' => 'DOG']);

        QuickSightseeing::factory()->create([
            'form_submission_id' => $sighting->id,
            'linked_post_id' => $lostPet->id,
            'linked_post_type' => LostPet::class,
            'linked_at' => now(),
            'linked_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('admin.quick-sightings.show', $sighting));

        $response->assertOk();
        $linked = $response->viewData('linked');

        $this->assertSame('Mascota perdida', $linked['kind']);
        $this->assertSame('Rocco', $linked['name']);
        $this->assertSame('Perdido el', $linked['dateLabel']);
        $this->assertSame($user->name, $linked['linkedBy']);
        $response->assertSee('Rocco');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function makeSighting(User $user, array $payload): FormSubmission
    {
        return FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $user->id,
            'payload' => json_encode($payload + ['seen_at' => '2025-12-09T18:00:00.000Z']),
        ]);
    }

    public function test_it_displays_seen_at_timestamp_in_local_timezone()
    {
        // Arrange - Create an authenticated user
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        // Create a UTC timestamp (2025-12-09 18:00:00 UTC)
        $utcTimestamp = '2025-12-09T18:00:00.000Z';

        // Calculate expected local time (Argentina is UTC-3)
        // 18:00 UTC = 15:00 ART
        $expectedLocalTime = Carbon::parse($utcTimestamp, 'UTC')
            ->timezone('America/Argentina/Buenos_Aires');

        // Create a quick sighting with a UTC timestamp in payload
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $user->id,
            'payload' => json_encode([
                'seen_at' => $utcTimestamp,
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Test sighting',
                'gps_latitude' => -34.6037,
                'gps_longitude' => -58.3816,
            ]),
        ]);

        // Act - Visit the show page
        $response = $this->actingAs($user)->get(
            route('admin.quick-sightings.show', $formSubmission)
        );

        // Assert - Check that the local time is displayed (not UTC)
        $response->assertOk();

        // The view should show the time in local timezone (15:00 instead of 18:00)
        $response->assertSee($expectedLocalTime->format('d/m/Y H:i'));

        // Should display timezone abbreviation (-03)
        $response->assertSee('-03');
    }

    public function test_whatsapp_message_uses_local_timezone()
    {
        // Arrange - Create an authenticated user
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        // Create a UTC timestamp (2025-12-09 18:00:00 UTC)
        $utcTimestamp = '2025-12-09T18:00:00.000Z';

        // Calculate expected local time (Argentina is UTC-3)
        // 18:00 UTC = 15:00 ART
        $expectedLocalTime = Carbon::parse($utcTimestamp, 'UTC')
            ->timezone('America/Argentina/Buenos_Aires');

        // Create a quick sighting
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $user->id,
            'payload' => json_encode([
                'seen_at' => $utcTimestamp,
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Test sighting',
                'gps_latitude' => -34.6037,
                'gps_longitude' => -58.3816,
            ]),
        ]);

        // Act - Visit the show page which generates the WhatsApp message
        $response = $this->actingAs($user)->get(
            route('admin.quick-sightings.show', $formSubmission)
        );

        // Assert - The WhatsApp message should contain the local time
        $response->assertOk();

        // Format: dd/mm/yy HH:mm (09/12/25 15:00)
        $expectedFormat = $expectedLocalTime->format('d/m/y H:i');
        $response->assertSee($expectedFormat);
    }

    public function test_it_requires_authentication_to_view_quick_sightings()
    {
        // Arrange
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $user->id,
            'payload' => json_encode([
                'seen_at' => '2025-12-09T18:00:00.000Z',
                'pet_species' => 'DOG',
            ]),
        ]);

        // Act - Try to visit without authentication
        $response = $this->get(route('admin.quick-sightings.show', $formSubmission));

        // Assert - Should redirect to login
        $response->assertRedirect(route('login'));
    }

    public function test_whatsapp_message_includes_zone_near_beginning()
    {
        // Arrange - Create an authenticated user
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        // Create a quick sighting with manual_location (from reverse geocoding)
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251216-QS-'.Str::random(20),
            'user_id' => $user->id,
            'payload' => json_encode([
                'seen_at' => '2025-12-16T18:00:00.000Z',
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Perro marrón grande, sin collar',
                'gps_latitude' => -34.6037,
                'gps_longitude' => -58.3816,
                'manual_location' => 'Av. de Mayo 1370, C1085 CABA, Argentina',
            ]),
        ]);

        // Act - Visit the show page which generates the WhatsApp message
        $response = $this->actingAs($user)->get(
            route('admin.quick-sightings.show', $formSubmission)
        );

        // Assert - The WhatsApp message should contain the zone near the beginning
        $response->assertOk();

        // Check that zone appears with the proper format
        $response->assertSee('📍 Zona: Av. de Mayo 1370, C1085 CABA, Argentina', false);

        // Verify message structure: timestamp, then zone, then pet info
        $shareMessage = $response->viewData('shareMessage');

        // Zone should appear before pet species
        $zonePos = strpos($shareMessage, '📍 Zona:');
        $dogPos = strpos($shareMessage, '🐕 Perro');

        $this->assertNotFalse($zonePos, 'Zone should be present in message');
        $this->assertNotFalse($dogPos, 'Dog species should be present in message');
        $this->assertLessThan($dogPos, $zonePos, 'Zone should appear before pet species');

        // Zone should appear after timestamp header (Avistamiento de)
        $headerPos = strpos($shareMessage, 'Avistamiento de');
        $this->assertLessThan($zonePos, $headerPos, 'Zone should appear after header');
    }

    public function test_whatsapp_message_shows_gps_indicator_when_no_manual_location()
    {
        // Arrange - Create an authenticated user
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        // Create a quick sighting with GPS but no manual_location
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251216-QS-'.Str::random(20),
            'user_id' => $user->id,
            'payload' => json_encode([
                'seen_at' => '2025-12-16T18:00:00.000Z',
                'pet_species' => 'CAT',
                'pet_gender' => 'F',
                'description' => 'Gata blanca y negra',
                'gps_latitude' => -34.6037,
                'gps_longitude' => -58.3816,
            ]),
        ]);

        // Act
        $response = $this->actingAs($user)->get(
            route('admin.quick-sightings.show', $formSubmission)
        );

        // Assert
        $response->assertOk();
        $response->assertSee('📍 Ver ubicación en el mapa', false);

        $shareMessage = $response->viewData('shareMessage');

        // Should still include the Google Maps link
        $this->assertStringContainsString('https://www.google.com/maps?q=', $shareMessage);
    }

    public function test_huellar_section_is_shown_when_quick_sightseeing_exists(): void
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system', 'view form submissions');

        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'seen_at' => '2025-12-09T18:00:00.000Z',
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Test sighting',
                'gps_latitude' => -34.6037,
                'gps_longitude' => -58.3816,
            ]),
        ]);

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
        ]);

        $response = $this->actingAs($admin)->get(
            route('admin.quick-sightings.show', $formSubmission)
        );

        $response->assertOk();
        $response->assertSee('Huellar');
    }

    public function test_huellar_section_is_hidden_when_quick_sightseeing_is_null(): void
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system', 'view form submissions');

        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'seen_at' => '2025-12-09T18:00:00.000Z',
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Test sighting',
                'gps_latitude' => -34.6037,
                'gps_longitude' => -58.3816,
            ]),
        ]);

        // No QuickSightseeing record created

        $response = $this->actingAs($admin)->get(
            route('admin.quick-sightings.show', $formSubmission)
        );

        $response->assertOk();
        $response->assertDontSee('Consultar Huellar');
    }

    public function test_generate_quick_sightseeing_creates_record_when_missing(): void
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system', 'view form submissions');

        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'seen_at' => '2025-12-09T18:00:00.000Z',
                'pet_species' => 'CAT',
                'pet_gender' => 'F',
                'description' => 'Gata blanca vista en plaza',
                'gps_latitude' => -34.6037,
                'gps_longitude' => -58.3816,
                'gps_accuracy' => 15.5,
                'manual_location' => 'Plaza de Mayo, CABA',
            ]),
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.quick-sightings.generate', $formSubmission)
        );

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Registro de QuickSightseeing generado exitosamente.');

        $this->assertDatabaseHas('quick_sightseeings', [
            'form_submission_id' => $formSubmission->id,
            'user_id' => $admin->id,
            'description' => 'Gata blanca vista en plaza',
            'species' => 'CAT',
            'gender' => 'F',
            'gps_latitude' => -34.6037,
            'gps_longitude' => -58.3816,
            'manual_location' => 'Plaza de Mayo, CABA',
        ]);
    }

    public function test_generate_quick_sightseeing_fails_when_record_already_exists(): void
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system', 'view form submissions');

        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'seen_at' => '2025-12-09T18:00:00.000Z',
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Test sighting',
            ]),
        ]);

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.quick-sightings.generate', $formSubmission)
        );

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Este formulario ya tiene un registro de QuickSightseeing asociado.');

        $this->assertDatabaseCount('quick_sightseeings', 1);
    }

    public function test_generate_quick_sightseeing_button_shown_when_record_missing(): void
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system', 'view form submissions');

        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'seen_at' => '2025-12-09T18:00:00.000Z',
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Test sighting',
            ]),
        ]);

        $response = $this->actingAs($admin)->get(
            route('admin.quick-sightings.show', $formSubmission)
        );

        $response->assertOk();
        $response->assertSee('Generar QuickSightseeing');
    }

    public function test_generate_quick_sightseeing_button_hidden_when_record_exists(): void
    {
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system', 'view form submissions');

        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20251209-QS-'.Str::random(20),
            'user_id' => $admin->id,
            'payload' => json_encode([
                'seen_at' => '2025-12-09T18:00:00.000Z',
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Test sighting',
            ]),
        ]);

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
        ]);

        $response = $this->actingAs($admin)->get(
            route('admin.quick-sightings.show', $formSubmission)
        );

        $response->assertOk();
        $response->assertDontSee('Generar QuickSightseeing');
    }
}
