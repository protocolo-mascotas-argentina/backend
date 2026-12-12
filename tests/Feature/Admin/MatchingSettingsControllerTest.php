<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\MatchingSettingsController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\User;
use App\Settings\MatchingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(MatchingSettingsController::class)]
class MatchingSettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'system']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.matching.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_system_permission_is_forbidden(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.matching.index'))
            ->assertForbidden();
    }

    public function test_user_with_system_permission_sees_the_form(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $this->actingAs($user)
            ->get(route('admin.matching.index'))
            ->assertOk()
            ->assertSee('Umbrales de comparación');
    }

    public function test_the_form_shows_where_existing_comparisons_sit_around_the_threshold(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $settings = app(MatchingSettings::class);
        $settings->comparisonThreshold = 100;
        $settings->matchThreshold = 80;
        $settings->save();

        $comparison = new PetComparison;
        $comparison->lost_pet_id = LostPet::factory()->create()->id;
        $comparison->found_pet_id = FoundPet::factory()->create()->id;
        $comparison->version = 1;
        $comparison->score = 110;
        $comparison->match = 85;
        $comparison->save();

        $response = $this->actingAs($user)->get(route('admin.matching.index'));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('scoreDistribution')['near_above']);
        $this->assertSame(1, $response->viewData('matchDistribution')['near_above']);
        $response->assertSee('justo encima');
        $response->assertSee('muy por debajo');
    }

    public function test_user_with_system_permission_can_update_thresholds(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $this->actingAs($user)
            ->put(route('admin.matching.update'), [
                'comparison_threshold' => 720,
                'match_threshold' => 85,
                'urgent_sighting_hours' => 48,
                'photo_escalation_score' => 0.85,
                'sighting_photo_daily_cap' => 120,
                'comparison_photo_daily_cap' => 40,
                'rescue_species_score' => 0.9,
                'rescue_strict_score' => 0.72,
                'case_review_for_owners' => '1',
            ])
            ->assertRedirect(route('admin.matching.index'))
            ->assertSessionHas('success');

        app()->forgetInstance(MatchingSettings::class);
        $settings = app(MatchingSettings::class);

        $this->assertSame(720, $settings->comparisonThreshold);
        $this->assertSame(85, $settings->matchThreshold);
        $this->assertSame(48, $settings->urgentSightingHours);
        $this->assertSame(0.85, $settings->photoEscalationScore);
        $this->assertSame(120, $settings->sightingPhotoDailyCap);
        $this->assertSame(40, $settings->comparisonPhotoDailyCap);
        $this->assertSame(0.9, $settings->rescueSpeciesScore);
        $this->assertSame(0.72, $settings->rescueStrictScore);
        $this->assertTrue($settings->caseReviewForOwners);
    }

    public function test_photo_escalation_score_must_stay_between_half_and_one(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $this->actingAs($user)
            ->put(route('admin.matching.update'), [
                'comparison_threshold' => 600,
                'match_threshold' => 80,
                'urgent_sighting_hours' => 72,
                'photo_escalation_score' => 1.5,
                'sighting_photo_daily_cap' => 100,
                'comparison_photo_daily_cap' => 50,
                'rescue_species_score' => 0.4,
                'rescue_strict_score' => 0.75,
                'case_review_for_owners' => '0',
            ])
            ->assertSessionHasErrors(['photo_escalation_score', 'rescue_species_score']);
    }

    public function test_saved_match_threshold_drives_comparison_compatibility(): void
    {
        $comparison = new PetComparison;
        $comparison->match = 82;

        MatchingSettings::fake(['matchThreshold' => 90]);
        $this->assertFalse($comparison->is_compatible);

        MatchingSettings::fake(['matchThreshold' => 80]);
        $this->assertTrue($comparison->is_compatible);
    }

    public function test_match_threshold_cannot_exceed_100(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $this->actingAs($user)
            ->put(route('admin.matching.update'), [
                'comparison_threshold' => 600,
                'match_threshold' => 150,
            ])
            ->assertSessionHasErrors('match_threshold');
    }
}
