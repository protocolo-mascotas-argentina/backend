<?php

namespace Tests\Feature;

use App\Events\NewCommentCreated;
use App\Listeners\BroadcastCommentToChannel;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\BroadcastCommentPost;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(BroadcastCommentToChannel::class)]
#[CoversClass(BroadcastCommentPost::class)]
class BroadcastCommentToChannelTest extends TestCase
{
    use RefreshDatabase;

    private function makeCommentedPet(): array
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'name' => 'Firulais',
            'breed' => 'Caniche',
        ]);

        $user = User::factory()->create(['name' => 'Ana Comentadora']);
        $comment = $pet->commentAsUser($user, '¡Creo que la vi cerca del parque!');

        return [$pet, $comment];
    }

    public function test_broadcasts_new_comment_to_channel_when_configured(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.channel_chat_id' => '-100999']);

        [$pet, $comment] = $this->makeCommentedPet();

        (new BroadcastCommentToChannel)->handle(new NewCommentCreated($comment, $pet));

        Notification::assertSentOnDemand(
            BroadcastCommentPost::class,
            function (BroadcastCommentPost $notification, array $channels, object $notifiable): bool {
                return in_array('telegram', $channels)
                    && $notifiable->routes['telegram'] === '-100999';
            }
        );
    }

    public function test_does_not_broadcast_when_channel_not_configured(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.channel_chat_id' => null]);

        [$pet, $comment] = $this->makeCommentedPet();

        (new BroadcastCommentToChannel)->handle(new NewCommentCreated($comment, $pet));

        Notification::assertNothingSent();
    }

    public function test_caption_contains_comment_and_commenter_and_pet(): void
    {
        config(['services.telegram-bot-api.channel_topic_id' => 55]);

        [$pet, $comment] = $this->makeCommentedPet();

        $message = (new BroadcastCommentPost($comment, $pet))->toTelegram($pet);
        $payload = $message->toArray();
        $caption = $payload['text'] ?? '';

        $this->assertStringContainsString('Nuevo comentario', $caption);
        $this->assertStringContainsString('Firulais', $caption);
        $this->assertStringContainsString('Ana Comentadora', $caption);
        $this->assertStringContainsString('¡Creo que la vi cerca del parque!', $caption);

        $this->assertSame(55, $payload['message_thread_id'] ?? null);
    }
}
