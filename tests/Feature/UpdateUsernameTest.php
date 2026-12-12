<?php

namespace Tests\Feature;

use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ProfileController::class)]
class UpdateUsernameTest extends TestCase
{
    use DatabaseTransactions;

    public function test_username_can_be_updated(): void
    {
        $user = User::factory()->create([
            'username' => 'oldusername',
            'username_changed_at' => null,
        ]);

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'newusername',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'username-updated');

        $user->refresh();
        $this->assertEquals('newusername', $user->username);
        $this->assertNotNull($user->username_changed_at);
    }

    public function test_username_requires_minimum_length(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'ab',
        ]);

        $response->assertSessionHasErrors(['username']);
    }

    public function test_username_requires_maximum_length(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => str_repeat('a', 31),
        ]);

        $response->assertSessionHasErrors(['username']);
    }

    public function test_username_must_start_with_alphanumeric(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => '_username',
        ]);

        $response->assertSessionHasErrors(['username']);

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => '-username',
        ]);

        $response->assertSessionHasErrors(['username']);
    }

    public function test_username_must_end_with_alphanumeric(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'username_',
        ]);

        $response->assertSessionHasErrors(['username']);

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'username-',
        ]);

        $response->assertSessionHasErrors(['username']);
    }

    public function test_username_allows_valid_characters(): void
    {
        $user = User::factory()->create([
            'username_changed_at' => null,
        ]);

        $validUsernames = [
            'user123',
            'user_name',
            'user-name',
            'user_name_123',
            'user-name-123',
            '123user',
        ];

        foreach ($validUsernames as $username) {
            // Reset the username_changed_at to allow multiple changes in the test
            $user->username_changed_at = now()->subDays(31);
            $user->save();

            $response = $this->actingAs($user)->patch(route('profile.username.update'), [
                'username' => $username,
            ]);

            $response->assertRedirect(route('profile.edit'));
            $user->refresh();
            $this->assertEquals($username, $user->username);
        }
    }

    public function test_username_rejects_special_characters(): void
    {
        $user = User::factory()->create();

        $invalidUsernames = [
            'user@name',
            'user.name',
            'user name',
            'user!name',
            'user#name',
        ];

        foreach ($invalidUsernames as $username) {
            $response = $this->actingAs($user)->patch(route('profile.username.update'), [
                'username' => $username,
            ]);

            $response->assertSessionHasErrors(['username']);
        }
    }

    public function test_username_must_be_unique(): void
    {
        $existingUser = User::factory()->create([
            'username' => 'takenusername',
        ]);

        $user = User::factory()->create([
            'username' => 'myusername',
        ]);

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'takenusername',
        ]);

        $response->assertSessionHasErrors(['username']);
    }

    public function test_username_uniqueness_is_case_insensitive(): void
    {
        $existingUser = User::factory()->create([
            'username' => 'USERNAME',
        ]);

        $user = User::factory()->create([
            'username' => 'myusername',
        ]);

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'username',
        ]);

        $response->assertSessionHasErrors(['username']);
    }

    public function test_user_can_keep_their_own_username(): void
    {
        $user = User::factory()->create([
            'username' => 'myusername',
            'username_changed_at' => now()->subDays(35),
        ]);

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'myusername',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'username-updated');
    }

    public function test_reserved_usernames_cannot_be_used(): void
    {
        $user = User::factory()->create([
            'username' => 'myusername',
        ]);

        $reservedUsernames = [
            'admin',
            'administrator',
            'root',
            'system',
            'support',
            'help',
            'api',
            'misionmascota',
        ];

        foreach ($reservedUsernames as $username) {
            $response = $this->actingAs($user)->patch(route('profile.username.update'), [
                'username' => $username,
            ]);

            $response->assertSessionHasErrors(['username']);
        }
    }

    public function test_reserved_usernames_are_case_insensitive(): void
    {
        $user = User::factory()->create([
            'username' => 'myusername',
        ]);

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'ADMIN',
        ]);

        $response->assertSessionHasErrors(['username']);
    }

    public function test_username_cannot_be_changed_within_30_days(): void
    {
        $user = User::factory()->create([
            'username' => 'oldusername',
            'username_changed_at' => now()->subDays(20),
        ]);

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'newusername',
        ]);

        $response->assertSessionHasErrors(['username']);

        $user->refresh();
        $this->assertEquals('oldusername', $user->username);
    }

    public function test_username_can_be_changed_after_30_days(): void
    {
        $user = User::factory()->create([
            'username' => 'oldusername',
            'username_changed_at' => now()->subDays(31),
        ]);

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'newusername',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('status', 'username-updated');

        $user->refresh();
        $this->assertEquals('newusername', $user->username);
    }

    public function test_username_changed_at_timestamp_is_updated(): void
    {
        $user = User::factory()->create([
            'username' => 'oldusername',
            'username_changed_at' => null,
        ]);

        $this->assertNull($user->username_changed_at);

        $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'newusername',
        ]);

        $user->refresh();
        $this->assertNotNull($user->username_changed_at);
        $this->assertTrue($user->username_changed_at->isToday());
    }

    public function test_unauthenticated_users_cannot_update_username(): void
    {
        $response = $this->patch(route('profile.username.update'), [
            'username' => 'newusername',
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_username_update_is_logged_in_activity(): void
    {
        $user = User::factory()->create([
            'username' => 'oldusername',
            'username_changed_at' => null,
        ]);

        $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => 'newusername',
        ]);

        $this->assertDatabaseHas('activity_log', [
            'causer_id' => $user->id,
            'causer_type' => User::class,
            'description' => 'Usuario cambió su nombre de usuario',
        ]);
    }

    public function test_username_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->patch(route('profile.username.update'), [
            'username' => '',
        ]);

        $response->assertSessionHasErrors(['username']);
    }
}
