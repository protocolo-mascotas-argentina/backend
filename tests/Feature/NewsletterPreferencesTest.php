<?php

namespace Tests\Feature;

use App\Enums\NewsletterAudience;
use App\Enums\NewsletterSubscriptionStatus;
use App\Http\Controllers\NewsletterPreferencesController;
use App\Jobs\ForgetNewsletterSubscriberJob;
use App\Jobs\SyncNewsletterSubscriptionJob;
use App\Models\NewsletterSubscription;
use App\Models\User;
use App\Notifications\ConfirmNewsletterSubscription;
use App\Services\AccountDeletion\DeleteAccountService;
use App\Services\Newsletter\NewsletterSubscriptionService;
use App\Settings\NewsletterSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(NewsletterPreferencesController::class)]
class NewsletterPreferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        NewsletterSettings::fake([
            'enabled' => true,
            'familyGroupId' => '111',
            'transitGroupId' => '222',
            'moderatorGroupId' => '333',
        ]);

        config()->set('services.mailerlite.token', 'test-token');

        Http::preventStrayRequests();
    }

    private function member(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['email_verified_at' => now()], $attributes));
    }

    public function test_opting_in_records_consent_and_sends_a_confirmation_without_touching_mailerlite(): void
    {
        Notification::fake();
        Bus::fake();

        $user = $this->member();

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '190.1.2.3', 'HTTP_USER_AGENT' => 'PHPUnit'])
            ->put(route('newsletter.preferences.update'), ['audiences' => ['family']])
            ->assertRedirect();

        $subscription = NewsletterSubscription::sole();

        $this->assertSame(NewsletterAudience::Family, $subscription->audience);
        $this->assertSame(NewsletterSubscriptionStatus::Pending, $subscription->status);
        $this->assertSame($user->email, $subscription->email);
        $this->assertSame('190.1.2.3', $subscription->consent_ip);
        $this->assertSame('profile_preferences', $subscription->consent_source);
        $this->assertNotNull($subscription->consented_at);
        $this->assertNotNull($subscription->confirmation_sent_at);
        $this->assertNotEmpty($subscription->consent_text);
        $this->assertNull($subscription->confirmed_at);

        Notification::assertSentTo($user, ConfirmNewsletterSubscription::class);

        // Nothing may be pushed before the double opt-in is completed.
        Bus::assertNotDispatched(SyncNewsletterSubscriptionJob::class);
    }

    public function test_confirmation_link_activates_the_subscription_and_queues_the_sync(): void
    {
        Bus::fake();

        $user = $this->member();
        $subscription = NewsletterSubscription::factory()->create([
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        $this->get($subscription->confirmationUrl())
            ->assertOk()
            ->assertSee('Confirmaste tu suscripción');

        $subscription->refresh();

        $this->assertSame(NewsletterSubscriptionStatus::Subscribed, $subscription->status);
        $this->assertNotNull($subscription->confirmed_at);

        Bus::assertDispatched(
            SyncNewsletterSubscriptionJob::class,
            fn (SyncNewsletterSubscriptionJob $job): bool => $job->subscriptionId === $subscription->id
        );
    }

    public function test_confirmation_link_rejects_a_tampered_signature(): void
    {
        $subscription = NewsletterSubscription::factory()->create();

        $this->get(route('newsletter.confirm', ['subscription' => $subscription->id]))
            ->assertForbidden();

        $this->assertSame(NewsletterSubscriptionStatus::Pending, $subscription->fresh()->status);
    }

    public function test_expired_confirmation_link_does_not_activate_the_subscription(): void
    {
        $subscription = NewsletterSubscription::factory()->create();

        $url = URL::temporarySignedRoute(
            'newsletter.confirm',
            now()->subMinute(),
            ['subscription' => $subscription->id]
        );

        $this->get($url)->assertForbidden();

        $this->assertSame(NewsletterSubscriptionStatus::Pending, $subscription->fresh()->status);
    }

    public function test_unticking_an_audience_opts_the_user_out(): void
    {
        Bus::fake();
        Notification::fake();

        $user = $this->member();
        $subscription = NewsletterSubscription::factory()->subscribed()->create([
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        $this->actingAs($user)
            ->put(route('newsletter.preferences.update'), ['audiences' => []])
            ->assertRedirect();

        $subscription->refresh();

        $this->assertSame(NewsletterSubscriptionStatus::Unsubscribed, $subscription->status);
        $this->assertSame('user_preference', $subscription->unsubscribe_reason);
        $this->assertNotNull($subscription->unsubscribed_at);

        Bus::assertDispatched(SyncNewsletterSubscriptionJob::class);
        Notification::assertNothingSent();
    }

    public function test_resubmitting_an_already_active_audience_does_not_resend_the_confirmation(): void
    {
        Notification::fake();
        Bus::fake();

        $user = $this->member();
        NewsletterSubscription::factory()->subscribed()->create([
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        $this->actingAs($user)
            ->put(route('newsletter.preferences.update'), ['audiences' => ['family']])
            ->assertRedirect();

        Notification::assertNothingSent();
        $this->assertSame(1, NewsletterSubscription::count());
    }

    public function test_the_moderator_newsletter_is_not_offered_to_a_regular_user(): void
    {
        Notification::fake();

        $user = $this->member();

        $this->actingAs($user)
            ->put(route('newsletter.preferences.update'), ['audiences' => ['moderator']])
            ->assertRedirect();

        $this->assertSame(0, NewsletterSubscription::count());
        Notification::assertNothingSent();
    }

    public function test_a_moderator_can_subscribe_to_the_moderator_newsletter(): void
    {
        Notification::fake();

        Role::findOrCreate('moderator');
        $user = $this->member();
        $user->assignRole('moderator');

        $this->actingAs($user)
            ->put(route('newsletter.preferences.update'), ['audiences' => ['moderator']])
            ->assertRedirect();

        $this->assertSame(NewsletterAudience::Moderator, NewsletterSubscription::sole()->audience);
    }

    public function test_an_audience_without_a_mapped_group_is_not_offered(): void
    {
        NewsletterSettings::fake([
            'enabled' => true,
            'familyGroupId' => null,
            'transitGroupId' => '222',
            'moderatorGroupId' => null,
        ]);

        Notification::fake();
        $user = $this->member();

        $this->actingAs($user)
            ->put(route('newsletter.preferences.update'), ['audiences' => ['family']])
            ->assertRedirect();

        $this->assertSame(0, NewsletterSubscription::count());
    }

    public function test_a_bounced_address_cannot_be_subscribed(): void
    {
        Notification::fake();

        $user = $this->member(['email_bounced_at' => now()]);

        $this->actingAs($user)
            ->put(route('newsletter.preferences.update'), ['audiences' => ['family']])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, NewsletterSubscription::count());
        Notification::assertNothingSent();
    }

    public function test_a_banned_user_cannot_be_subscribed(): void
    {
        Notification::fake();

        $user = $this->member(['banned_at' => now()]);

        // Banned accounts are stopped by the ban middleware before reaching the
        // controller; the eligibility check below is the second line of defence.
        $this->actingAs($user)
            ->put(route('newsletter.preferences.update'), ['audiences' => ['family']])
            ->assertRedirect();

        $this->assertFalse(app(NewsletterSubscriptionService::class)->isEligible($user));
        $this->assertSame(0, NewsletterSubscription::count());
        Notification::assertNothingSent();
    }

    public function test_an_unknown_audience_is_rejected_by_validation(): void
    {
        $user = $this->member();

        $this->actingAs($user)
            ->put(route('newsletter.preferences.update'), ['audiences' => ['sponsors']])
            ->assertSessionHasErrors('audiences.0');

        $this->assertSame(0, NewsletterSubscription::count());
    }

    public function test_a_guest_cannot_change_preferences(): void
    {
        $this->put(route('newsletter.preferences.update'), ['audiences' => ['family']])
            ->assertRedirect(route('login'));
    }

    public function test_one_click_unsubscribe_works_for_a_signed_out_visitor(): void
    {
        Bus::fake();

        $user = $this->member();
        $subscription = NewsletterSubscription::factory()->subscribed()->create([
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        $this->get($subscription->unsubscribeUrl())
            ->assertOk()
            ->assertSee('Te diste de baja');

        $subscription->refresh();

        $this->assertSame(NewsletterSubscriptionStatus::Unsubscribed, $subscription->status);
        $this->assertSame('email_link', $subscription->unsubscribe_reason);
    }

    public function test_unsubscribe_all_clears_every_audience(): void
    {
        Bus::fake();

        $user = $this->member();
        $family = NewsletterSubscription::factory()->subscribed()->create([
            'user_id' => $user->id,
            'email' => $user->email,
        ]);
        $transit = NewsletterSubscription::factory()->subscribed()->forAudience(NewsletterAudience::Transit)->create([
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        $this->get($family->unsubscribeAllUrl())->assertOk();

        $this->assertSame(NewsletterSubscriptionStatus::Unsubscribed, $family->fresh()->status);
        $this->assertSame(NewsletterSubscriptionStatus::Unsubscribed, $transit->fresh()->status);
    }

    public function test_the_preferences_form_lists_only_configured_audiences(): void
    {
        NewsletterSettings::fake([
            'enabled' => true,
            'familyGroupId' => '111',
            'transitGroupId' => null,
            'moderatorGroupId' => '333',
        ]);

        $user = $this->member();

        $this->actingAs($user)
            ->get(route('user.profile.edit'))
            ->assertOk()
            ->assertSee(NewsletterAudience::Family->label())
            ->assertDontSee(NewsletterAudience::Transit->label())
            ->assertDontSee(NewsletterAudience::Moderator->label());
    }

    public function test_deleting_the_account_revokes_and_erases_the_subscriber(): void
    {
        Bus::fake();

        $user = $this->member();
        $email = $user->email;
        NewsletterSubscription::factory()->subscribed()->create([
            'user_id' => $user->id,
            'email' => $email,
        ]);

        app(DeleteAccountService::class)->execute($user, 'Ya no uso la plataforma');

        // The consent record is cascaded away with the account, so the remote
        // erasure has to travel on the address itself.
        $this->assertSame(0, NewsletterSubscription::count());

        Bus::assertDispatched(
            ForgetNewsletterSubscriberJob::class,
            fn (ForgetNewsletterSubscriberJob $job): bool => $job->email === $email
        );
    }

    public function test_the_preferences_form_is_hidden_when_the_integration_is_disabled(): void
    {
        NewsletterSettings::fake([
            'enabled' => false,
            'familyGroupId' => '111',
            'transitGroupId' => '222',
            'moderatorGroupId' => '333',
        ]);

        $user = $this->member();

        $this->actingAs($user)
            ->get(route('user.profile.edit'))
            ->assertOk()
            ->assertDontSee('Boletines por correo');
    }

    public function test_the_confirmation_rides_the_mail_connection_and_priority_queue(): void
    {
        config(['biz.email.connection' => 'redis', 'biz.email.priority_queue' => 'mail-priority']);

        $notification = new ConfirmNewsletterSubscription(NewsletterSubscription::factory()->make());

        $this->assertSame(['mail' => 'redis'], $notification->viaConnections());
        $this->assertSame(['mail' => 'mail-priority'], $notification->viaQueues());
    }
}
