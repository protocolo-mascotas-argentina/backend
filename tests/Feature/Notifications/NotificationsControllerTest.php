<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationType;
use App\Http\Controllers\NotificationsController;
use App\Models\GeneralNotification;
use App\Models\User;
use App\Services\Notifications\NotificationCenter;
use App\Services\Notifications\UserNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(NotificationsController::class)]
class NotificationsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_endpoint_requires_authentication(): void
    {
        $this->getJson(route('notifications.feed'))->assertUnauthorized();
    }

    public function test_feed_endpoint_returns_unread_count_and_items(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);
        app(UserNotifier::class)->send($user, NotificationType::MatchDetected, 'Coincidencia', 'Detalle', '/ruta');

        $response = $this->actingAs($user)->getJson(route('notifications.feed'));

        $response->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('items.0.title', 'Coincidencia')
            ->assertJsonPath('items.0.type', NotificationType::MatchDetected->value)
            ->assertJsonPath('items.0.is_read', false);
    }

    public function test_mark_read_endpoint_updates_the_count(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);
        app(UserNotifier::class)->send($user, NotificationType::PostComment, 'Comentario');
        $id = $user->notifications()->sole()->id;

        $this->actingAs($user)
            ->postJson(route('notifications.read', ['notification' => $id]))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_mark_read_endpoint_404s_on_someone_elses_notification(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        app(UserNotifier::class)->send($owner, NotificationType::PostComment, 'Comentario');
        $id = $owner->notifications()->sole()->id;

        $this->actingAs($intruder)
            ->postJson(route('notifications.read', ['notification' => $id]))
            ->assertNotFound();
    }

    public function test_open_marks_read_and_redirects_to_the_target(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);
        $general = GeneralNotification::factory()->create(['url' => 'https://misionmascota.test/novedades']);
        $id = NotificationCenter::GENERAL_PREFIX.$general->id;

        $this->actingAs($user)
            ->get(route('notifications.open', ['notification' => $id]))
            ->assertRedirect('https://misionmascota.test/novedades');

        $this->assertSame(0, app(NotificationCenter::class)->unreadCount($user));
    }

    public function test_index_page_lists_notifications(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);
        app(UserNotifier::class)->send($user, NotificationType::PostLifecycle, 'Tu publicación venció');

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertViewIs('notifications.index')
            ->assertSee('Tu publicación venció');
    }

    public function test_mark_all_read_from_the_page_redirects_back(): void
    {
        $user = User::factory()->create(['created_at' => now()->subMonth()]);
        app(UserNotifier::class)->send($user, NotificationType::PostLifecycle, 'Renovamos tu publicación');

        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertSame(0, app(NotificationCenter::class)->unreadCount($user));
    }

    public function test_bell_renders_for_authenticated_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertSee(route('notifications.feed'), false);
    }

    public function test_bell_renders_on_the_dashboard_chrome(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('notifications.feed'), false);
    }

    public function test_bell_panel_is_anchored_below_the_button(): void
    {
        $this->actingAs(User::factory()->create());

        $html = Blade::render('<x-notifications.bell />', [], true);

        $this->assertStringContainsString('absolute inset-x-3 top-full z-50 mt-2', $html);
        $this->assertStringContainsString('sm:inset-x-auto sm:right-0', $html);
        $this->assertStringContainsString('class="static shrink-0 sm:relative"', $html);
    }

    /**
     * Alpine 3 resolves `$el` against the element the expression runs on, not
     * the x-data root, so reading endpoints off root data attributes made the
     * "Marcar todo leído" button post to `undefined`.
     */
    public function test_bell_holds_its_endpoints_in_alpine_state(): void
    {
        $this->actingAs(User::factory()->create());

        $html = Blade::render('<x-notifications.bell />', [], true);

        $this->assertStringContainsString("readAllUrl: '".route('notifications.read-all')."'", $html);
        $this->assertStringContainsString("feedUrl: '".route('notifications.feed')."'", $html);
        $this->assertStringContainsString("indexUrl: '".route('notifications.index')."'", $html);
        $this->assertStringContainsString('this.post(this.readAllUrl)', $html);
        $this->assertStringNotContainsString('$el.dataset', $html);
    }

    public function test_bell_is_absent_for_guests(): void
    {
        $this->get('/')->assertDontSee(route('notifications.feed'), false);
    }
}
