<?php

namespace Tests\Feature\Inbox;

use App\Enums\NotificationType;
use App\Http\Controllers\InboxSafetyController;
use App\Listeners\NotifyModeratorsOfMessageReport;
use App\Models\User;
use App\Models\UserBlock;
use App\Notifications\InAppNotification;
use App\Services\Inbox\Inbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(InboxSafetyController::class)]
#[CoversClass(NotifyModeratorsOfMessageReport::class)]
class InboxSafetyControllerTest extends TestCase
{
    use BuildsInboxThreads;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_the_family_can_block_and_unblock_the_writer(): void
    {
        [$conversation, $owner, $finder] = $this->postThread();

        $this->actingAs($owner)->post(route('inbox.block', $conversation))->assertSessionHas('success');

        $this->assertTrue(UserBlock::between($owner, $finder));

        $this->flushSession();

        $this->actingAs($finder)
            ->get(route('inbox.show', $conversation))
            ->assertOk()
            ->assertSee('data-reply-blocker', false)
            ->assertDontSee('Bloqueaste')
            ->assertDontSee('Desbloquear');

        $this->actingAs($owner)->delete(route('inbox.unblock', $conversation))->assertSessionHas('success');

        $this->assertFalse(UserBlock::between($owner, $finder));
    }

    public function test_team_threads_have_nobody_to_block(): void
    {
        $member = User::factory()->create();
        $thread = app(Inbox::class)->teamThreadFor($member);

        $this->actingAs($member)->post(route('inbox.block', $thread))->assertNotFound();
    }

    public function test_a_recipient_can_report_and_moderators_hear_about_it(): void
    {
        $moderator = $this->moderator();
        [$conversation, $owner] = $this->postThread('Pasame plata y te la devuelvo.');
        $message = $conversation->messages->sole();

        $this->actingAs($owner)
            ->post(route('inbox.report', $message), ['reason' => 'Me pide plata'])
            ->assertRedirect(route('inbox.show', $conversation));

        $this->assertSame('Me pide plata', $message->reports()->sole()->reason);

        Notification::assertSentTo($moderator, InAppNotification::class, function (InAppNotification $notification) use ($moderator): bool {
            return $notification->toDatabase($moderator)['type'] === NotificationType::ModerationQueue->value;
        });
    }

    public function test_reporting_your_own_message_is_refused(): void
    {
        [$conversation, , $finder] = $this->postThread();

        $this->actingAs($finder)
            ->post(route('inbox.report', $conversation->messages->sole()))
            ->assertForbidden();
    }

    public function test_strangers_cannot_report(): void
    {
        [$conversation] = $this->postThread();

        $this->actingAs(User::factory()->create())
            ->post(route('inbox.report', $conversation->messages->sole()))
            ->assertForbidden();
    }
}
