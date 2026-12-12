<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SocialGroupCandidateController;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\SocialGroups\PetSearchScopeResolver;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetSearchScopeResolver::class)]
#[CoversClass(SocialGroupCandidateController::class)]
class SocialGroupCaseScopeTest extends TestCase
{
    use DatabaseTransactions;

    private function discoverer(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage social groups');
        Permission::findOrCreate('discover social groups');
        $user->givePermissionTo(['manage social groups', 'discover social groups']);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $locationOverrides
     */
    private function caseWithLocation(array $locationOverrides = [], Species $species = Species::CAT): Pet
    {
        $pet = Pet::factory()->create(['species' => $species->value]);

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => Location::factory()->create(array_merge([
                'state' => 'Santa Fe',
                'city' => 'Rosario',
                'zone' => 'Pichincha',
            ], $locationOverrides))->id,
        ]);

        return $pet->fresh();
    }

    public function test_it_returns_the_area_and_species_of_a_case(): void
    {
        $pet = $this->caseWithLocation();

        $this->actingAs($this->discoverer())
            ->getJson(route('admin.social-groups.candidates.case-scope', $pet))
            ->assertOk()
            ->assertJson([
                'mmn' => $pet->id,
                'state' => 'Santa Fe',
                'city' => 'Rosario',
                'neighborhood' => 'Pichincha',
                'species' => Species::CAT->value,
                'label' => 'Pichincha, Rosario, Santa Fe',
            ]);
    }

    public function test_a_province_written_differently_is_matched_to_the_official_name(): void
    {
        $pet = $this->caseWithLocation(['state' => 'santa fe']);

        $scope = app(PetSearchScopeResolver::class)->forPet($pet);

        $this->assertNotNull($scope);
        $this->assertSame('Santa Fe', $scope->state);
    }

    public function test_a_case_without_a_usable_location_is_reported(): void
    {
        $pet = $this->caseWithLocation(['state' => '', 'city' => '', 'zone' => '']);

        $this->actingAs($this->discoverer())
            ->getJson(route('admin.social-groups.candidates.case-scope', $pet))
            ->assertStatus(422);
    }

    public function test_a_case_without_posts_has_no_scope(): void
    {
        $pet = Pet::factory()->create();

        $this->assertNull(app(PetSearchScopeResolver::class)->forPet($pet));
    }

    public function test_the_endpoint_needs_the_discovery_permission(): void
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage social groups');
        $user->givePermissionTo('manage social groups');

        $this->actingAs($user)
            ->getJson(route('admin.social-groups.candidates.case-scope', $this->caseWithLocation()))
            ->assertForbidden();
    }
}
