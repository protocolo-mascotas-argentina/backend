<?php

namespace Tests\Feature\QuickSighting;

use App\Enums\QuickSightingFunnelStep;
use App\Http\Controllers\QuickSightingClaimController;
use App\Jobs\ProcessQuickSightseeingJob;
use App\Listeners\ClaimQuickSightingOnLogin;
use App\Listeners\ResumeQuickSightingOnVerification;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Services\Auth\PublishingIntent;
use App\Services\QuickSighting\GuestSightingClaim;
use App\Services\QuickSighting\SightingFollowup;
use App\Services\QuickSighting\SightingFunnel;
use App\Settings\QuickSightingSettings;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(GuestSightingClaim::class)]
#[CoversClass(QuickSightingClaimController::class)]
#[CoversClass(ClaimQuickSightingOnLogin::class)]
#[CoversClass(ResumeQuickSightingOnVerification::class)]
class GuestSightingClaimTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        QuickSightingSettings::fake(['liveFollowupV2' => true, 'delayMinutes' => 5]);
        Bus::fake([ProcessQuickSightseeingJob::class]);
    }

    private function guestSighting(array $attributes = []): QuickSightseeing
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => date('Ymd').'-QS-'.Str::random(20),
            'user_id' => null,
        ]);

        return QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'species' => 'DOG',
            'user_id' => null,
            ...$attributes,
        ]);
    }

    private function token(QuickSightseeing $quickSightseeing): string
    {
        return $quickSightseeing->formSubmission->event_id;
    }

    private function recordedSteps(QuickSightseeing $quickSightseeing): array
    {
        return Activity::query()
            ->where('log_name', SightingFunnel::LOG_NAME)
            ->where('subject_id', $quickSightseeing->id)
            ->pluck('event')
            ->all();
    }

    public function test_guest_report_is_remembered_in_this_browser(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);

        $response = $this->post(route('quick-sighting.store'), [
            'event_id' => $eventId,
            'pet_species' => 'DOG',
            'pet_gender' => 'M',
            'description' => 'Vi un perro marrón mediano corriendo por la calle',
            'gps_latitude' => '-34.603722',
            'gps_longitude' => '-58.381592',
            'gps_accuracy' => '10',
            'photos' => [
                UploadedFile::fake()->image('photo1.jpg', 800, 600),
                UploadedFile::fake()->image('photo2.jpg', 800, 600),
            ],
        ]);

        $response->assertOk()->assertCookie(GuestSightingClaim::COOKIE, $eventId);
        Bus::assertNotDispatched(ProcessQuickSightseeingJob::class);

        File::deleteDirectory(public_path('storage/uploads/'.$eventId));
    }

    public function test_the_browser_that_sent_it_is_asked_to_sign_in(): void
    {
        $quickSightseeing = $this->guestSighting();

        $this->withCookie(GuestSightingClaim::COOKIE, $this->token($quickSightseeing))
            ->get(route('submissions.complete', ['token' => $this->token($quickSightseeing)]))
            ->assertOk()
            ->assertViewHas('initialStatus', fn (array $status): bool => $status['phase'] === SightingFollowup::PHASE_NEEDS_ACCOUNT)
            ->assertSee('Ingresar y buscar a su familia')
            ->assertSee(route('quick-sighting.claim', ['token' => $this->token($quickSightseeing)]), false);

        $this->withCredentials()
            ->withCookie(GuestSightingClaim::COOKIE, $this->token($quickSightseeing))
            ->getJson(route('quick-sighting.followup.status', ['token' => $this->token($quickSightseeing)]))
            ->assertJsonPath('phase', SightingFollowup::PHASE_NEEDS_ACCOUNT);
    }

    public function test_someone_else_with_the_link_only_sees_it_waiting(): void
    {
        $quickSightseeing = $this->guestSighting();

        $this->getJson(route('quick-sighting.followup.status', ['token' => $this->token($quickSightseeing)]))
            ->assertJsonPath('phase', SightingFollowup::PHASE_WAITING_REVIEW);
    }

    public function test_an_old_guest_sighting_is_no_longer_claimable(): void
    {
        $quickSightseeing = $this->guestSighting();
        $quickSightseeing->forceFill(['created_at' => now()->subHours(25)])->save();

        $this->withCredentials()
            ->withCookie(GuestSightingClaim::COOKIE, $this->token($quickSightseeing))
            ->getJson(route('quick-sighting.followup.status', ['token' => $this->token($quickSightseeing)]))
            ->assertJsonPath('phase', SightingFollowup::PHASE_WAITING_REVIEW);
    }

    public function test_a_guest_tapping_sign_in_goes_to_login_and_comes_back_here(): void
    {
        $quickSightseeing = $this->guestSighting();
        $claimUrl = route('quick-sighting.claim', ['token' => $this->token($quickSightseeing)]);

        $this->withCookie(GuestSightingClaim::COOKIE, $this->token($quickSightseeing))
            ->get($claimUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', $claimUrl);

        $this->assertSame([QuickSightingFunnelStep::AccountAsked->value], $this->recordedSteps($quickSightseeing));
    }

    public function test_the_login_page_says_why_it_is_asking(): void
    {
        $quickSightseeing = $this->guestSighting();

        $this->withSession(['url.intended' => route('quick-sighting.claim', ['token' => $this->token($quickSightseeing)])])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('buscar a la familia de la mascota que viste');

        $this->assertSame(
            'buscar a la familia de la mascota que viste',
            app(PublishingIntent::class)->describe(route('quick-sighting.claim', ['token' => 'cualquiera']))
        );
    }

    public function test_logging_in_takes_the_sighting_and_starts_the_search(): void
    {
        $quickSightseeing = $this->guestSighting();
        $user = User::factory()->create();

        $this->withCookie(GuestSightingClaim::COOKIE, $this->token($quickSightseeing))
            ->post(route('login'), ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, $quickSightseeing->refresh()->user_id);
        $this->assertSame($user->id, $quickSightseeing->formSubmission->refresh()->user_id);
        Bus::assertDispatched(ProcessQuickSightseeingJob::class, fn (ProcessQuickSightseeingJob $job) => $job->quickSightseeing->is($quickSightseeing));
        $this->assertContains(QuickSightingFunnelStep::Claimed->value, $this->recordedSteps($quickSightseeing));
    }

    public function test_coming_back_signed_in_lands_on_the_followup(): void
    {
        $quickSightseeing = $this->guestSighting();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withCookie(GuestSightingClaim::COOKIE, $this->token($quickSightseeing))
            ->get(route('quick-sighting.claim', ['token' => $this->token($quickSightseeing)]))
            ->assertRedirect(route('submissions.complete', ['token' => $this->token($quickSightseeing)]));

        $this->assertSame($user->id, $quickSightseeing->refresh()->user_id);
        Bus::assertDispatchedTimes(ProcessQuickSightseeingJob::class, 1);
    }

    public function test_the_link_without_the_cookie_never_claims(): void
    {
        $quickSightseeing = $this->guestSighting();

        $this->actingAs(User::factory()->create())
            ->get(route('quick-sighting.claim', ['token' => $this->token($quickSightseeing)]))
            ->assertRedirect(route('submissions.complete', ['token' => $this->token($quickSightseeing)]));

        $this->assertNull($quickSightseeing->refresh()->user_id);
        Bus::assertNotDispatched(ProcessQuickSightseeingJob::class);
    }

    public function test_a_claimed_sighting_stays_with_its_account(): void
    {
        $owner = User::factory()->create();
        $quickSightseeing = $this->guestSighting(['user_id' => $owner->id]);
        $user = User::factory()->create();

        $this->withCookie(GuestSightingClaim::COOKIE, $this->token($quickSightseeing))
            ->post(route('login'), ['email' => $user->email, 'password' => 'password']);

        $this->assertSame($owner->id, $quickSightseeing->refresh()->user_id);
        Bus::assertNotDispatched(ProcessQuickSightseeingJob::class);
    }

    public function test_a_banned_account_does_not_take_it(): void
    {
        $quickSightseeing = $this->guestSighting();
        $user = User::factory()->create(['banned_at' => now()]);

        app(GuestSightingClaim::class)->claim(
            request()->duplicate(cookies: [GuestSightingClaim::COOKIE => $this->token($quickSightseeing)]),
            $user,
        );

        $this->assertNull($quickSightseeing->refresh()->user_id);
    }

    public function test_verifying_on_another_device_brings_them_back_to_the_followup(): void
    {
        $user = User::factory()->create();
        $quickSightseeing = $this->guestSighting(['user_id' => $user->id]);
        $this->startSession();
        request()->setLaravelSession(app('session.store'));

        (new ResumeQuickSightingOnVerification(app(GuestSightingClaim::class)))->handle(new Verified($user));

        $this->assertSame(
            route('submissions.complete', ['token' => $this->token($quickSightseeing)]),
            session('url.intended')
        );
    }
}
