<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\QuickPostSettingsController;
use App\Models\FormSubmission;
use App\Models\PostDraft;
use App\Models\User;
use App\Settings\QuickPostSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(QuickPostSettingsController::class)]
class QuickPostSettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_system_operators_reach_the_switch(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.quick-post.index'))
            ->assertForbidden();
    }

    public function test_the_page_shows_how_the_quick_form_is_used(): void
    {
        FormSubmission::factory()->count(2)->create(['form_id' => 'quick-lost-v1']);
        FormSubmission::factory()->create(['form_id' => 'lost-dog-v1']);
        PostDraft::factory()->filled()->create();
        PostDraft::factory()->count(3)->create();

        $response = $this->actingAs($this->operator())->get(route('admin.quick-post.index'));

        $response->assertOk();
        $this->assertSame(2, $response->viewData('stats')['publishedToday']);
        $this->assertSame(1, $response->viewData('stats')['waitingForAccount']);
        $this->assertSame(3, $response->viewData('stats')['openDrafts']);
    }

    public function test_staff_switch_it_on_and_set_the_daily_limit(): void
    {
        $this->actingAs($this->operator())
            ->put(route('admin.quick-post.update'), ['enabled' => '1', 'daily_limit' => 5, 'publish_before_verify' => '0'])
            ->assertRedirect(route('admin.quick-post.index'));

        $settings = app(QuickPostSettings::class)->refresh();
        $this->assertTrue($settings->enabled);
        $this->assertSame(5, $settings->dailyLimit);
        $this->assertFalse($settings->publishBeforeVerify);
    }

    public function test_the_daily_limit_has_bounds(): void
    {
        $this->actingAs($this->operator())
            ->put(route('admin.quick-post.update'), ['enabled' => '0', 'daily_limit' => 0, 'publish_before_verify' => '1'])
            ->assertSessionHasErrors('daily_limit');
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }
}
