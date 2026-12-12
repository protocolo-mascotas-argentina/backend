<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationType;
use App\Http\Controllers\NotificationPreferencesController;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Services\Notifications\NotificationPreferences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(NotificationPreferencesController::class)]
#[CoversClass(NotificationPreferences::class)]
class NotificationPreferencesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, array{enabled?: string, muted?: string}>  $overrides
     * @return array<string, array<string, string>>
     */
    private function payload(array $overrides = []): array
    {
        $types = [];

        foreach (NotificationType::cases() as $type) {
            $types[$type->value] = $overrides[$type->value] ?? ['enabled' => '1', 'muted' => '0'];
        }

        return ['types' => $types];
    }

    public function test_every_type_is_enabled_and_unmuted_by_default(): void
    {
        $user = User::factory()->create();
        $preferences = app(NotificationPreferences::class);

        foreach (NotificationType::cases() as $type) {
            $this->assertTrue($preferences->allows($user, $type));
            $this->assertFalse($preferences->isMuted($user, $type));
        }

        $this->assertDatabaseCount('notification_preferences', 0);
    }

    public function test_panel_is_rendered_on_the_profile_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Avisos en la aplicación')
            ->assertSee(NotificationType::MatchDetected->label())
            ->assertSee('types['.NotificationType::MatchDetected->value.'][enabled]', false);
    }

    public function test_the_moderation_row_is_only_rendered_for_staff(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee(NotificationType::ModerationQueue->label());

        $moderator = User::factory()->create();
        Permission::findOrCreate('view reunited');
        $moderator->givePermissionTo('view reunited');

        $this->actingAs($moderator)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(NotificationType::ModerationQueue->label());
    }

    public function test_disabling_a_type_stores_a_row(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('notifications.preferences.update'), $this->payload([
                NotificationType::PostComment->value => ['enabled' => '0', 'muted' => '0'],
            ]))
            ->assertRedirect(route('profile.edit').'#notifications');

        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $user->id,
            'type' => NotificationType::PostComment->value,
            'enabled' => false,
        ]);
        $this->assertFalse(app(NotificationPreferences::class)->allows($user, NotificationType::PostComment));
    }

    public function test_disabled_types_are_read_in_a_single_query(): void
    {
        $user = User::factory()->create();
        $user->notificationPreferences()->create(['type' => NotificationType::PostComment->value, 'enabled' => false, 'muted' => false]);
        $user->notificationPreferences()->create(['type' => NotificationType::Announcement->value, 'enabled' => true, 'muted' => true]);

        DB::enableQueryLog();
        $disabled = app(NotificationPreferences::class)->disabledTypeValues($user);

        $this->assertSame([NotificationType::PostComment->value], $disabled);
        $this->assertCount(1, DB::getQueryLog());
    }

    public function test_muting_a_type_stores_a_row(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('notifications.preferences.update'), $this->payload([
            NotificationType::Announcement->value => ['enabled' => '1', 'muted' => '1'],
        ]));

        $this->assertTrue(app(NotificationPreferences::class)->isMuted($user, NotificationType::Announcement));
        $this->assertSame(
            [NotificationType::Announcement->value],
            app(NotificationPreferences::class)->mutedTypeValues($user),
        );
    }

    public function test_returning_a_type_to_the_default_drops_its_row(): void
    {
        $user = User::factory()->create();
        NotificationPreference::factory()->disabled()->create([
            'user_id' => $user->id,
            'type' => NotificationType::MatchDetected,
        ]);

        $this->actingAs($user)->put(route('notifications.preferences.update'), $this->payload());

        $this->assertDatabaseCount('notification_preferences', 0);
        $this->assertTrue(app(NotificationPreferences::class)->allows($user, NotificationType::MatchDetected));
    }

    public function test_an_omitted_type_counts_as_unchecked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('notifications.preferences.update'), ['types' => []]);

        foreach (NotificationType::cases() as $type) {
            if ($type->staffPermission() !== null) {
                continue;
            }

            $this->assertFalse(app(NotificationPreferences::class)->allows($user, $type));
        }
    }

    public function test_a_staff_only_type_is_untouched_by_a_regular_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('notifications.preferences.update'), ['types' => []]);

        $this->assertDatabaseMissing('notification_preferences', [
            'user_id' => $user->id,
            'type' => NotificationType::ModerationQueue->value,
        ]);
        $this->assertTrue(app(NotificationPreferences::class)->allows($user, NotificationType::ModerationQueue));
    }

    public function test_guests_cannot_update_preferences(): void
    {
        $this->put(route('notifications.preferences.update'), $this->payload())
            ->assertRedirect(route('login'));
    }

    public function test_preferences_never_leak_between_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        NotificationPreference::factory()->disabled()->create([
            'user_id' => $other->id,
            'type' => NotificationType::MatchDetected,
        ]);

        $this->assertTrue(app(NotificationPreferences::class)->allows($user, NotificationType::MatchDetected));
    }
}
