<?php

namespace Tests\Feature\Inbox;

use App\Enums\ConversationKind;
use App\Enums\ReputationLevel;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\Inbox\Inbox;
use App\Services\Reputation\ReputationGate;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(Inbox::class)]
class InboxTest extends TestCase
{
    use BuildsInboxThreads;
    use RefreshDatabase;

    private Inbox $inbox;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->inbox = app(Inbox::class);
    }

    public function test_starting_a_thread_seats_the_writer_and_the_family(): void
    {
        [$conversation, $owner, $finder] = $this->postThread();

        $this->assertSame(ConversationKind::Post, $conversation->kind);
        $this->assertSame($finder->id, $conversation->starter_id);
        $this->assertEqualsCanonicalizing([$owner->id, $finder->id], $conversation->participants->pluck('user_id')->all());

        $message = $conversation->messages->sole();
        $this->assertSame($finder->id, $message->user_id);
        $this->assertTrue($message->messageable->is($conversation->post()));
    }

    public function test_writing_again_about_the_same_post_reuses_the_thread(): void
    {
        [$conversation, , $finder] = $this->postThread();

        $again = $this->inbox->startAbout($finder, $conversation->post(), 'Otra cosa más.');

        $this->assertTrue($again->is($conversation));
        $this->assertSame(1, Conversation::query()->count());
        $this->assertSame(2, $conversation->messages()->count());
    }

    public function test_unread_counts_threads_not_messages_and_ignores_own_lines(): void
    {
        [$conversation, $owner, $finder] = $this->postThread();
        $this->inbox->send($conversation, $finder, 'Y también la vi ayer.');

        $this->assertSame(1, $this->inbox->unreadThreadCount($owner));
        $this->assertSame(0, $this->inbox->unreadThreadCount($finder));

        $this->inbox->markRead($conversation, $owner);

        $this->assertSame(0, $this->inbox->unreadThreadCount($owner));
    }

    public function test_replying_marks_the_thread_read_for_the_author(): void
    {
        [$conversation, $owner, $finder] = $this->postThread();

        $this->inbox->send($conversation->fresh(), $owner, 'Gracias, ¿dónde exactamente?');

        $this->assertSame(0, $this->inbox->unreadThreadCount($owner));
        $this->assertSame(1, $this->inbox->unreadThreadCount($finder));
    }

    public function test_a_new_line_brings_an_archived_thread_back_to_the_inbox(): void
    {
        [$conversation, $owner, $finder] = $this->postThread();
        $this->inbox->setArchived($conversation, $owner, true);
        $this->inbox->setArchived($conversation, $finder, true);

        $this->inbox->send($conversation->fresh(), $finder, '¿Pudiste verla?');

        $this->assertNull($conversation->participantFor($owner)?->fresh()->archived_at);
        $this->assertNull($conversation->participantFor($finder)?->fresh()->archived_at, 'Writing un-archives your own seat too.');
    }

    public function test_the_owner_cannot_open_a_thread_about_their_own_post(): void
    {
        $owner = User::factory()->create();

        $this->assertSame('Esta publicación es tuya.', $this->inbox->startBlocker($owner, $this->lostPost($owner)));
    }

    public function test_closed_posts_refuse_new_threads_but_keep_open_ones_repliable(): void
    {
        [$conversation, $owner, $finder] = $this->postThread();
        $conversation->post()->update(['status' => PostStatus::REUNITED->value]);

        $stranger = User::factory()->create();

        $this->assertNotNull($this->inbox->startBlocker($stranger, $conversation->post()->fresh()));
        $this->assertNull($this->inbox->replyBlocker($conversation->fresh(), $finder));
    }

    public function test_restricted_accounts_cannot_open_new_threads(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $restricted = User::factory()->create(['reputation_level' => ReputationLevel::Restricted]);

        $this->assertSame(ReputationGate::BLOCKED_MESSAGE, $this->inbox->startBlocker($restricted, $post));
        $this->assertNull($this->inbox->startBlocker(User::factory()->create(['reputation_level' => ReputationLevel::Bronze]), $post));
    }

    public function test_expired_posts_still_accept_new_threads(): void
    {
        $post = $this->lostPost(User::factory()->create(), ['status' => PostStatus::EXPIRED->value]);

        $this->assertNull($this->inbox->startBlocker(User::factory()->create(), $post));
    }

    public function test_blocking_closes_the_thread_both_ways_and_stops_new_ones(): void
    {
        [$conversation, $owner, $finder] = $this->postThread();

        $this->inbox->block($owner, $finder);

        $this->assertNotNull($this->inbox->replyBlocker($conversation->fresh(), $finder));
        $this->assertNotNull($this->inbox->replyBlocker($conversation->fresh(), $owner));
        $this->assertNotNull($this->inbox->startBlocker($finder, $conversation->post()));

        $this->inbox->unblock($owner, $finder);

        $this->assertNull($this->inbox->replyBlocker($conversation->fresh(), $finder));
    }

    public function test_a_deleted_post_leaves_its_threads_read_only(): void
    {
        [$conversation, , $finder] = $this->postThread();

        $conversation->pet()->delete();

        $this->assertNotNull($this->inbox->replyBlocker($conversation->fresh(), $finder));
    }

    public function test_legacy_threads_never_accept_replies(): void
    {
        $owner = User::factory()->create();
        $conversation = $this->legacyThread($this->lostPost($owner));

        $this->assertNotNull($this->inbox->replyBlocker($conversation, $owner));
    }

    public function test_only_moderators_answer_as_the_team_and_only_in_team_threads(): void
    {
        [$postThread, $owner] = $this->postThread();
        $moderator = $this->moderator();
        $teamThread = $this->inbox->teamThreadFor($owner);

        $this->assertNull($this->inbox->replyBlocker($teamThread, $moderator, asStaff: true));
        $this->assertNotNull($this->inbox->replyBlocker($teamThread, $owner, asStaff: true));
        $this->assertNotNull($this->inbox->replyBlocker($postThread, $moderator, asStaff: true));
        $this->assertNotNull($this->inbox->replyBlocker($postThread, $moderator), 'Moderators have no seat in member threads.');
    }

    public function test_a_member_has_a_single_team_thread(): void
    {
        $member = User::factory()->create();

        $this->assertTrue($this->inbox->teamThreadFor($member)->is($this->inbox->teamThreadFor($member)));
    }

    public function test_a_team_line_counts_as_unread_for_the_member_and_read_for_the_team(): void
    {
        $member = User::factory()->create();
        $thread = $this->inbox->teamThreadFor($member);

        $this->inbox->send($thread, $this->moderator(), 'Hola, ¿cómo va la búsqueda?', asStaff: true);

        $this->assertSame(1, $this->inbox->unreadThreadCount($member));
        $this->assertFalse($thread->fresh()->isUnreadForStaff());

        $this->inbox->send($thread->fresh(), $member, 'Bien, gracias.');

        $this->assertTrue($thread->fresh()->isUnreadForStaff());
    }

    public function test_threads_about_posts_claimed_later_reach_the_new_owner(): void
    {
        $finder = User::factory()->create();
        $post = $this->lostPost();
        $conversation = $this->inbox->startAbout($finder, $post, 'La vi en Palermo.');

        $owner = User::factory()->create();
        $post->update(['user_id' => $owner->id]);

        $this->inbox->claimOwnedPostThreads($owner);

        $this->assertNotNull($conversation->fresh()->participantFor($owner));
        $this->assertSame(1, $this->inbox->unreadThreadCount($owner));
    }

    public function test_risky_messages_are_delivered_with_flags(): void
    {
        [$conversation] = $this->postThread('La tengo yo. Transferime 20000 al alias perro.feliz y te la devuelvo.');

        $message = $conversation->messages->sole();

        $this->assertTrue($message->mentionsMoney());
        $this->assertFalse($message->hasUnverifiedLinks());
    }

    public function test_reporting_twice_creates_a_single_report(): void
    {
        [$conversation, $owner] = $this->postThread();
        $message = $conversation->messages->sole();

        $this->assertNotNull($this->inbox->report($message, $owner, 'Me pidió plata'));
        $this->assertNull($this->inbox->report($message, $owner, 'Otra vez'));
        $this->assertSame(1, $message->reports()->count());
    }

    public function test_the_author_name_hides_which_moderator_wrote(): void
    {
        $moderator = $this->moderator();
        $member = User::factory()->create();
        $message = $this->inbox->send($this->inbox->teamThreadFor($member), $moderator, 'Hola', asStaff: true);

        $this->assertSame('Equipo Misión Mascota', $message->authorNameFor($member));
        $this->assertSame('Equipo Misión Mascota (Moderadora Ana)', $message->authorNameFor($moderator));
        $this->assertInstanceOf(Message::class, $message);
    }
}
