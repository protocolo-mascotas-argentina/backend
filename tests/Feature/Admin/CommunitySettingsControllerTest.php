<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\CommunitySettingsController;
use App\Models\User;
use App\Settings\CommunitySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(CommunitySettingsController::class)]
class CommunitySettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'system']);
    }

    private function systemUser(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.community.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_system_permission_is_forbidden(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.community.index'))
            ->assertForbidden();
    }

    public function test_user_with_system_permission_sees_the_form(): void
    {
        $this->actingAs($this->systemUser())
            ->get(route('admin.community.index'))
            ->assertOk()
            ->assertSee('Comunidad de Telegram');
    }

    public function test_user_with_system_permission_can_update_invite_url(): void
    {
        $this->actingAs($this->systemUser())
            ->put(route('admin.community.update'), [
                'telegram_invite_url' => 'https://t.me/+newInvite',
            ])
            ->assertRedirect(route('admin.community.index'))
            ->assertSessionHas('success');

        app()->forgetInstance(CommunitySettings::class);

        $this->assertSame('https://t.me/+newInvite', app(CommunitySettings::class)->telegramInviteUrl);
    }

    public function test_invite_url_can_be_cleared_to_hide_the_widget(): void
    {
        $this->actingAs($this->systemUser())
            ->put(route('admin.community.update'), [
                'telegram_invite_url' => '',
            ])
            ->assertRedirect(route('admin.community.index'));

        app()->forgetInstance(CommunitySettings::class);

        $this->assertSame('', app(CommunitySettings::class)->telegramInviteUrl);
    }

    public function test_non_telegram_url_is_rejected(): void
    {
        $this->actingAs($this->systemUser())
            ->put(route('admin.community.update'), [
                'telegram_invite_url' => 'https://example.com/group',
            ])
            ->assertSessionHasErrors('telegram_invite_url');
    }

    public function test_user_with_system_permission_can_update_whatsapp_group_url(): void
    {
        $this->actingAs($this->systemUser())
            ->put(route('admin.community.update'), [
                'telegram_invite_url' => 'https://t.me/+newInvite',
                'whatsapp_group_url' => 'https://chat.whatsapp.com/newGroup',
            ])
            ->assertRedirect(route('admin.community.index'))
            ->assertSessionHas('success');

        app()->forgetInstance(CommunitySettings::class);

        $settings = app(CommunitySettings::class);
        $this->assertSame('https://chat.whatsapp.com/newGroup', $settings->whatsappGroupUrl);
        $this->assertSame('https://t.me/+newInvite', $settings->telegramInviteUrl);
    }

    public function test_non_whatsapp_group_url_is_rejected(): void
    {
        $this->actingAs($this->systemUser())
            ->put(route('admin.community.update'), [
                'whatsapp_group_url' => 'https://wa.me/5491100000000',
            ])
            ->assertSessionHasErrors('whatsapp_group_url');
    }
}
