<?php

namespace Tests\Feature;

use App\Console\Commands\Support\LinkUserPosts;
use App\Mail\PostsLinkedToAccountEmail;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(LinkUserPosts::class)]
class LinkUserPetPostsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_links_orphan_posts_and_sends_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'orphan@example.com',
            'email_verified_at' => now(),
        ]);

        $contact = Contact::factory()->create([
            'email' => 'orphan@example.com',
            'user_id' => null,
        ]);

        LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $this->artisan('app:link-user-posts')
            ->assertExitCode(0);

        Mail::assertSent(PostsLinkedToAccountEmail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->linkedPosts->count() === 1;
        });
    }

    public function test_command_shows_no_users_when_none_eligible(): void
    {
        User::query()->delete();

        $this->artisan('app:link-user-posts')
            ->expectsOutput('No eligible users found.')
            ->assertExitCode(0);
    }

    public function test_command_skips_users_who_already_have_posts(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'haspost@example.com',
            'email_verified_at' => now(),
        ]);

        LostPet::factory()->create(['user_id' => $user->id]);

        $this->artisan('app:link-user-posts')
            ->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_command_skips_unverified_users(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'unverified@example.com',
            'email_verified_at' => null,
        ]);

        $this->artisan('app:link-user-posts')
            ->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_command_dry_run_does_not_link_or_send_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'dryrun@example.com',
            'email_verified_at' => now(),
        ]);

        $contact = Contact::factory()->create([
            'email' => 'dryrun@example.com',
            'user_id' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $this->artisan('app:link-user-posts', ['--dry-run' => true])
            ->expectsOutput('DRY RUN MODE - No records will be updated')
            ->assertExitCode(0);

        Mail::assertNothingSent();
        $this->assertNull($lostPet->fresh()->user_id);
        $this->assertNull($contact->fresh()->user_id);
    }

    public function test_command_links_both_lost_and_found_pets(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'both@example.com',
            'email_verified_at' => now(),
        ]);

        $contact = Contact::factory()->create([
            'email' => 'both@example.com',
            'user_id' => null,
        ]);

        LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        FoundPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $this->artisan('app:link-user-posts')
            ->assertExitCode(0);

        Mail::assertSent(PostsLinkedToAccountEmail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->linkedPosts->count() === 2;
        });
    }

    public function test_command_does_not_send_email_when_no_posts_linked(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'nomatch@example.com',
            'email_verified_at' => now(),
        ]);

        $this->artisan('app:link-user-posts')
            ->assertExitCode(0);

        Mail::assertNothingSent();
    }
}
