<?php

namespace Tests\Feature\Auth;

use App\Actions\ChangeAccountEmail;
use App\Actions\SendVerificationEmail;
use App\Http\Controllers\Auth\ChangeUnverifiedEmailController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Mail\WelcomeEmail;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\Mail\WebmailInbox;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(User::class)]
#[CoversClass(RouteServiceProvider::class)]
#[CoversClass(EmailVerificationNotificationController::class)]
#[CoversClass(EmailVerificationPromptController::class)]
#[CoversClass(ChangeUnverifiedEmailController::class)]
#[CoversClass(SendVerificationEmail::class)]
#[CoversClass(ChangeAccountEmail::class)]
#[CoversClass(WebmailInbox::class)]
class EmailVerificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(RouteServiceProvider::HOME.'?verified=1');
    }

    public function test_email_can_be_verified_after_the_bell_has_polled(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        foreach (range(1, 10) as $poll) {
            $this->actingAs($user)->getJson(route('notifications.feed'))->assertOk();
        }

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)->get($verificationUrl)
            ->assertRedirect(RouteServiceProvider::HOME.'?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_link_can_be_resent_after_the_bell_has_polled(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)->getJson(route('notifications.feed'))->assertOk();

        $this->actingAs($user)->from('/verify-email')->post(route('verification.send'))
            ->assertRedirect('/verify-email')
            ->assertSessionHas('status', 'verification-link-sent');
    }

    public function test_verification_link_can_be_resent_once_every_five_minutes(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)->from('/verify-email')->post(route('verification.send'))
            ->assertRedirect('/verify-email')
            ->assertSessionHas('status', 'verification-link-sent');

        $this->travel(4)->minutes();

        $this->actingAs($user)->from('/verify-email')->post(route('verification.send'))
            ->assertRedirect('/verify-email')
            ->assertSessionHasErrors(['email' => 'Ya te enviamos un email de verificación. Podés pedir otro en 1 minuto.']);

        $this->assertSame(1, $this->welcomeEmailsSent());

        $this->travel(1)->minutes();

        $this->actingAs($user)->from('/verify-email')->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        $this->assertSame(2, $this->welcomeEmailsSent());
    }

    public function test_resend_cooldown_is_kept_per_user(): void
    {
        Mail::fake();

        [$first, $second] = User::factory()->count(2)->create([
            'email_verified_at' => null,
        ]);

        $this->actingAs($first)->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        $this->actingAs($second)->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');
    }

    public function test_resend_over_the_limit_shows_the_message_on_the_page(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)->from('/verify-email')->post(route('verification.send'));

        $this->actingAs($user)->from('/verify-email')->followingRedirects()->post(route('verification.send'))
            ->assertOk()
            ->assertSee('Podés pedir otro en 5 minutos.');
    }

    public function test_verify_screen_tells_where_the_email_went_and_how_to_find_it(): void
    {
        config(['mail.from.address' => 'hola@misionmascota.org', 'mail.from.name' => 'Misión Mascota']);

        $user = User::factory()->create([
            'email' => 'juan@gmail.com',
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)->get('/verify-email')
            ->assertOk()
            ->assertSee('juan@gmail.com')
            ->assertSee('hola@misionmascota.org')
            ->assertSee('Te registraste en Misión Mascota - Verificá tu email')
            ->assertSee('Correo no deseado')
            ->assertSee('Promociones')
            ->assertSee('Abrir Gmail')
            ->assertSee('https://mail.google.com/mail/u/0/#search/in%3Aanywhere%20from%3Ahola%40misionmascota.org', false);
    }

    public function test_verify_screen_offers_no_inbox_shortcut_for_unknown_providers(): void
    {
        $user = User::factory()->create([
            'email' => 'juan@fibertel.com.ar',
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)->get('/verify-email')
            ->assertOk()
            ->assertDontSee('Abrir Gmail')
            ->assertDontSee('Abrir Outlook');
    }

    public function test_verify_screen_offers_the_outlook_shortcut_for_hotmail(): void
    {
        $user = User::factory()->create([
            'email' => 'juan@Hotmail.com.ar',
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)->get('/verify-email')->assertSee('Abrir Outlook');
    }

    public function test_mistyped_email_can_be_fixed_from_the_verify_screen(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'juan@gmial.com',
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)->from('/verify-email')
            ->patch(route('verification.email.update'), ['email' => ' Juan@Gmail.com '])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-sent');

        $this->assertSame('juan@gmail.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertSame(1, $this->welcomeEmailsSent());
        $this->assertTrue(
            Mail::queued(WelcomeEmail::class, fn (WelcomeEmail $mail) => $mail->hasTo('juan@gmail.com'))->isNotEmpty()
            || Mail::sent(WelcomeEmail::class, fn (WelcomeEmail $mail) => $mail->hasTo('juan@gmail.com'))->isNotEmpty()
        );
    }

    public function test_fixing_the_email_skips_the_resend_cooldown_and_restarts_it(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'juan@gmial.com',
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)->from('/verify-email')->post(route('verification.send'));

        $this->actingAs($user)->from('/verify-email')
            ->patch(route('verification.email.update'), ['email' => 'juan@gmail.com'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $this->welcomeEmailsSent());

        $this->travel(1)->minutes();

        $this->actingAs($user)->from('/verify-email')->post(route('verification.send'))
            ->assertSessionHasErrors(['email' => 'Ya te enviamos un email de verificación. Podés pedir otro en 4 minutos.']);
    }

    public function test_email_changes_are_capped_per_hour(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email_verified_at' => null]);

        foreach (range(1, ChangeAccountEmail::MAX_CHANGES_PER_HOUR) as $attempt) {
            $this->actingAs($user)->from('/verify-email')
                ->patch(route('verification.email.update'), ['email' => "try{$attempt}@example.com"])
                ->assertSessionHasNoErrors();
        }

        $this->actingAs($user)->from('/verify-email')
            ->patch(route('verification.email.update'), ['email' => 'one-more@example.com'])
            ->assertRedirect('/verify-email')
            ->assertSessionHasErrors(['email' => 'Cambiaste tu email varias veces seguidas. Podés volver a cambiarlo en 60 minutos.']);

        $this->assertSame('try3@example.com', $user->fresh()->email);
        $this->assertSame(ChangeAccountEmail::MAX_CHANGES_PER_HOUR, $this->welcomeEmailsSent());

        $this->travel(61)->minutes();

        $this->actingAs($user)->from('/verify-email')
            ->patch(route('verification.email.update'), ['email' => 'one-more@example.com'])
            ->assertSessionHasNoErrors();
    }

    public function test_email_of_another_account_cannot_be_taken(): void
    {
        Mail::fake();

        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create(['email' => 'mine@example.com', 'email_verified_at' => null]);

        $this->actingAs($user)->from('/verify-email')
            ->patch(route('verification.email.update'), ['email' => 'taken@example.com'])
            ->assertRedirect('/verify-email')
            ->assertSessionHasErrors(['email' => 'Ese email ya tiene una cuenta. Si es tuya, cerrá sesión e ingresá con ella.']);

        $this->assertSame('mine@example.com', $user->fresh()->email);
        $this->assertSame(0, $this->welcomeEmailsSent());
    }

    public function test_submitting_the_same_email_is_a_resend_under_the_cooldown(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'mine@example.com', 'email_verified_at' => null]);

        $this->actingAs($user)->from('/verify-email')
            ->patch(route('verification.email.update'), ['email' => 'mine@example.com'])
            ->assertSessionHas('status', 'verification-link-sent');

        $this->actingAs($user)->from('/verify-email')
            ->patch(route('verification.email.update'), ['email' => 'mine@example.com'])
            ->assertSessionHasErrors(['email' => 'Ya te enviamos un email de verificación. Podés pedir otro en 5 minutos.']);

        $this->assertSame(1, $this->welcomeEmailsSent());
    }

    public function test_verified_users_cannot_change_email_from_the_verify_screen(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'mine@example.com']);

        $this->actingAs($user)
            ->patch(route('verification.email.update'), ['email' => 'other@example.com'])
            ->assertRedirect();

        $this->assertSame('mine@example.com', $user->fresh()->email);
        $this->assertSame(0, $this->welcomeEmailsSent());
    }

    private function welcomeEmailsSent(): int
    {
        return Mail::sent(WelcomeEmail::class)->count() + Mail::queued(WelcomeEmail::class)->count();
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_email_is_translated_to_spanish(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        foreach (['es', 'es_AR.utf8'] as $locale) {
            $this->app->setLocale($locale);

            $mail = (new VerifyEmail)->toMail($user);

            $this->assertSame('Verifique su dirección de correo electrónico', $mail->subject, "Subject not translated for locale {$locale}");
            $this->assertNotSame('Verify Email Address', $mail->actionText, "Action not translated for locale {$locale}");
            $this->assertSame(
                ['Por favor, haga clic en el botón de abajo para verificar su dirección de correo electrónico.'],
                $mail->introLines,
                "Intro not translated for locale {$locale}"
            );
        }
    }
}
