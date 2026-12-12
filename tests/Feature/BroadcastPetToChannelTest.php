<?php

namespace Tests\Feature;

use App\Events\PetBroadcastReady;
use App\Listeners\BroadcastPetToChannel;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Notifications\BroadcastPetPost;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(BroadcastPetToChannel::class)]
#[CoversClass(BroadcastPetPost::class)]
class BroadcastPetToChannelTest extends TestCase
{
    use RefreshDatabase;

    private function makeLostPet(): LostPet
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'name' => 'Firulais',
            'breed' => 'Caniche',
        ]);

        $location = Location::factory()->create([
            'zone' => 'Palermo',
            'city' => 'CABA',
            'state' => 'Buenos Aires',
        ]);

        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'location_id' => $location->id,
        ]);
    }

    public function test_broadcasts_new_post_to_channel_when_configured(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.channel_chat_id' => '-100999']);

        $post = $this->makeLostPet();

        app(BroadcastPetToChannel::class)->handle(new PetBroadcastReady($post));

        Notification::assertSentOnDemand(
            BroadcastPetPost::class,
            function (BroadcastPetPost $notification, array $channels, object $notifiable): bool {
                return in_array('telegram', $channels)
                    && $notifiable->routes['telegram'] === '-100999';
            }
        );
    }

    public function test_does_not_broadcast_when_channel_not_configured(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.channel_chat_id' => null]);

        $post = $this->makeLostPet();

        app(BroadcastPetToChannel::class)->handle(new PetBroadcastReady($post));

        Notification::assertNothingSent();
    }

    public function test_caption_is_pii_free_and_contains_public_fields(): void
    {
        config(['services.telegram-bot-api.channel_topic_id' => 55]);

        $post = $this->makeLostPet();
        $post->contact()->associate(Contact::factory()->create([
            'mobile' => '1122334455',
            'email' => 'dueno@example.com',
        ]))->save();

        $message = (new BroadcastPetPost($post->fresh()))->toTelegram($post);
        $payload = $message->toArray();
        $caption = $payload['caption'] ?? $payload['text'] ?? '';

        $this->assertStringContainsString('Mascota perdida', $caption);
        $this->assertStringContainsString('Firulais', $caption);
        $this->assertStringContainsString('Palermo', $caption);

        $this->assertStringNotContainsString('1122334455', $caption);
        $this->assertStringNotContainsString('dueno@example.com', $caption);

        $this->assertSame(55, $payload['message_thread_id'] ?? null);
    }
}
