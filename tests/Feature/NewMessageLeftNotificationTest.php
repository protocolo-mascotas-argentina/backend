<?php

namespace Tests\Feature;

use App\Models\LostPet;
use App\Models\Message;
use App\Notifications\NewMessageLeft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(NewMessageLeft::class)]
class NewMessageLeftNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_telegram_message_includes_target_post_mmn(): void
    {
        $lostPet = LostPet::factory()->create();
        $message = Message::factory()->make();
        $message->messageable()->associate($lostPet);
        $message->save();

        $payload = (new NewMessageLeft($message))->toTelegram(new \stdClass);

        $this->assertStringContainsString("*MMN:* {$lostPet->petable->id}", $payload->getPayloadValue('text'));
    }

    public function test_telegram_message_links_to_pet_admin_when_mmn_present(): void
    {
        $lostPet = LostPet::factory()->create();
        $message = Message::factory()->make();
        $message->messageable()->associate($lostPet);
        $message->save();

        $payload = (new NewMessageLeft($message))->toTelegram(new \stdClass);

        $replyMarkup = json_decode($payload->getPayloadValue('reply_markup'), true);

        $this->assertSame(
            route('admin.pets.edit', $lostPet->petable->id),
            $replyMarkup['inline_keyboard'][0][0]['url']
        );
    }
}
