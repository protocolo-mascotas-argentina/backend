<?php

namespace Tests\Feature\Auth;

use App\Enums\BannedIdentifierType;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Models\User;
use App\Rules\NotBannedEmail;
use App\Services\Bans\BanList;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(NotBannedEmail::class)]
#[CoversClass(RegisteredUserController::class)]
#[CoversClass(SocialAuthController::class)]
#[CoversClass(PasswordResetLinkController::class)]
class BannedIdentifierEnforcementTest extends TestCase
{
    use DatabaseTransactions;
    use MocksRecaptcha;

    private BanList $banList;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram-bot-api.business_chat_id' => null, 'services.telegram-bot-api.chat_id' => null]);
        $this->banList = app(BanList::class);
    }

    public function test_registration_with_a_banned_email_variant_is_refused_with_a_generic_message(): void
    {
        $this->fakeRecaptcha();
        $this->banList->add(BannedIdentifierType::Email, 'spammer@gmail.com', 'Spam');

        $this->post('/register', [
            'g-recaptcha-response' => 'test-token',
            'name' => 'Otra Vez',
            'email' => 'spam.mer+2@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors(['email' => NotBannedEmail::MESSAGE]);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'spam.mer+2@gmail.com']);
        $this->assertTrue(Activity::query()->where('description', 'Intento bloqueado por la lista de bloqueo')->exists());
    }

    public function test_a_new_google_account_is_refused_by_its_id_or_its_email(): void
    {
        $this->banList->add(BannedIdentifierType::Google, 'g-banned', 'Spam');
        $this->mockSocialite('google', 'g-banned', 'fresh@example.com');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => NotBannedEmail::MESSAGE]);

        $this->banList->add(BannedIdentifierType::Email, 'banned@example.com', 'Spam');
        $this->mockSocialite('google', 'g-new', 'banned@example.com');

        $this->get(route('auth.google.callback'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'fresh@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'banned@example.com']);
    }

    public function test_an_account_already_linked_logs_in_even_if_an_admin_listed_its_id_by_hand(): void
    {
        $user = User::factory()->create(['email' => 'real@example.com', 'google_id' => 'g-linked']);
        $this->banList->add(BannedIdentifierType::Google, 'g-linked', 'A mano');
        $this->mockSocialite('google', 'g-linked', 'real@example.com');

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_changing_to_a_banned_email_is_refused_but_keeping_your_own_is_not(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);
        $this->banList->add(BannedIdentifierType::Email, 'banned@example.com', 'Spam');

        $this->actingAs($user)->from('/profile')
            ->patch('/profile', ['name' => 'Me', 'email' => 'banned@example.com'])
            ->assertSessionHasErrors(['email' => NotBannedEmail::MESSAGE]);

        $this->banList->add(BannedIdentifierType::Email, 'me@example.com', 'A mano');

        $this->actingAs($user)->from('/profile')
            ->patch('/profile', ['name' => 'Me Renamed', 'email' => 'me@example.com'])
            ->assertSessionHasNoErrors();

        $this->assertSame('me@example.com', $user->fresh()->email);
    }

    public function test_fixing_an_unverified_email_to_a_banned_one_is_refused(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);
        $this->banList->add(BannedIdentifierType::Email, 'banned@example.com', 'Spam');

        $this->actingAs($user)
            ->patch(route('verification.email.update'), ['email' => 'banned@example.com'])
            ->assertSessionHasErrors(['email' => NotBannedEmail::MESSAGE]);

        $this->assertSame('typo@example.com', $user->fresh()->email);
    }

    public function test_a_password_reset_for_a_banned_email_looks_sent_but_sends_nothing(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'banned@example.com']);
        $this->banList->add(BannedIdentifierType::Email, 'banned@example.com', 'Spam');

        $this->post(route('password.email'), ['email' => 'banned@example.com'])
            ->assertSessionHas('status', __('passwords.sent'))
            ->assertSessionHasNoErrors();

        Notification::assertNotSentTo($user, ResetPassword::class);
    }

    private function mockSocialite(string $driver, string $id, string $email): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn($id);
        $socialiteUser->shouldReceive('getEmail')->andReturn($email);
        $socialiteUser->shouldReceive('getName')->andReturn('Someone');
        $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/a.jpg');

        Socialite::shouldReceive('driver')->with($driver)->andReturnSelf()
            ->shouldReceive('user')->andReturn($socialiteUser);
    }
}
