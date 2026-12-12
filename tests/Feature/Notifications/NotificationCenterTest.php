<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationType;
use App\Models\GeneralNotification;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Services\Notifications\NotificationCenter;
use App\Services\Notifications\UserNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(NotificationCenter::class)]
#[CoversClass(UserNotifier::class)]
class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    private function notifier(): UserNotifier
    {
        return app(UserNotifier::class);
    }

    private function center(): NotificationCenter
    {
        return app(NotificationCenter::class);
    }

    public function test_feed_merges_personal_and_general_notifications(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);

        $this->notifier()->send($user, NotificationType::MatchDetected, 'Coincidencia', 'Mirá esto', '/similitudes/1');
        GeneralNotification::factory()->create(['title' => 'Novedad para todos']);

        $feed = $this->center()->feed($user);

        $this->assertCount(2, $feed);
        $this->assertEqualsCanonicalizing(
            ['Coincidencia', 'Novedad para todos'],
            $feed->pluck('title')->all(),
        );
        $this->assertSame(2, $this->center()->unreadCount($user));
    }

    public function test_general_notifications_published_before_signup_are_hidden(): void
    {
        $user = User::factory()->create(['created_at' => now()->subDay()]);

        GeneralNotification::factory()->create([
            'title' => 'Antigua',
            'published_at' => now()->subWeek(),
        ]);

        $this->assertCount(0, $this->center()->feed($user));
    }

    public function test_expired_and_scheduled_general_notifications_are_hidden(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);

        GeneralNotification::factory()->expired()->create(['title' => 'Vencida']);
        GeneralNotification::factory()->scheduled()->create(['title' => 'Programada']);

        $this->assertCount(0, $this->center()->feed($user));
        $this->assertSame(0, $this->center()->unreadCount($user));
    }

    public function test_muted_type_stays_in_feed_but_leaves_the_dot_off(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);

        NotificationPreference::factory()->muted()->create([
            'user_id' => $user->id,
            'type' => NotificationType::MatchDetected,
        ]);

        $this->notifier()->send($user, NotificationType::MatchDetected, 'Coincidencia');

        $this->assertCount(1, $this->center()->feed($user));
        $this->assertSame(0, $this->center()->unreadCount($user));
    }

    public function test_disabled_type_is_never_stored(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);

        NotificationPreference::factory()->disabled()->create([
            'user_id' => $user->id,
            'type' => NotificationType::MatchDetected,
        ]);

        $sent = $this->notifier()->send($user, NotificationType::MatchDetected, 'Coincidencia');

        $this->assertFalse($sent);
        $this->assertCount(0, $this->center()->feed($user));
    }

    public function test_disabled_announcement_type_hides_general_notifications(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);

        NotificationPreference::factory()->disabled()->create([
            'user_id' => $user->id,
            'type' => NotificationType::Announcement,
        ]);

        GeneralNotification::factory()->create(['title' => 'Novedad']);

        $this->assertCount(0, $this->center()->feed($user));
    }

    public function test_marking_a_general_notification_read_only_affects_that_user(): void
    {
        $reader = User::factory()->create(['created_at' => now()->subMonth()]);
        $other = User::factory()->create(['created_at' => now()->subMonth()]);
        $general = GeneralNotification::factory()->create();

        $this->assertTrue($this->center()->markRead($reader, NotificationCenter::GENERAL_PREFIX.$general->id));

        $this->assertSame(0, $this->center()->unreadCount($reader));
        $this->assertSame(1, $this->center()->unreadCount($other));
        $this->assertDatabaseCount('general_notification_reads', 1);
    }

    public function test_mark_read_is_idempotent_and_rejects_unknown_ids(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);
        $general = GeneralNotification::factory()->create();
        $id = NotificationCenter::GENERAL_PREFIX.$general->id;

        $this->center()->markRead($user, $id);
        $this->center()->markRead($user, $id);

        $this->assertDatabaseCount('general_notification_reads', 1);
        $this->assertFalse($this->center()->markRead($user, NotificationCenter::GENERAL_PREFIX.'99999'));
        $this->assertFalse($this->center()->markRead($user, 'no-existe'));
    }

    public function test_mark_all_read_clears_both_sources(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);

        $this->notifier()->send($user, NotificationType::PostComment, 'Comentario');
        GeneralNotification::factory()->create();

        $this->center()->markAllRead($user);

        $this->assertSame(0, $this->center()->unreadCount($user));
        $this->assertCount(2, $this->center()->feed($user));
    }

    public function test_a_users_notification_is_not_readable_by_another_user(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $this->notifier()->send($owner, NotificationType::PostMessage, 'Mensaje');
        $notificationId = $owner->notifications()->sole()->id;

        $this->assertFalse($this->center()->markRead($intruder, $notificationId));
        $this->assertSame(1, $this->center()->unreadCount($owner));
    }
}
