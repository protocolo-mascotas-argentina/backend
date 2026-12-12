<?php

namespace Tests\Feature;

use App\Events\PetReunited;
use App\Listeners\BroadcastReunionToChannel;
use App\Listeners\NotifyReunion;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Notifications\BroadcastReunion;
use App\Notifications\PetReunitedNotification;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(NotifyReunion::class)]
#[CoversClass(BroadcastReunionToChannel::class)]
#[CoversClass(BroadcastReunion::class)]
#[CoversClass(PetReunitedNotification::class)]
class ReunionNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeEvent(): PetReunited
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $lostPet = LostPet::factory()->create([
            'token' => date('Ymd').'-LD-'.Str::random(20),
            'status' => PostStatus::REUNITED->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $reunitedPet = ReunitedPet::create([
            'token' => date('Ymd').'-RP-'.Str::random(20),
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'pet_name' => 'Firulais',
            'reunited_at' => now(),
            'reported_at' => now(),
            'story' => 'Volvió a casa',
        ]);

        return new PetReunited($reunitedPet, $pet, $user, [$lostPet]);
    }

    public function test_admin_reunion_notification_sent_to_admin_chat(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => '123456']);

        (new NotifyReunion)->handle($this->makeEvent());

        Notification::assertSentOnDemand(
            PetReunitedNotification::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['telegram'] === '123456'
        );
    }

    public function test_admin_notification_skipped_without_chat_id(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => null]);

        (new NotifyReunion)->handle($this->makeEvent());

        Notification::assertNothingSent();
    }

    public function test_community_reunion_broadcast_sent_to_channel(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.channel_chat_id' => '-100999']);

        (new BroadcastReunionToChannel)->handle($this->makeEvent());

        Notification::assertSentOnDemand(
            BroadcastReunion::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['telegram'] === '-100999'
        );
    }

    public function test_community_broadcast_skipped_without_channel_chat_id(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.channel_chat_id' => null]);

        (new BroadcastReunionToChannel)->handle($this->makeEvent());

        Notification::assertNothingSent();
    }

    public function test_community_broadcast_caption_excludes_sensitive_details(): void
    {
        $event = $this->makeEvent();
        $notification = new BroadcastReunion($event->reunitedPet, $event->pet, $event->posts);

        $message = $notification->toTelegram(new \stdClass);
        $payload = $message->toArray();
        $content = $payload['text'] ?? $payload['caption'] ?? '';

        $this->assertStringContainsString('Firulais', $content);
        $this->assertStringContainsString('Reencuentro', $content);
        $this->assertStringNotContainsString('Volvió a casa', $content);
    }
}
