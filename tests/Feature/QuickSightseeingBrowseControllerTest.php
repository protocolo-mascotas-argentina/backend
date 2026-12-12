<?php

namespace Tests\Feature;

use App\Http\Controllers\QuickSightseeingBrowseController;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Utils\Enums\SightseeingVisibility;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(QuickSightseeingBrowseController::class)]
class QuickSightseeingBrowseControllerTest extends TestCase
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

    private function createSightseeing(SightseeingVisibility $visibility, ?string $description = null, ?\Carbon\Carbon $seenAt = null): QuickSightseeing
    {
        $formSubmission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20260101-QS-'.\Illuminate\Support\Str::random(20),
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => $description ?? 'Test sighting',
            ]),
        ]);

        return QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'visibility' => $visibility,
            'description' => $description ?? 'Test sighting',
            'seen_at' => $seenAt ?? now(),
        ]);
    }

    public function test_guest_sees_only_public_sightseeings_on_index(): void
    {
        $public = $this->createSightseeing(SightseeingVisibility::Public, 'Public sighting');
        $auth = $this->createSightseeing(SightseeingVisibility::Auth, 'Auth sighting');
        $admin = $this->createSightseeing(SightseeingVisibility::Admin, 'Admin sighting');

        $response = $this->get(route('quick-sightseeings.index'));

        $response->assertOk();
        $response->assertSee('Public sighting');
        $response->assertDontSee('Auth sighting');
        $response->assertDontSee('Admin sighting');
    }

    public function test_auth_user_sees_public_and_auth_sightseeings_on_index(): void
    {
        $public = $this->createSightseeing(SightseeingVisibility::Public, 'Public sighting');
        $auth = $this->createSightseeing(SightseeingVisibility::Auth, 'Auth sighting');
        $admin = $this->createSightseeing(SightseeingVisibility::Admin, 'Admin sighting');

        $user = $this->createRegularUser();
        $response = $this->actingAs($user)->get(route('quick-sightseeings.index'));

        $response->assertOk();
        $response->assertSee('Public sighting');
        $response->assertSee('Auth sighting');
        $response->assertDontSee('Admin sighting');
    }

    public function test_admin_user_sees_all_sightseeings_on_index(): void
    {
        $public = $this->createSightseeing(SightseeingVisibility::Public, 'Public sighting');
        $auth = $this->createSightseeing(SightseeingVisibility::Auth, 'Auth sighting');
        $adminSighting = $this->createSightseeing(SightseeingVisibility::Admin, 'Admin sighting');

        $admin = $this->createAdminUser();
        $response = $this->actingAs($admin)->get(route('quick-sightseeings.index'));

        $response->assertOk();
        $response->assertSee('Public sighting');
        $response->assertSee('Auth sighting');
        $response->assertSee('Admin sighting');
    }

    public function test_show_returns_403_for_unauthorized_visibility(): void
    {
        $sightseeing = $this->createSightseeing(SightseeingVisibility::Auth);

        $response = $this->get(route('quick-sightseeings.show', $sightseeing));

        $response->assertForbidden();
    }

    public function test_show_works_for_authorized_visibility(): void
    {
        $sightseeing = $this->createSightseeing(SightseeingVisibility::Public, 'Visible sighting');

        $response = $this->get(route('quick-sightseeings.show', $sightseeing));

        $response->assertOk();
        $response->assertSee('Visible sighting');
    }

    public function test_auth_user_can_see_auth_visibility_sightseeing(): void
    {
        $sightseeing = $this->createSightseeing(SightseeingVisibility::Auth, 'Auth only sighting');

        $user = $this->createRegularUser();
        $response = $this->actingAs($user)->get(route('quick-sightseeings.show', $sightseeing));

        $response->assertOk();
        $response->assertSee('Auth only sighting');
    }

    public function test_seo_meta_tags_rendered_on_show_page(): void
    {
        $sightseeing = $this->createSightseeing(
            SightseeingVisibility::Public,
            'SEO test sighting description',
        );

        $response = $this->get(route('quick-sightseeings.show', $sightseeing));

        $response->assertOk();
        $response->assertSee('Avistaje de mascota', false);
    }

    public function test_results_ordered_by_seen_at_desc(): void
    {
        $older = $this->createSightseeing(
            SightseeingVisibility::Public,
            'Older sighting',
            now()->subDays(5),
        );
        $newer = $this->createSightseeing(
            SightseeingVisibility::Public,
            'Newer sighting',
            now()->subDay(),
        );

        $response = $this->get(route('quick-sightseeings.index'));

        $response->assertOk();
        $content = $response->getContent();
        $newerPos = strpos($content, 'Newer sighting');
        $olderPos = strpos($content, 'Older sighting');

        $this->assertLessThan($olderPos, $newerPos, 'Newer sighting should appear before older sighting');
    }

    public function test_guest_cannot_see_admin_only_sightseeing_on_show(): void
    {
        $sightseeing = $this->createSightseeing(SightseeingVisibility::Admin);

        $response = $this->get(route('quick-sightseeings.show', $sightseeing));

        $response->assertForbidden();
    }

    public function test_regular_user_cannot_see_admin_only_sightseeing_on_show(): void
    {
        $sightseeing = $this->createSightseeing(SightseeingVisibility::Admin);

        $user = $this->createRegularUser();
        $response = $this->actingAs($user)->get(route('quick-sightseeings.show', $sightseeing));

        $response->assertForbidden();
    }

    public function test_admin_can_see_admin_only_sightseeing_on_show(): void
    {
        $sightseeing = $this->createSightseeing(SightseeingVisibility::Admin, 'Admin only content');

        $admin = $this->createAdminUser();
        $response = $this->actingAs($admin)->get(route('quick-sightseeings.show', $sightseeing));

        $response->assertOk();
        $response->assertSee('Admin only content');
    }

    public function test_index_shows_empty_state_when_no_sightseeings(): void
    {
        $response = $this->get(route('quick-sightseeings.index'));

        $response->assertOk();
        $response->assertSee('No hay avistajes disponibles en este momento.');
    }
}
