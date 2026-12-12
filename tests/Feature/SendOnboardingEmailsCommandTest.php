<?php

namespace Tests\Feature;

use App\Console\Commands\Background\SendOnboardingEmails;
use App\Jobs\SendThrottledMailJob;
use App\Mail\FoundPetOnboardingEmail;
use App\Mail\LostPetOnboardingEmail;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\Source;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SendOnboardingEmails::class)]
class SendOnboardingEmailsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_onboarding_to_recent_lost_posts_with_a_user(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'owner@example.com']);
        $post = LostPet::factory()->create(['user_id' => $user->id, 'onboarding_sent_at' => null]);

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost', '--count' => 5])
            ->assertSuccessful();

        Mail::assertSent(LostPetOnboardingEmail::class, fn (LostPetOnboardingEmail $m) => $m->hasTo('owner@example.com'));
        $this->assertNotNull($post->fresh()->onboarding_sent_at);
    }

    public function test_it_skips_posts_without_a_linked_user(): void
    {
        Mail::fake();

        LostPet::factory()->create(['user_id' => null, 'onboarding_sent_at' => null]);

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost'])
            ->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_it_excludes_instagram_imported_posts(): void
    {
        Mail::fake();

        LostPet::factory()->create([
            'user_id' => User::factory()->create()->id,
            'source' => Source::Instagram->value,
            'onboarding_sent_at' => null,
        ]);

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost'])
            ->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_it_respects_the_count_limit(): void
    {
        Mail::fake();

        LostPet::factory()->count(3)->create([
            'user_id' => fn () => User::factory()->create()->id,
            'onboarding_sent_at' => null,
        ]);

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost', '--count' => 2])
            ->assertSuccessful();

        Mail::assertSent(LostPetOnboardingEmail::class, 2);
    }

    public function test_it_skips_already_onboarded_posts_unless_forced(): void
    {
        Mail::fake();

        LostPet::factory()->create([
            'user_id' => User::factory()->create()->id,
            'onboarding_sent_at' => now(),
        ]);

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost'])
            ->assertSuccessful();
        Mail::assertNothingSent();

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost', '--force' => true])
            ->assertSuccessful();
        Mail::assertSent(LostPetOnboardingEmail::class, 1);
    }

    public function test_all_type_sends_both_lost_and_found(): void
    {
        Mail::fake();

        LostPet::factory()->create(['user_id' => User::factory()->create()->id, 'onboarding_sent_at' => null]);
        FoundPet::factory()->create(['user_id' => User::factory()->create()->id, 'onboarding_sent_at' => null]);

        $this->artisan('app:send-onboarding-emails', ['type' => 'all'])
            ->assertSuccessful();

        Mail::assertSent(LostPetOnboardingEmail::class, 1);
        Mail::assertSent(FoundPetOnboardingEmail::class, 1);
    }

    public function test_it_can_target_a_single_email(): void
    {
        Mail::fake();

        $target = User::factory()->create(['email' => 'target@example.com']);
        LostPet::factory()->create(['user_id' => $target->id, 'onboarding_sent_at' => null]);
        LostPet::factory()->create(['user_id' => User::factory()->create()->id, 'onboarding_sent_at' => null]);

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost', '--email' => 'target@example.com'])
            ->assertSuccessful();

        Mail::assertSent(LostPetOnboardingEmail::class, 1);
        Mail::assertSent(LostPetOnboardingEmail::class, fn (LostPetOnboardingEmail $m) => $m->hasTo('target@example.com'));
    }

    public function test_targeting_an_email_still_skips_already_onboarded_posts_unless_forced(): void
    {
        Mail::fake();

        $target = User::factory()->create(['email' => 'target@example.com']);
        LostPet::factory()->create(['user_id' => $target->id, 'onboarding_sent_at' => now()]);

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost', '--email' => 'target@example.com'])
            ->expectsOutputToContain('No pending lost post found for target@example.com')
            ->assertSuccessful();
        Mail::assertNothingSent();

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost', '--email' => 'target@example.com', '--force' => true])
            ->assertSuccessful();
        Mail::assertSent(LostPetOnboardingEmail::class, 1);
    }

    public function test_it_rejects_an_invalid_email(): void
    {
        Mail::fake();

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost', '--email' => 'not-an-email'])
            ->assertExitCode(2);

        Mail::assertNothingSent();
    }

    public function test_it_rejects_an_invalid_type(): void
    {
        $this->artisan('app:send-onboarding-emails', ['type' => 'bogus'])
            ->assertExitCode(2);
    }

    /**
     * A bulk run must not send from its own process: every email goes onto the
     * throttled mail queue so the global budget paces the whole batch.
     */
    public function test_a_bulk_run_hands_every_email_to_the_throttled_queue(): void
    {
        config(['queue.default' => 'redis', 'biz.email.queue' => 'mail']);
        Queue::fake();
        Mail::fake();

        LostPet::factory()->count(3)->create([
            'user_id' => fn () => User::factory()->create()->id,
            'onboarding_sent_at' => null,
        ]);

        $this->artisan('app:send-onboarding-emails', ['type' => 'lost', '--count' => 5])
            ->assertSuccessful();

        Queue::assertPushedOn('mail', SendThrottledMailJob::class);
        Queue::assertPushed(SendThrottledMailJob::class, 3);
        Mail::assertNothingSent();
    }
}
