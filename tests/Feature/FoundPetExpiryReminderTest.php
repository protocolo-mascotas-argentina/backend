<?php

namespace Tests\Feature;

use App\Console\Commands\Background\SendFoundPetExpiryReminders;
use App\Mail\FoundPetExpiryReminder;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(SendFoundPetExpiryReminders::class)]
class FoundPetExpiryReminderTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected Contact $contact;

    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        // Create test user with email
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);

        // Create test contact
        $this->contact = Contact::factory()->create([
            'email' => 'contact@example.com',
        ]);

        // Create test location
        $this->location = Location::factory()->create();
    }

    public function test_sends_reminder_for_expired_found_pet(): void
    {
        $pet = $this->createExpiredFoundPet(5); // Expired 5 days ago

        Artisan::call(SendFoundPetExpiryReminders::class);

        Mail::assertSent(FoundPetExpiryReminder::class, function ($mail) use ($pet) {
            return $mail->post->id === $pet->id
                && $mail->daysExpired === 5;
        });

        $pet->refresh();
        $this->assertNotNull($pet->expiry_reminder_sent_at);
    }

    public function test_does_not_send_duplicate_reminder(): void
    {
        $pet = $this->createExpiredFoundPet(5);

        // First run - should send
        Artisan::call(SendFoundPetExpiryReminders::class);
        Mail::assertSent(FoundPetExpiryReminder::class, 1);

        // Second run - should NOT send (already sent)
        Artisan::call(SendFoundPetExpiryReminders::class);
        Mail::assertSent(FoundPetExpiryReminder::class, 1); // Still just 1
    }

    public function test_does_not_send_reminder_for_posts_expired_more_than_15_days(): void
    {
        $pet = $this->createExpiredFoundPet(20); // Expired 20 days ago

        Artisan::call(SendFoundPetExpiryReminders::class);

        Mail::assertNotQueued(FoundPetExpiryReminder::class);
    }

    public function test_does_not_send_reminder_for_active_posts(): void
    {
        $pet = $this->createActiveFoundPet();

        Artisan::call(SendFoundPetExpiryReminders::class);

        Mail::assertNotQueued(FoundPetExpiryReminder::class);
    }

    public function test_renew_post_via_signed_url(): void
    {
        $foundPet = $this->createExpiredFoundPet(5);

        $url = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $foundPet->petable_id]
        );

        $response = $this->get($url);

        $response->assertRedirect(route('pet.profile', $foundPet->petable->id));
        $response->assertSessionHas('success');

        $foundPet->refresh();
        $this->assertEquals(PostStatus::ACTIVE->value, $foundPet->status);
        $this->assertNotNull($foundPet->expires_at);
        $this->assertTrue($foundPet->expires_at->isFuture());
        $this->assertNull($foundPet->expiry_reminder_sent_at); // Should be reset
    }

    public function test_adopted_post_via_signed_url(): void
    {
        $foundPet = $this->createExpiredFoundPet(5);

        $url = URL::temporarySignedRoute(
            'found-pet.adopted',
            now()->addDays(30),
            ['pet' => $foundPet->petable_id]
        );

        $response = $this->get($url);

        $response->assertRedirect(route('pet.profile', $foundPet->petable->id));
        $response->assertSessionHas('success');

        $foundPet->refresh();
        $this->assertEquals(PostStatus::ADOPTED->value, $foundPet->status);
    }

    public function test_cannot_access_renew_url_without_valid_signature(): void
    {
        $foundPet = $this->createExpiredFoundPet(5);

        // Invalid URL without signature
        $url = route('found-pet.renew', ['pet' => $foundPet->petable_id]);

        $response = $this->get($url);

        $response->assertStatus(403);
    }

    public function test_cannot_access_adopted_url_without_valid_signature(): void
    {
        $foundPet = $this->createExpiredFoundPet(5);

        // Invalid URL without signature
        $url = route('found-pet.adopted', ['pet' => $foundPet->petable_id]);

        $response = $this->get($url);

        $response->assertStatus(403);
    }

    public function test_reminder_tracking_reset_on_renewal(): void
    {
        $foundPet = $this->createExpiredFoundPet(5);

        // Mark reminder as sent
        $foundPet->update(['expiry_reminder_sent_at' => now()]);

        // Renew the post
        $url = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $foundPet->petable_id]
        );

        $this->get($url);

        $foundPet->refresh();
        $this->assertNull($foundPet->expiry_reminder_sent_at);
    }

    public function test_email_contains_correct_information(): void
    {
        $foundPet = $this->createExpiredFoundPet(5);

        Artisan::call(SendFoundPetExpiryReminders::class);

        Mail::assertSent(FoundPetExpiryReminder::class, function ($mail) use ($foundPet) {
            return $mail->post->id === $foundPet->id
                && $mail->contactName === 'Test User'
                && $mail->daysExpired === 5
                && str_contains($mail->renewUrl, "found-pet/{$foundPet->petable_id}/renew")
                && str_contains($mail->adoptedUrl, "found-pet/{$foundPet->petable_id}/adopted");
        });
    }

    public function test_processes_multiple_expired_posts(): void
    {
        $pet1 = $this->createExpiredFoundPet(5);
        $pet2 = $this->createExpiredFoundPet(10);

        Artisan::call(SendFoundPetExpiryReminders::class);

        Mail::assertSent(FoundPetExpiryReminder::class, 2);
    }

    public function test_renew_via_signed_url_verifies_unverified_email(): void
    {
        // Create user with unverified email
        $user = User::factory()->create([
            'email' => 'unverified@example.com',
            'email_verified_at' => null,
        ]);

        $foundPet = $this->createExpiredFoundPet(5, $user);

        $url = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $foundPet->petable_id]
        );

        $this->assertNull($user->email_verified_at);

        $response = $this->get($url);

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertInstanceOf(Carbon::class, $user->email_verified_at);
    }

    public function test_adopted_via_signed_url_verifies_unverified_email(): void
    {
        $user = User::factory()->create([
            'email' => 'unverified@example.com',
            'email_verified_at' => null,
        ]);

        $foundPet = $this->createExpiredFoundPet(5, $user);

        $url = URL::temporarySignedRoute(
            'found-pet.adopted',
            now()->addDays(30),
            ['pet' => $foundPet->petable_id]
        );

        $this->assertNull($user->email_verified_at);

        $response = $this->get($url);

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_renew_does_not_overwrite_existing_verification(): void
    {
        $verifiedAt = now()->subDays(30);

        $user = User::factory()->create([
            'email' => 'verified@example.com',
            'email_verified_at' => $verifiedAt,
        ]);

        $foundPet = $this->createExpiredFoundPet(5, $user);

        $url = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $foundPet->petable_id]
        );

        $response = $this->get($url);

        $user->refresh();
        // Should still have the original verification timestamp
        $this->assertEquals($verifiedAt->timestamp, $user->email_verified_at->timestamp);
    }

    public function test_renew_logs_email_verification_activity(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $foundPet = $this->createExpiredFoundPet(5, $user);

        $url = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $foundPet->petable_id]
        );

        $this->get($url);

        // Check activity log for verification
        $this->assertDatabaseHas('activity_log', [
            'causer_id' => $user->id,
            'causer_type' => User::class,
            'subject_id' => $user->id,
            'subject_type' => User::class,
        ]);

        $activity = Activity::where('causer_id', $user->id)
            ->where('subject_id', $user->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('info', $activity->properties['type']);
        $this->assertEquals('email_link_click', $activity->properties['verification_method']);
        $this->assertEquals('expiry_reminder_email', $activity->properties['verification_source']);
        $this->assertEquals('renew', $activity->properties['action_taken']);
        $this->assertEquals($foundPet->petable_id, $activity->properties['pet_id']);
    }

    public function test_renew_logs_email_response_activity(): void
    {
        $user = User::factory()->create();
        $foundPet = $this->createExpiredFoundPet(5, $user);
        $pet = $foundPet->petable;

        $url = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $pet->id]
        );

        $this->get($url);

        // Controller logs performedOn($pet) where $pet is the Pet model
        $activity = Activity::where('causer_id', $user->id)
            ->where('subject_id', $pet->id)
            ->where('subject_type', Pet::class)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('info', $activity->properties['type']);
        $this->assertEquals('expiry_reminder', $activity->properties['email_type']);
        $this->assertEquals('renew', $activity->properties['email_action']);
        $this->assertEquals($pet->id, $activity->properties['pet_id']);
        $this->assertEquals(5, $activity->properties['days_expired']);
    }

    public function test_adopted_logs_email_response_activity(): void
    {
        $user = User::factory()->create();
        $foundPet = $this->createExpiredFoundPet(10, $user);
        $pet = $foundPet->petable;

        $url = URL::temporarySignedRoute(
            'found-pet.adopted',
            now()->addDays(30),
            ['pet' => $pet->id]
        );

        $this->get($url);

        // Controller logs performedOn($pet) where $pet is the Pet model
        $activity = Activity::where('causer_id', $user->id)
            ->where('subject_id', $pet->id)
            ->where('subject_type', Pet::class)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('info', $activity->properties['type']);
        $this->assertEquals('expiry_reminder', $activity->properties['email_type']);
        $this->assertEquals('adopted', $activity->properties['email_action']);
        $this->assertEquals(10, $activity->properties['days_expired']);
    }

    public function test_handles_post_without_user_gracefully(): void
    {
        // Create post without user (edge case - orphan post)
        $foundPet = FoundPet::factory()->create([
            'user_id' => null,
            'contact_id' => $this->contact->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays(5),
            'token' => Str::random(32),
        ]);

        $url = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $foundPet->petable_id]
        );

        // Should not throw error, just skip verification
        $response = $this->get($url);

        // Should still redirect successfully
        $response->assertRedirect(route('pet.profile', $foundPet->petable_id));
    }

    protected function createExpiredFoundPet(int $daysAgo, ?User $user = null): FoundPet
    {
        return FoundPet::factory()->create([
            'user_id' => $user?->id ?? $this->user->id,
            'contact_id' => $this->contact->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays($daysAgo),
            'expiry_reminder_sent_at' => null,
            'token' => Str::random(32),
        ]);
    }

    protected function createActiveFoundPet(): FoundPet
    {
        return FoundPet::factory()->create([
            'user_id' => $this->user->id,
            'contact_id' => $this->contact->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
            'token' => Str::random(32),
        ]);
    }
}
