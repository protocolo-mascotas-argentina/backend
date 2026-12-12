<?php

namespace Tests\Feature;

use App\Listeners\BlockSuppressedRecipients;
use App\Mail\WelcomeEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

#[CoversClass(BlockSuppressedRecipients::class)]
class BlockSuppressedRecipientsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.default' => 'array',
            'mail.blocked_recipients' => ['info@misionmascota.org'],
        ]);
    }

    public function test_it_cancels_messages_addressed_to_a_blocked_recipient(): void
    {
        $user = User::factory()->create(['email' => 'info@misionmascota.org']);

        Mail::to($user->email)->send(new WelcomeEmail($user));

        $this->assertCount(0, $this->sentMessages());
    }

    public function test_it_matches_blocked_recipients_regardless_of_case(): void
    {
        $user = User::factory()->create(['email' => 'INFO@MisionMascota.org']);

        Mail::to($user->email)->send(new WelcomeEmail($user));

        $this->assertCount(0, $this->sentMessages());
    }

    public function test_it_cancels_messages_when_the_blocked_address_is_only_in_bcc(): void
    {
        $user = User::factory()->create(['email' => 'someone@example.com']);

        Mail::to($user->email)
            ->bcc('info@misionmascota.org')
            ->send(new WelcomeEmail($user));

        $this->assertCount(0, $this->sentMessages());
    }

    public function test_it_sends_messages_to_other_recipients(): void
    {
        $user = User::factory()->create(['email' => 'someone@example.com']);

        Mail::to($user->email)->send(new WelcomeEmail($user));

        $this->assertCount(1, $this->sentMessages());
    }

    public function test_it_sends_everything_when_no_recipient_is_blocked_by_config(): void
    {
        config(['mail.blocked_recipients' => []]);

        $user = User::factory()->create(['email' => 'info@misionmascota.org']);

        Mail::to($user->email)->send(new WelcomeEmail($user));

        $this->assertCount(1, $this->sentMessages());
    }

    /**
     * @return Collection<int, RawMessage>
     */
    protected function sentMessages(): Collection
    {
        /** @var ArrayTransport $transport */
        $transport = Mail::mailer('array')->getSymfonyTransport();

        return $transport->messages();
    }
}
