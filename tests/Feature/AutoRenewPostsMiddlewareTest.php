<?php

namespace Tests\Feature;

use App\Http\Middleware\AutoRenewPosts;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\PostRenewedNotification;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(AutoRenewPosts::class)]
class AutoRenewPostsMiddlewareTest extends TestCase
{
    use DatabaseTransactions;

    private function createLostPetForUser(User $user, array $overrides = []): LostPet
    {
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();
        $pet = Pet::factory()->create(['name' => 'TestPet']);

        return LostPet::factory()->create(array_merge([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Firulais',
        ], $overrides));
    }

    private function createFoundPetForUser(User $user, array $overrides = []): FoundPet
    {
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();
        $pet = Pet::factory()->create(['name' => 'TestPet']);

        return FoundPet::factory()->create(array_merge([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'pet_name' => 'Manchas',
        ], $overrides));
    }

    public function test_auto_renews_lost_pet_expiring_soon(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(2),
            'auto_renewed_at' => null,
        ]);

        $originalExpiresAt = $lostPet->expires_at->copy();

        $this->actingAs($user)->get('/');

        $lostPet->refresh();

        $this->assertEquals(PostStatus::ACTIVE->value, $lostPet->status);
        $this->assertTrue($lostPet->expires_at->gt($originalExpiresAt));
        $this->assertNotNull($lostPet->auto_renewed_at);
    }

    public function test_auto_renews_found_pet_expiring_soon(): void
    {
        $user = User::factory()->create();
        $foundPet = $this->createFoundPetForUser($user, [
            'expires_at' => now()->addDays(1),
            'auto_renewed_at' => null,
        ]);

        $originalExpiresAt = $foundPet->expires_at->copy();

        $this->actingAs($user)->get('/');

        $foundPet->refresh();

        $this->assertEquals(PostStatus::ACTIVE->value, $foundPet->status);
        $this->assertTrue($foundPet->expires_at->gt($originalExpiresAt));
        $this->assertNotNull($foundPet->auto_renewed_at);
    }

    public function test_auto_renews_recently_expired_post(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->subDays(2),
            'auto_renewed_at' => null,
        ]);

        $this->actingAs($user)->get('/');

        $lostPet->refresh();

        $this->assertEquals(PostStatus::ACTIVE->value, $lostPet->status);
        $this->assertTrue($lostPet->expires_at->isFuture());
        $this->assertNotNull($lostPet->auto_renewed_at);
    }

    public function test_does_not_auto_renew_post_not_close_to_expiry(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(10),
            'auto_renewed_at' => null,
        ]);

        $originalExpiresAt = $lostPet->expires_at->copy();

        $this->actingAs($user)->get('/');

        $lostPet->refresh();

        $this->assertEquals($originalExpiresAt->format('Y-m-d'), $lostPet->expires_at->format('Y-m-d'));
        $this->assertNull($lostPet->auto_renewed_at);
    }

    public function test_does_not_auto_renew_post_expired_too_long(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->subDays(5),
            'auto_renewed_at' => null,
        ]);

        $originalExpiresAt = $lostPet->expires_at->copy();

        $this->actingAs($user)->get('/');

        $lostPet->refresh();

        $this->assertEquals($originalExpiresAt->format('Y-m-d'), $lostPet->expires_at->format('Y-m-d'));
        $this->assertNull($lostPet->auto_renewed_at);
    }

    public function test_debounce_prevents_renewal_within_24_hours(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(2),
            'auto_renewed_at' => now()->subHours(12),
        ]);

        $originalExpiresAt = $lostPet->expires_at->copy();
        $originalAutoRenewedAt = $lostPet->auto_renewed_at->copy();

        $this->actingAs($user)->get('/');

        $lostPet->refresh();

        $this->assertEquals($originalExpiresAt->format('Y-m-d'), $lostPet->expires_at->format('Y-m-d'));
        $this->assertEquals(
            $originalAutoRenewedAt->format('Y-m-d H:i:s'),
            $lostPet->auto_renewed_at->format('Y-m-d H:i:s')
        );
    }

    public function test_allows_renewal_after_24_hours_debounce(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(2),
            'auto_renewed_at' => now()->subHours(25),
        ]);

        $originalExpiresAt = $lostPet->expires_at->copy();

        $this->actingAs($user)->get('/');

        $lostPet->refresh();

        $this->assertTrue($lostPet->expires_at->gt($originalExpiresAt));
        $this->assertTrue($lostPet->auto_renewed_at->gt(now()->subMinute()));
    }

    public function test_does_not_auto_renew_post_requiring_paid_reactivation(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->subDays(4),
            'auto_renewed_at' => null,
        ]);

        $this->assertTrue($lostPet->requiresPaidReactivation());

        $originalExpiresAt = $lostPet->expires_at->copy();

        $this->actingAs($user)->get('/');

        $lostPet->refresh();

        $this->assertEquals($originalExpiresAt->format('Y-m-d'), $lostPet->expires_at->format('Y-m-d'));
        $this->assertNull($lostPet->auto_renewed_at);
    }

    public function test_does_not_auto_renew_non_active_posts(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(2),
            'auto_renewed_at' => null,
            'status' => PostStatus::REUNITED->value,
        ]);

        $originalExpiresAt = $lostPet->expires_at->copy();

        $this->actingAs($user)->get('/');

        $lostPet->refresh();

        $this->assertEquals($originalExpiresAt->format('Y-m-d'), $lostPet->expires_at->format('Y-m-d'));
        $this->assertNull($lostPet->auto_renewed_at);
    }

    public function test_flashes_notification_message_on_auto_renewal(): void
    {
        $user = User::factory()->create();
        $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(2),
            'auto_renewed_at' => null,
            'pet_name' => 'Firulais',
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertSessionHas('auto_renewal_success');
        $this->assertStringContainsString('Firulais', session('auto_renewal_success'));
        $this->assertStringContainsString('renovada automáticamente', session('auto_renewal_success'));
    }

    public function test_flashes_plural_message_for_multiple_renewals(): void
    {
        $user = User::factory()->create();
        $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(2),
            'auto_renewed_at' => null,
            'pet_name' => 'Firulais',
        ]);
        $this->createFoundPetForUser($user, [
            'expires_at' => now()->addDays(1),
            'auto_renewed_at' => null,
            'pet_name' => 'Manchas',
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertSessionHas('auto_renewal_success');
        $message = session('auto_renewal_success');
        $this->assertStringContainsString('Firulais', $message);
        $this->assertStringContainsString('Manchas', $message);
        $this->assertStringContainsString('fueron renovadas', $message);
    }

    public function test_sends_single_telegram_notification_for_multiple_renewals(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(2),
            'auto_renewed_at' => null,
            'pet_name' => 'Firulais',
        ]);
        $this->createFoundPetForUser($user, [
            'expires_at' => now()->addDays(1),
            'auto_renewed_at' => null,
            'pet_name' => 'Manchas',
        ]);

        $this->actingAs($user)->get('/');

        Notification::assertSentOnDemandTimes(PostRenewedNotification::class, 1);
        Notification::assertSentOnDemand(PostRenewedNotification::class, function ($notification) {
            return count($notification->posts) === 2;
        });
    }

    public function test_does_not_flash_message_when_no_renewals(): void
    {
        $user = User::factory()->create();
        $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(10),
            'auto_renewed_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertSessionMissing('auto_renewal_success');
    }

    public function test_does_not_run_for_guest_users(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(2),
            'auto_renewed_at' => null,
        ]);

        $originalExpiresAt = $lostPet->expires_at->copy();

        $this->get('/');

        $lostPet->refresh();

        $this->assertEquals($originalExpiresAt->format('Y-m-d'), $lostPet->expires_at->format('Y-m-d'));
        $this->assertNull($lostPet->auto_renewed_at);
    }

    public function test_increments_heartbeats_on_auto_renewal(): void
    {
        $user = User::factory()->create();
        $lostPet = $this->createLostPetForUser($user, [
            'expires_at' => now()->addDays(2),
            'auto_renewed_at' => null,
            'heartbeats' => 5,
        ]);

        $this->actingAs($user)->get('/');

        $lostPet->refresh();

        $this->assertEquals(6, $lostPet->heartbeats);
    }
}
