<?php

namespace Tests\Feature\Push;

use App\Enums\NotificationType;
use App\Enums\PushDeliveryStatus;
use App\Http\Controllers\Admin\PushSettingsController;
use App\Models\PushDelivery;
use App\Models\User;
use App\Notifications\PushNotification;
use App\Services\Notifications\NotificationPreferences;
use App\Settings\PushSettings;
use App\View\Components\Push\Config;
use App\View\Components\Push\OptInCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(NotificationPreferences::class)]
#[CoversClass(PushSettingsController::class)]
#[CoversClass(Config::class)]
#[CoversClass(OptInCard::class)]
class PushPreferencesAndPanelTest extends TestCase
{
    use PushTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureVapid();
        $this->switchPush(true);
    }

    /**
     * @param  array<string, array<string, string>>  $overrides
     * @return array{types: array<string, array<string, string>>}
     */
    private function payload(array $overrides = []): array
    {
        $types = [];

        foreach (NotificationType::cases() as $type) {
            $types[$type->value] = $overrides[$type->value] ?? ['enabled' => '1', 'muted' => '0', 'push' => $type->pushesByDefault() ? '1' : '0'];
        }

        return ['types' => $types];
    }

    public function test_urgent_types_push_by_default_and_the_rest_do_not(): void
    {
        $user = User::factory()->create();
        $preferences = app(NotificationPreferences::class);

        $this->assertTrue($preferences->wantsPush($user, NotificationType::MatchDetected));
        $this->assertTrue($preferences->wantsPush($user, NotificationType::PostMessage));
        $this->assertTrue($preferences->wantsPush($user, NotificationType::PostFamily));
        $this->assertFalse($preferences->wantsPush($user, NotificationType::Reputation));
        $this->assertFalse($preferences->wantsPush($user, NotificationType::PostComment));
        $this->assertFalse($preferences->wantsPush($user, NotificationType::Gathering));
    }

    public function test_the_panel_offers_a_push_switch_per_type_when_push_is_available(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Al celular')
            ->assertSee('name="types[match_detected][push]"', false)
            ->assertDontSee('name="types[announcement][push]"', false)
            ->assertSee('data-push-opt-in="preferences"', false);
    }

    public function test_the_panel_hides_push_while_it_is_off_for_the_community(): void
    {
        $this->switchPush(false);

        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Al celular')
            ->assertDontSee('data-push-opt-in', false);
    }

    public function test_saving_the_defaults_keeps_no_rows(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('notifications.preferences.update'), $this->payload())->assertRedirect();

        $this->assertSame(0, $user->notificationPreferences()->count());
    }

    public function test_a_push_choice_away_from_the_default_is_stored(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('notifications.preferences.update'), $this->payload([
            NotificationType::MatchDetected->value => ['enabled' => '1', 'muted' => '0', 'push' => '0'],
            NotificationType::Reputation->value => ['enabled' => '1', 'muted' => '0', 'push' => '1'],
        ]));

        $preferences = app(NotificationPreferences::class);
        $this->assertFalse($preferences->wantsPush($user, NotificationType::MatchDetected));
        $this->assertTrue($preferences->wantsPush($user, NotificationType::Reputation));
        $this->assertSame(2, $user->notificationPreferences()->count());
    }

    public function test_saving_without_push_on_offer_keeps_the_stored_push_choice(): void
    {
        $user = User::factory()->create();
        $user->notificationPreferences()->create(['type' => NotificationType::Reputation, 'enabled' => true, 'muted' => false, 'push' => true]);
        $this->switchPush(false);

        $this->actingAs($user)->put(route('notifications.preferences.update'), ['types' => [
            NotificationType::Reputation->value => ['enabled' => '1', 'muted' => '1'],
        ]]);

        $row = $user->notificationPreferences()->where('type', NotificationType::Reputation->value)->sole();
        $this->assertTrue($row->muted);
        $this->assertTrue($row->push);
    }

    public function test_the_layout_carries_the_push_config_only_for_accounts_that_may_subscribe(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertSee('name="mm-push"', false)
            ->assertSee('data-key="BPublicKeyForTests"', false)
            ->assertSee('/site.webmanifest', false)
            ->assertDontSee('href="/manifest.json"', false);

        $this->switchPush(false);

        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertDontSee('name="mm-push"', false);
    }

    public function test_the_admin_page_shows_the_counters(): void
    {
        $staff = $this->staff();
        $this->subscribe($staff);
        PushDelivery::factory()->sent()->create(['clicked_at' => now()]);
        PushDelivery::factory()->capped()->create();
        PushDelivery::factory()->create(['status' => PushDeliveryStatus::Failed, 'devices_expired' => 2, 'failure_reason' => '403 · Forbidden']);

        $this->actingAs($staff)
            ->get(route('admin.push.index'))
            ->assertOk()
            ->assertSee('Avisos al celular')
            ->assertViewHas('stats', fn (array $stats): bool => $stats['subscriptions'] === 1
                && $stats['sent'] === 1
                && $stats['clicked'] === 1
                && $stats['capped'] === 1
                && $stats['failed'] === 1
                && $stats['expired'] === 2)
            ->assertSee('data-push-opt-in="panel"', false)
            ->assertSee('Últimos envíos')
            ->assertSee('403 · Forbidden')
            ->assertSee('Frenado por el tope');
    }

    public function test_the_admin_page_warns_when_vapid_keys_are_missing(): void
    {
        config(['webpush.vapid.private_key' => null]);

        $this->actingAs($this->staff())
            ->get(route('admin.push.index'))
            ->assertOk()
            ->assertSee('Faltan las claves VAPID');
    }

    public function test_the_admin_page_is_for_staff_only(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.push.index'))->assertForbidden();
    }

    public function test_staff_can_switch_push_and_set_the_cap(): void
    {
        $this->actingAs($this->staff())
            ->put(route('admin.push.update'), ['enabled' => '0', 'hourly_cap' => '10'])
            ->assertRedirect(route('admin.push.index'));

        $settings = app(PushSettings::class)->refresh();
        $this->assertFalse($settings->enabled);
        $this->assertSame(10, $settings->hourlyCap);
    }

    public function test_the_cap_must_stay_within_bounds(): void
    {
        $this->actingAs($this->staff())
            ->put(route('admin.push.update'), ['enabled' => '1', 'hourly_cap' => '0'])
            ->assertSessionHasErrors('hourly_cap');
    }

    public function test_staff_can_send_themselves_a_test_push(): void
    {
        Notification::fake();
        $staff = $this->staff();
        $this->subscribe($staff);

        $this->actingAs($staff)
            ->post(route('admin.push.test'))
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('success');

        Notification::assertSentTo($staff, PushNotification::class);
    }

    public function test_a_test_push_without_devices_explains_why(): void
    {
        Notification::fake();

        $this->actingAs($this->staff())
            ->post(route('admin.push.test'))
            ->assertSessionHas('error');

        Notification::assertNothingSent();
    }
}
