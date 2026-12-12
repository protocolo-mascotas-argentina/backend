<?php

namespace Tests\Feature;

use App\Events\PetSupportAdded;
use App\Listeners\BroadcastSupportToChannel;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\BroadcastPetSupport;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(BroadcastSupportToChannel::class)]
#[CoversClass(BroadcastPetSupport::class)]
class BroadcastSupportToChannelTest extends TestCase
{
    use RefreshDatabase;

    private function makeActiveLostPet(): LostPet
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'name' => 'Rocco',
            'breed' => 'Labrador',
        ]);

        $location = Location::factory()->create(['zone' => 'Belgrano', 'city' => 'CABA', 'state' => 'Buenos Aires']);

        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'location_id' => $location->id,
        ]);
    }

    public function test_supporting_a_post_dispatches_event(): void
    {
        Event::fake([PetSupportAdded::class]);

        $post = $this->makeActiveLostPet();
        $supporter = User::factory()->create();

        $this->actingAs($supporter)
            ->postJson(route('pet.support.toggle'), [
                'post_type' => 'lost',
                'post_id' => $post->id,
                'message' => 'Ojalá aparezca pronto',
            ])->assertOk();

        Event::assertDispatched(PetSupportAdded::class, function (PetSupportAdded $e) use ($post, $supporter): bool {
            return $e->post->is($post)
                && $e->supporter->is($supporter)
                && $e->supportsCount === 1
                && $e->message === 'Ojalá aparezca pronto';
        });
    }

    public function test_removing_support_does_not_dispatch_event(): void
    {
        $post = $this->makeActiveLostPet();
        $supporter = User::factory()->create();
        $supporter->toggleSupport($post); // now supporting
        $post->update(['supports_count' => 1]);

        Event::fake([PetSupportAdded::class]);

        $this->actingAs($supporter)
            ->postJson(route('pet.support.toggle'), [
                'post_type' => 'lost',
                'post_id' => $post->id,
            ])->assertOk();

        Event::assertNotDispatched(PetSupportAdded::class);
    }

    public function test_listener_routes_notification_to_channel(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.channel_chat_id' => '-100999']);

        $post = $this->makeActiveLostPet();
        $supporter = User::factory()->create(['name' => 'Juan Pérez']);

        (new BroadcastSupportToChannel)->handle(
            new PetSupportAdded($post, $supporter, 3, 'Fuerza')
        );

        Notification::assertSentOnDemand(
            BroadcastPetSupport::class,
            fn ($n, array $channels, object $notifiable): bool => $notifiable->routes['telegram'] === '-100999'
        );
    }

    public function test_listener_skips_when_channel_not_configured(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.channel_chat_id' => null]);

        $post = $this->makeActiveLostPet();
        $supporter = User::factory()->create();

        (new BroadcastSupportToChannel)->handle(
            new PetSupportAdded($post, $supporter, 1, null)
        );

        Notification::assertNothingSent();
    }

    public function test_caption_shows_first_name_and_pet_without_pii(): void
    {
        config(['services.telegram-bot-api.channel_topic_id' => 2]);

        $post = $this->makeActiveLostPet();
        $supporter = User::factory()->create(['name' => 'Juan Pérez']);

        $message = (new BroadcastPetSupport($post, $supporter, 5, 'Comparto'))->toTelegram($post);
        $payload = $message->toArray();
        $caption = $payload['caption'] ?? $payload['text'] ?? '';

        $this->assertStringContainsString('apoyo solidario', $caption);
        $this->assertStringContainsString('Juan', $caption);
        $this->assertStringNotContainsString('Pérez', $caption);
        $this->assertStringContainsString('Rocco', $caption);
        $this->assertStringContainsString('5 personas', $caption);
        $this->assertSame(2, $payload['message_thread_id'] ?? null);
    }
}
