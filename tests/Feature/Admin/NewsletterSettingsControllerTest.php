<?php

namespace Tests\Feature\Admin;

use App\Enums\NewsletterAudience;
use App\Http\Controllers\Admin\NewsletterSettingsController;
use App\Models\User;
use App\Settings\NewsletterSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(NewsletterSettingsController::class)]
class NewsletterSettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'system']);

        config()->set('services.mailerlite.token', 'test-token');
        config()->set('services.mailerlite.base_url', 'https://connect.mailerlite.com/api');

        NewsletterSettings::fake([
            'enabled' => false,
            'familyGroupId' => null,
            'transitGroupId' => null,
            'moderatorGroupId' => null,
        ]);

        cache()->forget('mailerlite.groups');
    }

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        return $user;
    }

    private function fakeGroups(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/groups*' => Http::response([
                'data' => [
                    ['id' => 140911, 'name' => 'Familias — Perdidos', 'active_count' => 128],
                    ['id' => 140912, 'name' => 'Tránsito', 'active_count' => 44],
                ],
            ], 200),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.newsletter.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_system_permission_is_forbidden(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('admin.newsletter.index'))->assertForbidden();
        $this->actingAs($user)->put(route('admin.newsletter.update'), [])->assertForbidden();
    }

    public function test_the_form_lists_the_live_groups_from_mailerlite(): void
    {
        $this->fakeGroups();

        $this->actingAs($this->admin())
            ->get(route('admin.newsletter.index'))
            ->assertOk()
            ->assertSee('Familias — Perdidos', escape: false)
            ->assertSee('Tránsito', escape: false)
            ->assertSee('id 140911');
    }

    public function test_the_form_still_renders_when_mailerlite_is_unreachable(): void
    {
        Http::fake([
            'connect.mailerlite.com/api/groups*' => Http::response('boom', 500),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.newsletter.index'))
            ->assertOk()
            ->assertSee('No pudimos listar los grupos de MailerLite');
    }

    public function test_an_admin_can_map_audiences_to_groups(): void
    {
        $this->fakeGroups();

        $this->actingAs($this->admin())
            ->put(route('admin.newsletter.update'), [
                'enabled' => '1',
                'groups' => [
                    'family' => '140911',
                    'transit' => '140912',
                    'moderator' => '',
                ],
            ])
            ->assertRedirect(route('admin.newsletter.index'));

        $settings = app(NewsletterSettings::class);

        $this->assertTrue($settings->enabled);
        $this->assertSame('140911', $settings->groupIdFor(NewsletterAudience::Family));
        $this->assertSame('140912', $settings->groupIdFor(NewsletterAudience::Transit));
        $this->assertNull($settings->groupIdFor(NewsletterAudience::Moderator));
    }

    public function test_a_group_id_that_does_not_exist_on_the_account_is_rejected(): void
    {
        $this->fakeGroups();

        $this->actingAs($this->admin())
            ->put(route('admin.newsletter.update'), [
                'enabled' => '1',
                'groups' => ['family' => '999999'],
            ])
            ->assertSessionHasErrors('groups.family');

        $this->assertNull(app(NewsletterSettings::class)->groupIdFor(NewsletterAudience::Family));
    }

    public function test_the_integration_can_be_switched_off(): void
    {
        $this->fakeGroups();

        NewsletterSettings::fake([
            'enabled' => true,
            'familyGroupId' => '140911',
            'transitGroupId' => null,
            'moderatorGroupId' => null,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.newsletter.update'), [
                'enabled' => '0',
                'groups' => ['family' => '140911'],
            ])
            ->assertRedirect(route('admin.newsletter.index'));

        $settings = app(NewsletterSettings::class);

        $this->assertFalse($settings->enabled);
        $this->assertFalse($settings->isConfiguredFor(NewsletterAudience::Family));
    }
}
