<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Channels\PlainTextTelegramNotification;
use App\Notifications\Channels\SafeTelegramChannel;
use App\Notifications\NewUserRegistered;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\Telegram\TelegramChannel;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

#[CoversClass(SafeTelegramChannel::class)]
#[CoversClass(PlainTextTelegramNotification::class)]
class SafeTelegramChannelTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{request: RequestInterface}> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram-bot-api.token' => 'test-token']);
    }

    public function test_the_telegram_channel_resolves_to_the_safe_channel(): void
    {
        $this->assertInstanceOf(SafeTelegramChannel::class, app(TelegramChannel::class));
    }

    public function test_a_markdown_rejection_is_resent_as_plain_text(): void
    {
        $this->fakeTelegram([
            $this->parseEntitiesError(),
            new Response(200, [], '{"ok":true,"result":{"message_id":1}}'),
        ]);

        $this->notifyNewUser();

        $this->assertCount(2, $this->sent);
        $this->assertSame('Markdown', $this->payload(0)['parse_mode']);
        $this->assertArrayNotHasKey('parse_mode', $this->payload(1));
        $this->assertSame($this->payload(0)['text'], $this->payload(1)['text']);
    }

    public function test_other_failures_are_reported_without_breaking_the_caller(): void
    {
        $this->fakeTelegram([new Response(500, [], '{"ok":false,"description":"Internal Server Error"}')]);

        $this->notifyNewUser();

        $this->assertCount(1, $this->sent);
    }

    public function test_a_failing_plain_text_retry_does_not_break_the_caller(): void
    {
        $this->fakeTelegram([$this->parseEntitiesError(), new Response(403, [], '{"ok":false,"description":"Forbidden"}')]);

        $this->notifyNewUser();

        $this->assertCount(2, $this->sent);
    }

    public function test_a_message_telegram_accepts_is_sent_once(): void
    {
        $this->fakeTelegram([new Response(200, [], '{"ok":true,"result":{"message_id":1}}')]);

        $this->notifyNewUser();

        $this->assertCount(1, $this->sent);
        $this->assertSame('Markdown', $this->payload(0)['parse_mode']);
    }

    /**
     * @param  array<int, Response>  $responses
     */
    private function fakeTelegram(array $responses): void
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        $this->app->instance(HttpClient::class, new HttpClient(['handler' => $stack]));
    }

    private function parseEntitiesError(): Response
    {
        return new Response(400, [], json_encode([
            'ok' => false,
            'error_code' => 400,
            'description' => "Bad Request: can't parse entities: Can't find end of the entity starting at byte offset 89",
        ]));
    }

    private function notifyNewUser(): void
    {
        Notification::route('telegram', '12345')->notify(new NewUserRegistered(User::factory()->create()));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(int $index): array
    {
        parse_str((string) $this->sent[$index]['request']->getBody(), $payload);

        return $payload;
    }
}
