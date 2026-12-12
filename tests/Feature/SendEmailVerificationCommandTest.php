<?php

namespace Tests\Feature;

use App\Console\Commands\Support\SendEmailVerification;
use App\Mail\WelcomeEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SendEmailVerification::class)]
class SendEmailVerificationCommandTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_it_sends_the_verification_email_to_each_unverified_account(): void
    {
        $first = User::factory()->create(['email' => 'uno@example.com', 'email_verified_at' => null]);
        $second = User::factory()->create(['email' => 'dos@example.com', 'email_verified_at' => null]);

        $this->artisan('app:send-email-verification', ['emails' => ['uno@example.com', 'dos@example.com']])
            ->expectsOutputToContain('Enviados: 2 de 2')
            ->assertSuccessful();

        Mail::assertSent(WelcomeEmail::class, 2);
        Mail::assertSent(WelcomeEmail::class, fn (WelcomeEmail $mail): bool => $mail->hasTo($first->email));
        Mail::assertSent(WelcomeEmail::class, fn (WelcomeEmail $mail): bool => $mail->hasTo($second->email));
    }

    public function test_it_skips_verified_and_unknown_accounts(): void
    {
        User::factory()->create(['email' => 'verificado@example.com', 'email_verified_at' => now()]);
        User::factory()->create(['email' => 'pendiente@example.com', 'email_verified_at' => null]);

        $this->artisan('app:send-email-verification', ['emails' => ['verificado@example.com', 'nadie@example.com', 'pendiente@example.com']])
            ->expectsTable(['Email', 'Resultado'], [
                ['verificado@example.com', 'ya verificado'],
                ['nadie@example.com', 'no existe'],
                ['pendiente@example.com', 'enviado'],
            ])
            ->assertSuccessful();

        Mail::assertSent(WelcomeEmail::class, 1);
    }

    public function test_emails_are_normalized_and_deduplicated(): void
    {
        User::factory()->create(['email' => 'mixto@example.com', 'email_verified_at' => null]);

        $this->artisan('app:send-email-verification', ['emails' => [' Mixto@Example.com ', 'mixto@example.com']])
            ->expectsOutputToContain('Enviados: 1 de 1')
            ->assertSuccessful();

        Mail::assertSent(WelcomeEmail::class, 1);
    }

    public function test_it_reads_emails_from_a_file(): void
    {
        User::factory()->create(['email' => 'archivo1@example.com', 'email_verified_at' => null]);
        User::factory()->create(['email' => 'archivo2@example.com', 'email_verified_at' => null]);

        $file = tempnam(sys_get_temp_dir(), 'emails');
        file_put_contents($file, "archivo1@example.com\n\narchivo2@example.com, archivo1@example.com\n");

        $this->artisan('app:send-email-verification', ['--file' => $file])
            ->expectsOutputToContain('Enviados: 2 de 2')
            ->assertSuccessful();

        unlink($file);

        Mail::assertSent(WelcomeEmail::class, 2);
    }

    public function test_dry_run_sends_nothing(): void
    {
        User::factory()->create(['email' => 'seco@example.com', 'email_verified_at' => null]);

        $this->artisan('app:send-email-verification', ['emails' => ['seco@example.com'], '--dry-run' => true])
            ->expectsOutputToContain('Se enviarían: 1 de 1')
            ->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_it_fails_without_emails(): void
    {
        $this->artisan('app:send-email-verification')->assertFailed();
    }

    public function test_it_fails_on_an_unreadable_file(): void
    {
        $this->artisan('app:send-email-verification', ['--file' => '/no/existe.txt'])->assertFailed();

        Mail::assertNothingSent();
    }
}
