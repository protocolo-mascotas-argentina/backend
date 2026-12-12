<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class ViewExpiredPetProfilePermissionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $regularUser;

    protected User $adminUser;

    protected User $moderatorUser;

    protected Contact $contact;

    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test contact and location
        $this->contact = Contact::factory()->create();
        $this->location = Location::factory()->create();

        // Create the permission
        $viewExpiredPetsPermission = Permission::firstOrCreate(['name' => 'view expired pets']);

        // Create regular user without special permissions
        $this->regularUser = User::factory()->create();

        // Create admin user with admin role
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $adminRole->givePermissionTo($viewExpiredPetsPermission);
        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole($adminRole);

        // Create moderator user with moderator role
        $moderatorRole = Role::firstOrCreate(['name' => 'moderator']);
        $moderatorRole->givePermissionTo($viewExpiredPetsPermission);
        $this->moderatorUser = User::factory()->create();
        $this->moderatorUser->assignRole($moderatorRole);
    }

    public function test_guest_sees_expired_view_for_post_expired_over_90_days(): void
    {
        $lostPet = $this->createExpiredLostPet(95);

        $response = $this->get(route('pet.profile', $lostPet->petable->id));

        $response->assertStatus(200);
        $response->assertViewIs('pets.expired');
        $response->assertSee('PUBLICACIÓN VENCIDA');
    }

    public function test_regular_user_sees_expired_view_for_post_expired_over_90_days(): void
    {
        $lostPet = $this->createExpiredLostPet(100);

        $response = $this->actingAs($this->regularUser)->get(route('pet.profile', $lostPet->petable->id));

        $response->assertStatus(200);
        $response->assertViewIs('pets.expired');
        $response->assertSee('PUBLICACIÓN VENCIDA');
    }

    public function test_admin_can_view_full_profile_for_post_expired_over_90_days(): void
    {
        $lostPet = $this->createExpiredLostPet(100);

        $response = $this->actingAs($this->adminUser)->get(route('pet.profile', $lostPet->petable->id));

        $response->assertStatus(200);
        $response->assertViewIs('pets.v2.show');
        $response->assertDontSee('PUBLICACIÓN VENCIDA');
    }

    public function test_moderator_can_view_full_profile_for_post_expired_over_90_days(): void
    {
        $lostPet = $this->createExpiredLostPet(120);

        $response = $this->actingAs($this->moderatorUser)->get(route('pet.profile', $lostPet->petable->id));

        $response->assertStatus(200);
        $response->assertViewIs('pets.v2.show');
        $response->assertDontSee('PUBLICACIÓN VENCIDA');
    }

    public function test_user_with_view_expired_pets_permission_can_view_full_profile(): void
    {
        // Create a custom user with the specific permission
        $permission = Permission::firstOrCreate(['name' => 'view expired pets']);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);

        $lostPet = $this->createExpiredLostPet(150);

        $response = $this->actingAs($user)->get(route('pet.profile', $lostPet->petable->id));

        $response->assertStatus(200);
        $response->assertViewIs('pets.v2.show');
        $response->assertDontSee('PUBLICACIÓN VENCIDA');
    }

    public function test_all_users_can_view_posts_expired_less_than_90_days(): void
    {
        $lostPet = $this->createExpiredLostPet(30);

        // Test as guest
        $guestResponse = $this->get(route('pet.profile', $lostPet->petable->id));
        $guestResponse->assertStatus(200);
        $guestResponse->assertViewIs('pets.v2.show');

        // Test as regular user
        $userResponse = $this->actingAs($this->regularUser)->get(route('pet.profile', $lostPet->petable->id));
        $userResponse->assertStatus(200);
        $userResponse->assertViewIs('pets.v2.show');
    }

    public function test_all_users_can_view_active_non_expired_posts(): void
    {
        $lostPet = $this->createActiveLostPet();

        // Test as guest
        $guestResponse = $this->get(route('pet.profile', $lostPet->petable->id));
        $guestResponse->assertStatus(200);
        $guestResponse->assertViewIs('pets.v2.show');

        // Test as regular user
        $userResponse = $this->actingAs($this->regularUser)->get(route('pet.profile', $lostPet->petable->id));
        $userResponse->assertStatus(200);
        $userResponse->assertViewIs('pets.v2.show');
    }

    public function test_permission_threshold_at_90_days(): void
    {
        // At 89 days, should still show the profile (not > 90)
        $lostPet89 = $this->createExpiredLostPet(89);
        $response89 = $this->actingAs($this->regularUser)->get(route('pet.profile', $lostPet89->petable->id));
        $response89->assertStatus(200);
        $response89->assertViewIs('pets.v2.show');

        // At 90+ days, shows expired view (floating point makes 90 days > 90)
        $lostPet90 = $this->createExpiredLostPet(90);
        $response90 = $this->actingAs($this->regularUser)->get(route('pet.profile', $lostPet90->petable->id));
        $response90->assertStatus(200);
        $response90->assertViewIs('pets.expired');

        // Admin can still view at 90+ days
        $adminResponse = $this->actingAs($this->adminUser)->get(route('pet.profile', $lostPet90->petable->id));
        $adminResponse->assertStatus(200);
        $adminResponse->assertViewIs('pets.v2.show');
    }

    public function test_admin_and_moderator_roles_have_permission_by_default(): void
    {
        // Verify admin has the permission
        $this->assertTrue($this->adminUser->hasPermissionTo('view expired pets'));

        // Verify moderator has the permission
        $this->assertTrue($this->moderatorUser->hasPermissionTo('view expired pets'));

        // Verify regular user does NOT have the permission
        $this->assertFalse($this->regularUser->hasPermissionTo('view expired pets'));
    }

    public function test_permission_applies_to_found_pets_as_well(): void
    {
        $foundPet = $this->createExpiredFoundPet(100);

        // Regular user sees expired view
        $regularResponse = $this->actingAs($this->regularUser)->get(route('pet.profile', $foundPet->petable->id));
        $regularResponse->assertStatus(200);
        $regularResponse->assertViewIs('pets.expired');

        // Admin sees full profile
        $adminResponse = $this->actingAs($this->adminUser)->get(route('pet.profile', $foundPet->petable->id));
        $adminResponse->assertStatus(200);
        $adminResponse->assertViewIs('pets.v2.show');
    }

    public function test_orphan_pet_without_post_model_returns_404(): void
    {
        $pet = Pet::factory()->create();

        $response = $this->get(route('pet.profile', $pet->id));

        $response->assertStatus(404);
    }

    protected function createExpiredLostPet(int $daysAgo): LostPet
    {
        $pet = Pet::factory()->create();

        return LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => User::factory()->create()->id,
            'contact_id' => $this->contact->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays($daysAgo),
            'token' => Str::random(32),
            // Ensure not pending payment
            // Free plan to avoid pending payment check
        ]);
    }

    protected function createExpiredFoundPet(int $daysAgo): FoundPet
    {
        $pet = Pet::factory()->create();

        return FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => User::factory()->create()->id,
            'contact_id' => $this->contact->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays($daysAgo),
            'token' => Str::random(32),
        ]);
    }

    protected function createActiveLostPet(): LostPet
    {
        $pet = Pet::factory()->create();

        return LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => User::factory()->create()->id,
            'contact_id' => $this->contact->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
            'token' => Str::random(32),
            // Ensure not pending payment
            // Free plan
        ]);
    }
}
