<?php

namespace Tests\Feature\Inbox;

use App\Enums\NotificationType;
use App\Listeners\EmailInboxRecipients;
use App\Listeners\NotifyNewMessageLeft;
use App\Mail\InboxMessageReceived;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Notifications\NewMessageLeft;
use App\Services\Inbox\Inbox;
use App\View\Components\Inbox\Envelope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(EmailInboxRecipients::class)]
#[CoversClass(NotifyNewMessageLeft::class)]
#[CoversClass(InboxMessageReceived::class)]
#[CoversClass(Envelope::class)]
class InboxNotificationsTest extends TestCase
{
    use BuildsInboxThreads;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Notification::fake();
    }

    public function test_the_family_gets_one_email_per_unread_burst(): void
    {
        [$conversation, $owner, $finder] = $this->postThread();
        $inbox = app(Inbox::class);

        $inbox->send($conversation, $finder, 'Y otra cosa.');
        $inbox->send($conversation, $finder, 'Y otra más.');

        Mail::assertSent(InboxMessageReceived::class, 1);
        Mail::assertSent(InboxMessageReceived::class, fn (InboxMessageReceived $mail): bool => $mail->hasTo($owner->email));

        $inbox->markRead($conversation, $owner);
        $inbox->send($conversation, $finder, 'Ahora la veo de nuevo.');

        Mail::assertSent(InboxMessageReceived::class, 2);
    }

    public function test_the_email_never_carries_the_message_itself(): void
    {
        [$conversation, $owner] = $this->postThread('Mi alias secreto es perro.feliz');

        $html = (new InboxMessageReceived($conversation, $owner))->render();

        $this->assertStringNotContainsString('perro.feliz', $html);
        $this->assertStringContainsString('Marta', $html);
        $this->assertStringContainsString(route('inbox.show', $conversation), $html);
    }

    public function test_members_who_disabled_message_emails_get_none(): void
    {
        $owner = User::factory()->create();
        NotificationPreference::factory()->disabled()->create(['user_id' => $owner->id, 'type' => NotificationType::PostMessage]);

        app(Inbox::class)->startAbout(User::factory()->create(), $this->lostPost($owner), 'La vi.');

        Mail::assertNothingSent();
    }

    public function test_a_team_line_emails_the_member(): void
    {
        $member = User::factory()->create();

        app(Inbox::class)->send(app(Inbox::class)->teamThreadFor($member), $this->moderator(), 'Hola', asStaff: true);

        Mail::assertSent(InboxMessageReceived::class, fn (InboxMessageReceived $mail): bool => $mail->hasTo($member->email)
            && str_contains($mail->envelope()->subject, 'El equipo de Misión Mascota'));
    }

    public function test_messages_no_longer_reach_the_bell(): void
    {
        [, $owner] = $this->postThread();

        Notification::assertNotSentTo($owner, InAppNotification::class);
    }

    public function test_telegram_hears_only_about_new_threads(): void
    {
        [$conversation, $owner] = $this->postThread();
        app(Inbox::class)->send($conversation, $owner, 'Gracias');

        Notification::assertSentOnDemandTimes(NewMessageLeft::class, 1);
    }

    public function test_the_envelope_shows_the_unread_thread_count(): void
    {
        [, $owner] = $this->postThread();

        $this->actingAs($owner)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('data-inbox-envelope', false)
            ->assertSee('Mensajes, 1 sin leer');
    }

    public function test_the_bell_feed_carries_the_unread_thread_count(): void
    {
        [, $owner] = $this->postThread();

        $this->actingAs($owner)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread_threads', 1);
    }
}
