<?php

namespace Tests\Feature;

use App\Http\Controllers\GatheringsController;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(GatheringsController::class)]
class GatheringTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_can_view_gatherings_index(): void
    {
        $creator = User::factory()->create();
        Gathering::factory()->count(3)->create(['created_by' => $creator->id]);

        $response = $this->get(route('gatherings.index'));

        $response->assertStatus(200);
        $response->assertViewIs('gatherings.index');
    }

    public function test_public_can_view_gathering_profile(): void
    {
        $creator = User::factory()->create();
        $gathering = Gathering::factory()->create(['created_by' => $creator->id]);

        $response = $this->get(route('gatherings.show', $gathering));

        $response->assertStatus(200);
        $response->assertViewIs('gatherings.show');
        $response->assertSee($gathering->name);
    }

    public function test_authenticated_user_can_create_gathering(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->post(route('gatherings.store'), [
            'name' => 'Test Gathering',
            'description' => 'Test Description',
            'zone' => 'Test Zone',
            'email' => 'test@example.com',
        ]);

        $this->assertDatabaseHas('gatherings', [
            'name' => 'Test Gathering',
            'created_by' => $user->id,
        ]);

        $gathering = Gathering::where('name', 'Test Gathering')->first();
        $this->assertTrue($gathering->isAdmin($user));
    }

    public function test_gathering_creator_becomes_admin_automatically(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('gatherings.store'), [
            'name' => 'Test Gathering',
        ]);

        $gathering = Gathering::where('name', 'Test Gathering')->first();

        $this->assertDatabaseHas('gathering_user', [
            'gathering_id' => $gathering->id,
            'user_id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_update_gathering(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $user->id]);
        $gathering->users()->attach($user->id, ['role' => 'admin']);

        $response = $this->actingAs($user)->put(route('gatherings.update', $gathering), [
            'name' => 'Updated Name',
            'description' => 'Updated Description',
            'zone' => 'Updated Zone',
        ]);

        $this->assertDatabaseHas('gatherings', [
            'id' => $gathering->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_non_admin_cannot_update_gathering(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $nonAdmin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $response = $this->actingAs($nonAdmin)->put(route('gatherings.update', $gathering), [
            'name' => 'Hacked Name',
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_can_add_members(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $newMember = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('gatherings.members.store', $gathering), [
            'user_identifier' => $newMember->email,
            'role' => 'member',
        ]);

        $this->assertDatabaseHas('gathering_user', [
            'gathering_id' => $gathering->id,
            'user_id' => $newMember->id,
            'role' => 'member',
        ]);
    }

    public function test_admin_can_remove_members(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $member = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);
        $gathering->users()->attach($member->id, ['role' => 'member']);

        $response = $this->actingAs($admin)->delete(route('gatherings.members.destroy', [$gathering, $member]));

        $this->assertDatabaseMissing('gathering_user', [
            'gathering_id' => $gathering->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_system_admin_can_verify_gathering(): void
    {
        // Create the system permission if it doesn't exist
        Permission::firstOrCreate(['name' => 'system']);

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('system');

        $creator = User::factory()->create();
        $gathering = Gathering::factory()->create(['is_verified' => false, 'created_by' => $creator->id]);

        $response = $this->actingAs($admin)->post(route('admin.gatherings.verify', $gathering));

        $response->assertRedirect();

        $this->assertDatabaseHas('gatherings', [
            'id' => $gathering->id,
            'is_verified' => true,
        ]);
    }

    public function test_gathering_filtering_by_zone_works(): void
    {
        $creator = User::factory()->create();
        Gathering::factory()->create(['zone' => 'Buenos Aires', 'created_by' => $creator->id]);
        Gathering::factory()->create(['zone' => 'Córdoba', 'created_by' => $creator->id]);

        $response = $this->get(route('gatherings.index', ['zone' => 'Buenos Aires']));

        $response->assertSee('Buenos Aires');
    }

    public function test_user_can_filter_their_own_gatherings(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);

        // Create gatherings for the user
        $userGathering1 = Gathering::factory()->create(['name' => 'User Gathering 1', 'created_by' => $user->id]);
        $userGathering1->users()->attach($user->id, ['role' => 'admin']);

        $userGathering2 = Gathering::factory()->create(['name' => 'User Gathering 2', 'created_by' => $user->id]);
        $userGathering2->users()->attach($user->id, ['role' => 'member']);

        // Create gathering for another user
        $otherGathering = Gathering::factory()->create(['name' => 'Other Gathering', 'created_by' => $otherUser->id]);
        $otherGathering->users()->attach($otherUser->id, ['role' => 'admin']);

        // Filter by mine
        $response = $this->actingAs($user)->get(route('gatherings.index', ['mine' => 1]));

        $response->assertStatus(200);
        $response->assertSee('User Gathering 1');
        $response->assertSee('User Gathering 2');
        $response->assertDontSee('Other Gathering');
    }

    public function test_gathering_slug_is_generated_automatically(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('gatherings.store'), [
            'name' => 'Test Gathering Name',
        ]);

        $this->assertDatabaseHas('gatherings', [
            'slug' => 'test-gathering-name',
        ]);
    }

    public function test_admin_can_view_dashboard(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('gatherings.dashboard', $gathering));

        $response->assertStatus(200);
        $response->assertViewIs('gatherings.dashboard');
        $response->assertViewHas('gathering');
        $response->assertViewHas('stats');
        $response->assertViewHas('assignedPets');
    }

    public function test_non_admin_cannot_view_dashboard(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $nonAdmin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        $response = $this->actingAs($nonAdmin)->get(route('gatherings.dashboard', $gathering));

        $response->assertStatus(403);
    }

    public function test_dashboard_shows_correct_stats(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $gathering = Gathering::factory()->create(['created_by' => $admin->id]);
        $gathering->users()->attach($admin->id, ['role' => 'admin']);

        // Add some test data
        $lostPet1 = LostPet::factory()->create();
        $lostPet2 = LostPet::factory()->create();
        $lostPet3 = LostPet::factory()->create();

        $gathering->lostPets()->attach($lostPet1->id, ['status' => 'active', 'assigned_by' => $admin->id, 'assigned_at' => now()]);
        $gathering->lostPets()->attach($lostPet2->id, ['status' => 'completed', 'assigned_by' => $admin->id, 'assigned_at' => now()]);
        $gathering->lostPets()->attach($lostPet3->id, ['status' => 'withdrawn', 'assigned_by' => $admin->id, 'assigned_at' => now()]);

        $response = $this->actingAs($admin)->get(route('gatherings.dashboard', $gathering));

        $response->assertStatus(200);
        $stats = $response->viewData('stats');

        $this->assertEquals(3, $stats['total_cases']);
        $this->assertEquals(1, $stats['active_cases']);
        $this->assertEquals(1, $stats['completed_cases']);
        $this->assertEquals(1, $stats['withdrawn_cases']);
    }
}
