<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\QuickSightseeingLocationController;
use App\Http\Requests\Admin\UpdateQuickSightseeingLocationRequest;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(QuickSightseeingLocationController::class)]
#[CoversClass(UpdateQuickSightseeingLocationRequest::class)]
class QuickSightseeingLocationControllerTest extends TestCase
{
    use RefreshDatabase;

    private const OVERSIZED_LOCATION = 'Perra embra cachorra aproximadamente 3 meses encontrada en el kiosco de Avenida argentina y Mario Bravo Merlo centro';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesPermissionsSeeder::class);
    }

    private function createAdminUser(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');

        return $user;
    }

    /**
     * @return array{0: FormSubmission, 1: QuickSightseeing}
     */
    private function createQuickSightseeing(array $attributes = []): array
    {
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20260101-QS-'.Str::random(20),
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'F',
                'description' => 'Test sighting',
                'manual_location' => self::OVERSIZED_LOCATION,
            ]),
        ]);

        $quickSightseeing = QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'manual_location' => self::OVERSIZED_LOCATION,
            ...$attributes,
        ]);

        return [$formSubmission, $quickSightseeing];
    }

    public function test_admin_can_shorten_the_manual_location(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission, $quickSightseeing] = $this->createQuickSightseeing();

        $response = $this->actingAs($admin)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => '  Av. Argentina y Mario Bravo, Merlo  ']
        );

        $response->assertRedirect(route('admin.quick-sightings.show', $formSubmission));
        $response->assertSessionHas('status');

        $quickSightseeing->refresh();
        $this->assertSame('Av. Argentina y Mario Bravo, Merlo', $quickSightseeing->manual_location);
        $this->assertFalse($quickSightseeing->hasOversizedManualLocation());
    }

    public function test_original_form_payload_is_left_untouched(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission] = $this->createQuickSightseeing();
        $originalPayload = $formSubmission->payload;

        $this->actingAs($admin)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => 'Merlo centro']
        );

        $this->assertSame($originalPayload, $formSubmission->fresh()->payload);
    }

    public function test_location_longer_than_the_zone_column_is_rejected(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission, $quickSightseeing] = $this->createQuickSightseeing(['manual_location' => 'Merlo']);

        $response = $this->actingAs($admin)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => str_repeat('a', QuickSightseeing::MANUAL_LOCATION_MAX_LENGTH + 1)]
        );

        $response->assertSessionHasErrors('manual_location');
        $this->assertSame('Merlo', $quickSightseeing->fresh()->manual_location);
    }

    public function test_location_of_exactly_the_max_length_is_accepted(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission, $quickSightseeing] = $this->createQuickSightseeing();
        $location = str_repeat('ñ', QuickSightseeing::MANUAL_LOCATION_MAX_LENGTH);

        $this->actingAs($admin)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => $location]
        )->assertSessionHasNoErrors();

        $this->assertSame($location, $quickSightseeing->fresh()->manual_location);
    }

    public function test_blank_location_clears_it(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission, $quickSightseeing] = $this->createQuickSightseeing();

        $this->actingAs($admin)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => '   ']
        )->assertSessionHasNoErrors();

        $this->assertNull($quickSightseeing->fresh()->manual_location);
    }

    public function test_activity_log_records_old_and_new_location(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission, $quickSightseeing] = $this->createQuickSightseeing();

        $this->actingAs($admin)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => 'Merlo centro']
        );

        $activity = Activity::query()
            ->where('subject_type', QuickSightseeing::class)
            ->where('subject_id', $quickSightseeing->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($admin->id, $activity->causer_id);
        $this->assertSame(self::OVERSIZED_LOCATION, $activity->properties['old_manual_location']);
        $this->assertSame('Merlo centro', $activity->properties['new_manual_location']);
    }

    public function test_linked_quick_sightseeing_cannot_be_edited(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission, $quickSightseeing] = $this->createQuickSightseeing([
            'linked_post_id' => 1,
            'linked_post_type' => SeenPet::class,
        ]);

        $response = $this->actingAs($admin)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => 'Merlo centro']
        );

        $response->assertSessionHas('error');
        $this->assertSame(self::OVERSIZED_LOCATION, $quickSightseeing->fresh()->manual_location);
    }

    public function test_user_without_system_permission_gets_403(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        [$formSubmission, $quickSightseeing] = $this->createQuickSightseeing();

        $this->actingAs($user)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => 'Merlo centro']
        )->assertForbidden();

        $this->assertSame(self::OVERSIZED_LOCATION, $quickSightseeing->fresh()->manual_location);
    }

    public function test_returns_404_for_non_qs_form_submission(): void
    {
        $admin = $this->createAdminUser();
        $formSubmission = FormSubmission::create([
            'type' => 'LD',
            'form_id' => 'lost-dog-v1',
            'event_id' => '20260101-LD-'.Str::random(20),
            'payload' => json_encode(['description' => 'Test']),
        ]);

        $this->actingAs($admin)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => 'Merlo centro']
        )->assertNotFound();
    }

    public function test_returns_404_when_quick_sightseeing_was_not_generated(): void
    {
        $admin = $this->createAdminUser();
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20260101-QS-'.Str::random(20),
            'payload' => json_encode(['description' => 'Test']),
        ]);

        $this->actingAs($admin)->patch(
            route('admin.quick-sightings.location.update', $formSubmission),
            ['manual_location' => 'Merlo centro']
        )->assertNotFound();
    }

    public function test_show_page_offers_the_location_editor_and_warns_when_oversized(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission] = $this->createQuickSightseeing();

        $this->actingAs($admin)
            ->get(route('admin.quick-sightings.show', $formSubmission))
            ->assertOk()
            ->assertSee(route('admin.quick-sightings.location.update', $formSubmission), false)
            ->assertSee('el procesamiento va a fallar');
    }

    public function test_show_page_hides_the_location_editor_once_linked(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission] = $this->createQuickSightseeing([
            'linked_post_id' => 1,
            'linked_post_type' => SeenPet::class,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.quick-sightings.show', $formSubmission))
            ->assertOk()
            ->assertDontSee(route('admin.quick-sightings.location.update', $formSubmission), false);
    }
}
