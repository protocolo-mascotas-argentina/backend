<?php

namespace Tests\Feature\QuickPost;

use App\Console\Commands\SweepUnverifiedPosts;
use App\Enums\FormFunnelStage;
use App\Enums\FormFunnelVariant;
use App\Events\PetBroadcastReady;
use App\Listeners\BroadcastPetToChannel;
use App\Listeners\ReleaseUnverifiedPosts;
use App\Mail\ConfirmEmailToKeepPost;
use App\Models\FormFunnelEvent;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostDraft;
use App\Models\User;
use App\Notifications\BroadcastPetPost;
use App\Notifications\InAppNotification;
use App\Services\Comparison\SightingAlertMailer;
use App\Services\Forms\FormFunnel;
use App\Services\Instagram\InstagramReadiness;
use App\Services\QuickPost\UnverifiedPosts;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(UnverifiedPosts::class)]
#[CoversClass(SweepUnverifiedPosts::class)]
#[CoversClass(ReleaseUnverifiedPosts::class)]
#[CoversClass(BroadcastPetToChannel::class)]
#[CoversClass(ConfirmEmailToKeepPost::class)]
class UnverifiedPostsTest extends TestCase
{
    use RefreshDatabase;

    private User $holder;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['services.telegram-bot-api.channel_chat_id' => '-100999', 'services.telegram-bot-api.chat_id' => null]);
        $this->holder = User::factory()->unverified()->create();
    }

    public function test_a_day_later_the_family_is_reminded_once_to_confirm(): void
    {
        Mail::fake();
        $post = $this->foundPost();
        $draft = $this->publishedDraft($post, hoursAgo: 25);

        $this->artisan('app:sweep-unverified-posts')->assertSuccessful();
        $this->artisan('app:sweep-unverified-posts')->assertSuccessful();

        Mail::assertQueued(ConfirmEmailToKeepPost::class, 1);
        Mail::assertQueued(ConfirmEmailToKeepPost::class, fn (ConfirmEmailToKeepPost $mail) => $mail->hasTo($this->holder->email)
            && str_contains($mail->verificationUrl, '/verify-email/'.$this->holder->id.'/'));
        $this->assertNotNull($draft->refresh()->verify_reminded_at);
        $this->assertSame(PostStatus::ACTIVE->value, $post->refresh()->status);
    }

    public function test_a_confirmed_family_is_neither_reminded_nor_hidden(): void
    {
        Mail::fake();
        $this->holder->markEmailAsVerified();
        $post = $this->foundPost();
        $this->publishedDraft($post, hoursAgo: 50);

        $this->artisan('app:sweep-unverified-posts')->assertSuccessful();

        Mail::assertNothingQueued();
        $this->assertSame(PostStatus::ACTIVE->value, $post->refresh()->status);
    }

    public function test_after_two_days_the_post_is_hidden_and_the_bell_says_why(): void
    {
        Mail::fake();
        $post = $this->foundPost();
        $draft = $this->publishedDraft($post, hoursAgo: 49);

        $this->artisan('app:sweep-unverified-posts')->assertSuccessful();

        $post->refresh();
        $this->assertSame(PostStatus::EXPIRED->value, $post->status);
        $this->assertNotNull($draft->refresh()->hidden_unverified_at);

        $bell = $this->holder->notifications()->sole();
        $this->assertSame(InAppNotification::class, $bell->type);
        $this->assertStringContainsString('Ocultamos el aviso', $bell->data['title']);
    }

    public function test_drafts_older_than_the_lookback_are_left_alone(): void
    {
        $post = $this->foundPost();
        $this->publishedDraft($post, hoursAgo: 24 * 8);

        $this->artisan('app:sweep-unverified-posts')->assertSuccessful();

        $this->assertSame(PostStatus::ACTIVE->value, $post->refresh()->status);
    }

    public function test_confirming_shows_the_post_again_with_a_fresh_period_and_counts_it(): void
    {
        $post = $this->foundPost(['status' => PostStatus::EXPIRED->value, 'expires_at' => now()]);
        $draft = $this->publishedDraft($post, hoursAgo: 60, hidden: true);
        app(FormFunnel::class)->opened($draft->event_id, FormType::FOUND_DOG, $this->holder, FormFunnelVariant::Quick);

        $this->holder->markEmailAsVerified();
        event(new Verified($this->holder));

        $post->refresh();
        $this->assertSame(PostStatus::ACTIVE->value, $post->status);
        $this->assertTrue($post->expires_at->isFuture());
        $this->assertNull($draft->refresh()->hidden_unverified_at);
        $this->assertTrue(FormFunnelEvent::query()->where('event_id', $draft->event_id)->where('stage', FormFunnelStage::Verified)->exists());
    }

    public function test_telegram_waits_for_the_confirmation_and_goes_out_after_it(): void
    {
        Notification::fake();
        $post = $this->foundPost();
        $draft = $this->publishedDraft($post, hoursAgo: 1);

        app(BroadcastPetToChannel::class)->handle(new PetBroadcastReady($post));

        Notification::assertNothingSent();
        $this->assertNotNull($draft->refresh()->broadcast_held_at);

        $this->holder->markEmailAsVerified();
        event(new Verified($this->holder));

        Notification::assertSentOnDemand(BroadcastPetPost::class);
        $this->assertNull($draft->refresh()->broadcast_held_at);
    }

    public function test_instagram_does_not_suggest_a_case_whose_family_has_not_confirmed(): void
    {
        $post = $this->foundPost();

        $this->assertContains(
            'La cuenta que publicó todavía no confirmó su e-mail.',
            app(InstagramReadiness::class)->evaluate($post)->problems,
        );
    }

    public function test_sighting_alerts_wait_for_the_confirmation(): void
    {
        $post = LostPet::factory()->create(['user_id' => $this->holder->id, 'status' => PostStatus::ACTIVE->value]);
        $mailer = app(SightingAlertMailer::class);

        $this->assertNull($mailer->recipientFor($post));
    }

    public function test_the_draft_of_a_hidden_post_outlives_the_usual_retention(): void
    {
        $post = $this->foundPost(['status' => PostStatus::EXPIRED->value]);
        $hidden = $this->publishedDraft($post, hoursAgo: 24 * 10, hidden: true);
        $hidden->forceFill(['updated_at' => now()->subDays(PostDraft::RETENTION_DAYS + 3)])->saveQuietly();

        $this->artisan('model:prune', ['--model' => [PostDraft::class]])->assertSuccessful();

        $this->assertModelExists($hidden);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function foundPost(array $attributes = []): FoundPet
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);

        return FoundPet::factory()->create(array_merge([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => $this->holder->id,
            'status' => PostStatus::ACTIVE->value,
        ], $attributes));
    }

    private function publishedDraft(FoundPet $post, int $hoursAgo, bool $hidden = false): PostDraft
    {
        $submission = FormSubmission::factory()->create(['event_id' => $post->token, 'form_id' => 'quick-found-v1', 'user_id' => $this->holder->id]);
        $submission->reportable()->associate($post)->save();

        return PostDraft::factory()->ofType(FormType::FOUND_DOG)->ownedBy($this->holder)->create([
            'event_id' => $post->token,
            'form_submission_id' => $submission->id,
            'submitted_at' => now()->subHours($hoursAgo),
            'hidden_unverified_at' => $hidden ? now()->subHours($hoursAgo - 48) : null,
        ]);
    }
}
