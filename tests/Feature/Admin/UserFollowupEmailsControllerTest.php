<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\UserFollowupEmailsController;
use App\Mail\UserFollowupEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(UserFollowupEmailsController::class)]
class UserFollowupEmailsControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->adminUser = User::factory()->create([
            'email' => 'admin@example.com',
            'name' => 'Admin User',
            'email_verified_at' => now(),
        ]);
    }

    public function test_index_page_loads_successfully(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.user-followup.index'));

        $response->assertStatus(200);
        $response->assertSee('Seguimiento de Usuarios Inactivos');
    }

    public function test_index_shows_inactive_users_without_pet_reports(): void
    {
        $inactiveUser = User::factory()->create([
            'email' => 'inactive@example.com',
            'name' => 'Inactive User',
            'email_verified_at' => now(),
            'followup_email_sent_at' => null,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.user-followup.index', ['filter' => 'pending']));

        $response->assertStatus(200);
        $response->assertSee('inactive@example.com');
    }

    public function test_send_is_rate_limited_by_the_global_email_budget(): void
    {
        config([
            'biz.whatsapp_support_phone' => '5491155551234',
            'biz.email.max_per_minute' => 2,
        ]);

        $targetUsers = User::factory()->count(3)->create([
            'email_verified_at' => now(),
            'followup_email_sent_at' => null,
        ]);

        foreach ($targetUsers->take(2) as $targetUser) {
            $this->actingAs($this->adminUser)
                ->postJson(route('admin.user-followup.send', $targetUser))
                ->assertStatus(200);
        }

        $this->actingAs($this->adminUser)
            ->postJson(route('admin.user-followup.send', $targetUsers->last()))
            ->assertStatus(429);

        Mail::assertSent(UserFollowupEmail::class, 2);
    }

    public function test_send_followup_email_successfully(): void
    {
        config(['biz.whatsapp_support_phone' => '5491155551234']);

        $targetUser = User::factory()->create([
            'email' => 'target@example.com',
            'name' => 'Target User',
            'email_verified_at' => now(),
            'followup_email_sent_at' => null,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('admin.user-followup.send', $targetUser));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['sent_at'],
            ]);

        Mail::assertSent(UserFollowupEmail::class, function ($mail) use ($targetUser) {
            return $mail->hasTo($targetUser->email);
        });

        $targetUser->refresh();
        $this->assertNotNull($targetUser->followup_email_sent_at);
    }

    public function test_send_fails_without_whatsapp_configured(): void
    {
        config(['biz.whatsapp_support_phone' => '']);

        $targetUser = User::factory()->create([
            'email' => 'target@example.com',
            'name' => 'Target User',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('admin.user-followup.send', $targetUser));

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
            ]);

        Mail::assertNothingSent();
    }

    public function test_send_fails_if_already_sent_without_force(): void
    {
        config(['biz.whatsapp_support_phone' => '5491155551234']);

        $targetUser = User::factory()->create([
            'email' => 'target@example.com',
            'name' => 'Target User',
            'email_verified_at' => now(),
            'followup_email_sent_at' => now()->subDays(1),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('admin.user-followup.send', $targetUser));

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
            ]);

        Mail::assertNothingSent();
    }

    public function test_send_succeeds_with_force_flag_when_already_sent(): void
    {
        config(['biz.whatsapp_support_phone' => '5491155551234']);

        $targetUser = User::factory()->create([
            'email' => 'target@example.com',
            'name' => 'Target User',
            'email_verified_at' => now(),
            'followup_email_sent_at' => now()->subDays(1),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('admin.user-followup.send', $targetUser), [
                'force' => true,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        Mail::assertSent(UserFollowupEmail::class);
    }

    public function test_send_fails_for_bounced_email_without_force(): void
    {
        config(['biz.whatsapp_support_phone' => '5491155551234']);

        $targetUser = User::factory()->create([
            'email' => 'bounced@example.com',
            'name' => 'Bounced User',
            'email_verified_at' => now(),
            'email_bounced_at' => now()->subDays(1),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('admin.user-followup.send', $targetUser));

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
            ]);

        Mail::assertNothingSent();
    }

    public function test_send_succeeds_with_force_flag_for_bounced_email(): void
    {
        config(['biz.whatsapp_support_phone' => '5491155551234']);

        $targetUser = User::factory()->create([
            'email' => 'bounced@example.com',
            'name' => 'Bounced User',
            'email_verified_at' => now(),
            'email_bounced_at' => now()->subDays(1),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('admin.user-followup.send', $targetUser), [
                'force' => true,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        Mail::assertSent(UserFollowupEmail::class);
    }

    public function test_filter_shows_sent_emails(): void
    {
        $sentUser = User::factory()->create([
            'email' => 'sent@example.com',
            'name' => 'Sent User',
            'email_verified_at' => now(),
            'followup_email_sent_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.user-followup.index', ['filter' => 'sent']));

        $response->assertStatus(200);
        $response->assertSee('sent@example.com');
    }

    public function test_filter_shows_bounced_emails(): void
    {
        $bouncedUser = User::factory()->create([
            'email' => 'bounced@example.com',
            'name' => 'Bounced User',
            'email_verified_at' => now(),
            'email_bounced_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.user-followup.index', ['filter' => 'bounced']));

        $response->assertStatus(200);
        $response->assertSee('bounced@example.com');
    }
}
