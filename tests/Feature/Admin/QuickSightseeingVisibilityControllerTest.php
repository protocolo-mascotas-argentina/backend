<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\QuickSightseeingVisibilityController;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Utils\Enums\SightseeingVisibility;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(QuickSightseeingVisibilityController::class)]
class QuickSightseeingVisibilityControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesPermissionsSeeder::class);
    }

    private function createAdminUser(): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user->assignRole('admin');

        return $user;
    }

    private function createRegularUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    }

    private function createQuickSightseeing(SightseeingVisibility $visibility = SightseeingVisibility::Auth): array
    {
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20260101-QS-'.\Illuminate\Support\Str::random(20),
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Test sighting',
            ]),
        ]);

        $quickSightseeing = QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'visibility' => $visibility,
        ]);

        return [$formSubmission, $quickSightseeing];
    }

    public function test_admin_can_update_visibility(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission, $quickSightseeing] = $this->createQuickSightseeing(SightseeingVisibility::Auth);

        $response = $this->actingAs($admin)->patch(
            route('admin.quick-sightings.visibility.update', $formSubmission),
            ['visibility' => SightseeingVisibility::Public->value]
        );

        $response->assertRedirect(route('admin.quick-sightings.show', $formSubmission));
        $response->assertSessionHas('status', 'Visibilidad actualizada exitosamente.');

        $quickSightseeing->refresh();
        $this->assertEquals(SightseeingVisibility::Public, $quickSightseeing->visibility);
    }

    public function test_non_admin_gets_403(): void
    {
        $user = $this->createRegularUser();
        [$formSubmission] = $this->createQuickSightseeing();

        $response = $this->actingAs($user)->patch(
            route('admin.quick-sightings.visibility.update', $formSubmission),
            ['visibility' => SightseeingVisibility::Public->value]
        );

        $response->assertForbidden();
    }

    public function test_invalid_enum_value_rejected(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission] = $this->createQuickSightseeing();

        $response = $this->actingAs($admin)->patch(
            route('admin.quick-sightings.visibility.update', $formSubmission),
            ['visibility' => 'Z']
        );

        $response->assertSessionHasErrors('visibility');
    }

    public function test_activity_log_created_on_update(): void
    {
        $admin = $this->createAdminUser();
        [$formSubmission] = $this->createQuickSightseeing(SightseeingVisibility::Auth);

        $this->actingAs($admin)->patch(
            route('admin.quick-sightings.visibility.update', $formSubmission),
            ['visibility' => SightseeingVisibility::Public->value]
        );

        $activity = Activity::query()
            ->where('subject_type', FormSubmission::class)
            ->where('subject_id', $formSubmission->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertStringContains('visibilidad', $activity->description);
        $this->assertEquals($admin->id, $activity->causer_id);
        $this->assertEquals('A', $activity->properties['old_visibility']);
        $this->assertEquals('P', $activity->properties['new_visibility']);
    }

    public function test_returns_404_for_non_qs_form_submission(): void
    {
        $admin = $this->createAdminUser();

        $formSubmission = FormSubmission::create([
            'type' => 'LD',
            'form_id' => 'lost-dog-v1',
            'event_id' => '20260101-LD-'.\Illuminate\Support\Str::random(20),
            'payload' => json_encode(['description' => 'Test']),
        ]);

        $response = $this->actingAs($admin)->patch(
            route('admin.quick-sightings.visibility.update', $formSubmission),
            ['visibility' => SightseeingVisibility::Public->value]
        );

        $response->assertNotFound();
    }

    /**
     * Custom assertion for string contains check.
     */
    private function assertStringContains(string $needle, string $haystack): void
    {
        $this->assertTrue(
            str_contains($haystack, $needle),
            "Failed asserting that '{$haystack}' contains '{$needle}'."
        );
    }
}
