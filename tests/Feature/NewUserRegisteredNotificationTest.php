<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\NewUserRegistered;
use App\Utils\Telegram\TelegramMarkdown;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(NewUserRegistered::class)]
#[CoversClass(TelegramMarkdown::class)]
class NewUserRegisteredNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_and_email_markdown_characters_are_escaped(): void
    {
        $user = User::factory()->create([
            'name' => 'Ana *Star* [x]',
            'email' => 'juan_perez@example.com',
        ]);

        $text = (new NewUserRegistered($user))->toTelegram(new \stdClass)->getPayloadValue('text');

        $this->assertStringContainsString('*Nombre:* Ana \*Star\* \[x]', $text);
        $this->assertStringContainsString('*Email:* juan\_perez@example.com', $text);
    }

    public function test_plain_values_are_left_untouched(): void
    {
        $this->assertSame('Ana Pérez (a.b-c@d.com)', TelegramMarkdown::escape('Ana Pérez (a.b-c@d.com)'));
        $this->assertSame('a\`b', TelegramMarkdown::escape('a`b'));
        $this->assertSame('', TelegramMarkdown::escape(null));
    }

    public function test_bold_drops_asterisks_it_cannot_escape(): void
    {
        $this->assertSame('*Toby_2*', TelegramMarkdown::bold('*Toby_2*'));
        $this->assertSame('**', TelegramMarkdown::bold(null));
    }
}
