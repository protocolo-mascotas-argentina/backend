<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\RenewPostController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(RenewPostController::class)]
class FoundPetRenewalIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_complete_renewal_flow_from_email_link(): void
    {
        // 1. Create test data
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);

        $contact = Contact::factory()->create();
        $location = Location::factory()->create();
        $pet = Pet::factory()->create(['name' => 'Luna Test']);

        $foundPet = FoundPet::factory()->create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays(5), // Expired 5 days ago
            'expiry_reminder_sent_at' => now()->subDays(1),
            'heartbeats' => 0,
        ]);

        // 2. Generate signed renewal URL (like in the email)
        $renewUrl = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $pet->id]
        );

        // 3. User clicks the link from email
        $response = $this->get($renewUrl);

        // 4. Should redirect to pet profile with success message
        $response->assertRedirect(route('pet.profile', $pet->id));
        $response->assertSessionHas('success', 'Tu publicación ha sido renovada exitosamente por 15 días más. Vence el '.now()->addDays(15)->format('d/m/Y').'.');

        // 5. Verify database changes
        $foundPet->refresh();

        $this->assertEquals(PostStatus::ACTIVE->value, $foundPet->status);
        $this->assertNotNull($foundPet->expires_at);
        $this->assertTrue($foundPet->expires_at->isFuture(), 'Expiry date should be in the future');
        $this->assertEqualsWithDelta(15, now()->diffInDays($foundPet->expires_at, false), 0.1, 'Should be renewed for 15 days');
        $this->assertEquals(1, $foundPet->heartbeats, 'Heartbeats should be incremented');
        $this->assertNull($foundPet->expiry_reminder_sent_at, 'Reminder timestamp should be reset');
    }

    public function test_renewal_fails_with_invalid_signature(): void
    {
        $pet = Pet::factory()->create();
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'expires_at' => now()->subDays(5),
        ]);

        // Try to access without valid signature
        $response = $this->get(route('found-pet.renew', ['pet' => $pet->id]));

        $response->assertStatus(403);
    }

    public function test_adopted_flow_from_email_link(): void
    {
        // Create test data
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();
        $pet = Pet::factory()->create();

        $foundPet = FoundPet::factory()->create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays(5),
        ]);

        // Generate signed adopted URL
        $adoptedUrl = URL::temporarySignedRoute(
            'found-pet.adopted',
            now()->addDays(30),
            ['pet' => $pet->id]
        );

        // User clicks the link
        $response = $this->get($adoptedUrl);

        // Should redirect with success
        $response->assertRedirect(route('pet.profile', $pet->id));
        $response->assertSessionHas('success', 'Marcaste la mascota como adoptada.');

        // Verify status changed
        $foundPet->refresh();
        $this->assertEquals(PostStatus::ADOPTED->value, $foundPet->status);
    }

    protected function info(string $message): void
    {
        fwrite(STDERR, $message.PHP_EOL);
    }
}
