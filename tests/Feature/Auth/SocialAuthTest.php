<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\SocialAuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SocialAuthController::class)]
class SocialAuthTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_redirect_to_google(): void
    {
        $response = $this->get(route('auth.google'));

        $response->assertRedirect();
    }

    public function test_user_can_login_with_google_for_the_first_time(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-id-123');
        $socialiteUser->shouldReceive('getEmail')->andReturn('test@example.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Test User');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.jpg');

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf()
            ->shouldReceive('user')
            ->andReturn($socialiteUser);

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'google_id' => 'google-id-123',
            'name' => 'Test User',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        $this->assertAuthenticated();
    }

    public function test_existing_user_can_login_with_google(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.com',
            'google_id' => 'google-id-456',
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-id-456');
        $socialiteUser->shouldReceive('getEmail')->andReturn('existing@example.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Existing User');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar2.jpg');

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf()
            ->shouldReceive('user')
            ->andReturn($socialiteUser);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_banned_existing_user_cannot_login_with_google(): void
    {
        User::factory()->create([
            'email' => 'existing-banned@example.com',
            'google_id' => 'google-id-banned',
            'banned_at' => now(),
            'ban_reason' => 'Bloqueo por infracciones reiteradas.',
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-id-banned');
        $socialiteUser->shouldReceive('getEmail')->andReturn('existing-banned@example.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Existing Banned User');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar-banned.jpg');

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf()
            ->shouldReceive('user')
            ->andReturn($socialiteUser);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_google_account_links_to_existing_user_with_same_email(): void
    {
        $user = User::factory()->create([
            'email' => 'link@example.com',
            'google_id' => null,
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-id-789');
        $socialiteUser->shouldReceive('getEmail')->andReturn('link@example.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Link User');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar3.jpg');

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf()
            ->shouldReceive('user')
            ->andReturn($socialiteUser);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'link@example.com',
            'google_id' => 'google-id-789',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_new_user_gets_unique_username(): void
    {
        User::factory()->create(['username' => 'test-user']);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-id-999');
        $socialiteUser->shouldReceive('getEmail')->andReturn('newuser@example.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Test User');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar4.jpg');

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf()
            ->shouldReceive('user')
            ->andReturn($socialiteUser);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'username' => 'test-user-1',
        ]);
    }

    public function test_google_oauth_handles_errors_gracefully(): void
    {
        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf()
            ->shouldReceive('user')
            ->andThrow(new \Exception('OAuth error'));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_new_user_is_marked_as_email_verified(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-id-verified');
        $socialiteUser->shouldReceive('getEmail')->andReturn('verified@example.com');
        $socialiteUser->shouldReceive('getName')->andReturn('Verified User');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar5.jpg');

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf()
            ->shouldReceive('user')
            ->andReturn($socialiteUser);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'verified@example.com')->first();
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_facebook_login_is_gone(): void
    {
        $this->assertFalse(app('router')->has('auth.facebook'));
        $this->assertFalse(app('router')->has('auth.facebook.callback'));
        $this->get('/auth/facebook')->assertNotFound();
        $this->get('/auth/facebook/callback')->assertNotFound();
    }
}
