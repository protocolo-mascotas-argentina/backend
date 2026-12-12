<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationType;
use App\Http\Controllers\Admin\GeneralNotificationsController;
use App\Models\GeneralNotification;
use App\Models\User;
use App\Services\Notifications\NotificationCenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(GeneralNotificationsController::class)]
class AdminGeneralNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function systemUser(): User
    {
        Permission::findOrCreate('system');

        $user = User::factory()->create();
        $user->givePermissionTo('system');

        return $user;
    }

    public function test_index_requires_the_system_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.general-notifications.index'))
            ->assertForbidden();
    }

    public function test_admin_can_publish_a_general_notification_and_users_see_it(): void
    {
        $admin = $this->systemUser();
        $reader = User::factory()->create(['created_at' => now()->subMonth()]);

        $this->actingAs($admin)
            ->post(route('admin.general-notifications.store'), [
                'title' => 'Mantenimiento programado',
                'body' => 'El sitio estará lento el domingo.',
                'url' => 'https://misionmascota.test/novedades',
            ])
            ->assertRedirect(route('admin.general-notifications.index'));

        $this->assertDatabaseHas('general_notifications', [
            'title' => 'Mantenimiento programado',
            'type' => NotificationType::Announcement->value,
            'created_by' => $admin->id,
        ]);

        $feed = app(NotificationCenter::class)->feed($reader);

        $this->assertSame('Mantenimiento programado', $feed->first()->title);
        $this->assertSame(1, app(NotificationCenter::class)->unreadCount($reader));
    }

    public function test_store_validates_the_expiry_window(): void
    {
        $this->actingAs($this->systemUser())
            ->post(route('admin.general-notifications.store'), [
                'title' => 'Aviso',
                'published_at' => now()->addDay()->toDateTimeString(),
                'expires_at' => now()->toDateTimeString(),
            ])
            ->assertSessionHasErrors('expires_at');

        $this->assertDatabaseCount('general_notifications', 0);
    }

    public function test_store_requires_the_system_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.general-notifications.store'), ['title' => 'Aviso'])
            ->assertForbidden();
    }

    public function test_taking_a_notification_down_removes_it_from_feeds(): void
    {
        $admin = $this->systemUser();
        $reader = User::factory()->create(['created_at' => now()->subMonth()]);
        $notification = GeneralNotification::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.general-notifications.destroy', $notification))
            ->assertRedirect(route('admin.general-notifications.index'));

        $this->assertSoftDeleted($notification);
        $this->assertCount(0, app(NotificationCenter::class)->feed($reader));
    }

    public function test_index_lists_published_notifications(): void
    {
        GeneralNotification::factory()->create(['title' => 'Novedad publicada']);

        $this->actingAs($this->systemUser())
            ->get(route('admin.general-notifications.index'))
            ->assertOk()
            ->assertViewIs('admin.general-notifications.index')
            ->assertSee('Novedad publicada');
    }
}
