<?php

namespace Tests\Feature;

use App\Jobs\SendThrottledMailJob;
use App\Listeners\SendWelcomeEmail;
use App\Mail\WelcomeEmail;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(WelcomeEmail::class)]
#[CoversClass(User::class)]
#[CoversClass(SendWelcomeEmail::class)]
class WelcomeEmailTest extends TestCase
{
    use DatabaseTransactions;

    public function test_welcome_email_contains_verification_url(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $mailable = new WelcomeEmail($user);

        $this->assertNotEmpty($mailable->verificationUrl);
        $this->assertStringContainsString('verify-email', $mailable->verificationUrl);
        $this->assertStringContainsString((string) $user->id, $mailable->verificationUrl);
    }

    public function test_welcome_email_has_correct_user(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $mailable = new WelcomeEmail($user);

        $this->assertEquals($user->id, $mailable->user->id);
        $this->assertEquals($user->email, $mailable->user->email);
    }

    public function test_welcome_email_renders_correctly(): void
    {
        $user = User::factory()->create([
            'name' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'email_verified_at' => null,
        ]);

        $mailable = new WelcomeEmail($user);
        $rendered = $mailable->render();

        $this->assertStringContainsString($user->name, $rendered);
        $this->assertStringContainsString('VERIFICAR MI EMAIL', $rendered);
        $this->assertStringContainsString('verify-email', $rendered);
        $this->assertStringContainsString((string) $user->id, $rendered);
    }

    public function test_registering_sends_a_single_verification_email(): void
    {
        Mail::fake();
        Notification::fake();

        $user = User::factory()->create(['email_verified_at' => null]);

        event(new Registered($user));

        Mail::assertSent(WelcomeEmail::class, 1);
        Notification::assertNotSentTo($user, VerifyEmail::class);
    }

    public function test_already_verified_accounts_get_no_verification_email(): void
    {
        Mail::fake();
        Notification::fake();

        $user = User::factory()->create(['email_verified_at' => now()]);

        event(new Registered($user));

        Mail::assertNotSent(WelcomeEmail::class);
        Notification::assertNotSentTo($user, VerifyEmail::class);
    }

    public function test_resend_sends_the_branded_welcome_email(): void
    {
        Mail::fake();
        Notification::fake();

        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        Mail::assertSent(WelcomeEmail::class, fn (WelcomeEmail $mail) => $mail->hasTo($user->email));
        Notification::assertNotSentTo($user, VerifyEmail::class);
    }

    public function test_verification_email_jumps_the_bulk_mail_queue(): void
    {
        config(['queue.default' => 'redis', 'biz.email.queue' => 'mail', 'biz.email.priority_queue' => 'mail-priority']);
        Queue::fake();

        $user = User::factory()->create(['email_verified_at' => null]);

        event(new Registered($user));

        Queue::assertPushedOn('mail-priority', SendThrottledMailJob::class, fn (SendThrottledMailJob $job): bool => $job->mailable instanceof WelcomeEmail);
        Queue::assertNotPushed(SendThrottledMailJob::class, fn (SendThrottledMailJob $job): bool => $job->queue === 'mail');
    }

    public function test_verification_link_outlives_a_delayed_delivery(): void
    {
        config(['auth.verification.expire' => 1440]);

        $user = User::factory()->create(['email_verified_at' => null]);
        $mailable = new WelcomeEmail($user);

        $this->travel(23)->hours();

        $this->actingAs($user)
            ->get($mailable->verificationUrl)
            ->assertRedirect();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_link_expires_after_the_configured_lifetime(): void
    {
        config(['auth.verification.expire' => 60]);

        $user = User::factory()->create(['email_verified_at' => null]);
        $mailable = new WelcomeEmail($user);

        $this->travel(61)->minutes();

        $this->actingAs($user)
            ->get($mailable->verificationUrl)
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
