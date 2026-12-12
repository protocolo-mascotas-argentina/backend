<?php

namespace Tests\Feature\QuickSighting;

use App\Enums\QuickSightingFunnelStep;
use App\Http\Controllers\Admin\QuickSightingSettingsController;
use App\Jobs\ScanSightingsForPostJob;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Notifications\QuickSightingDelayedTelegram;
use App\Services\QuickSighting\SightingFollowup;
use App\Services\QuickSighting\SightingFunnel;
use App\Settings\AiCreditSettings;
use App\Settings\MatchingSettings;
use App\Settings\QuickSightingSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(SightingFollowup::class)]
#[CoversClass(SightingFunnel::class)]
#[CoversClass(QuickSightingSettingsController::class)]
class SightingFollowupTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        QuickSightingSettings::fake(['liveFollowupV2' => true, 'delayMinutes' => 5]);
        Notification::fake();
    }

    private function sighting(array $attributes = []): QuickSightseeing
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => date('Ymd').'-QS-'.Str::random(20),
        ]);

        return QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'species' => 'DOG',
            ...$attributes,
        ]);
    }

    private function linkedSighting(array $attributes = []): array
    {
        $seenPet = SeenPet::factory()->create();

        $quickSightseeing = $this->sighting([
            'user_id' => User::factory()->create()->id,
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
            'linked_at' => now(),
            ...$attributes,
        ]);

        return [$quickSightseeing, $seenPet];
    }

    private function pair(SeenPet $seenPet, int $match, array $lostPet = []): PetSightseeing
    {
        return PetSightseeing::create([
            'lost_pet_id' => LostPet::factory()->create($lostPet)->id,
            'seen_pet_id' => $seenPet->id,
            'score' => $match,
            'match' => $match,
            'distance' => 2.5,
            'votes_balance' => 0,
            'version' => 1,
        ]);
    }

    private function followupStatus(QuickSightseeing $quickSightseeing): array
    {
        return $this->getJson(route('quick-sighting.followup.status', ['token' => $quickSightseeing->formSubmission->event_id]))
            ->assertOk()
            ->json();
    }

    private function recordedSteps(QuickSightseeing $quickSightseeing): array
    {
        return Activity::query()
            ->where('log_name', SightingFunnel::LOG_NAME)
            ->where('subject_id', $quickSightseeing->id)
            ->pluck('event')
            ->all();
    }

    public function test_switch_on_shows_the_new_followup_page_and_counts_one_open(): void
    {
        $quickSightseeing = $this->sighting(['user_id' => User::factory()->create()->id]);
        $url = route('submissions.complete', ['token' => $quickSightseeing->formSubmission->event_id]);

        $this->get($url)->assertOk()->assertViewIs('quick-sighting.followup')->assertSee('Buscando a su familia');
        $this->get($url)->assertOk();

        $this->assertSame([QuickSightingFunnelStep::PageOpened->value], $this->recordedSteps($quickSightseeing));
    }

    public function test_a_fresh_offer_to_hold_prefills_the_this_is_it_form(): void
    {
        $quickSightseeing = $this->sighting(['user_id' => User::factory()->create()->id, 'can_hold_soon' => true]);
        $url = route('submissions.complete', ['token' => $quickSightseeing->formSubmission->event_id]);

        $this->get($url)->assertViewHas('offersToHold', true);

        $quickSightseeing->forceFill(['created_at' => now()->subMinutes(31)])->save();

        $this->get($url)->assertViewHas('offersToHold', false);
    }

    public function test_switch_off_keeps_the_old_page_and_still_counts_the_open(): void
    {
        QuickSightingSettings::fake(['liveFollowupV2' => false, 'delayMinutes' => 5]);
        $quickSightseeing = $this->sighting();

        $this->get(route('submissions.complete', ['token' => $quickSightseeing->formSubmission->event_id]))
            ->assertOk()
            ->assertViewIs('quick-sighting.complete');

        $this->assertSame([QuickSightingFunnelStep::PageOpened->value], $this->recordedSteps($quickSightseeing));
    }

    public function test_page_leads_with_recognition_and_hides_free_credits(): void
    {
        AiCreditSettings::fake([...app(AiCreditSettings::class)->toArray(), 'enforced' => false, 'sightingRewardCredits' => 5]);
        $quickSightseeing = $this->sighting(['user_id' => User::factory()->create()->id]);

        $this->get(route('submissions.complete', ['token' => $quickSightseeing->formSubmission->event_id]))
            ->assertSee('te lo reconocemos')
            ->assertDontSee('créditos por haberlo reportado');
    }

    public function test_page_names_credits_when_they_are_enforced(): void
    {
        AiCreditSettings::fake([...app(AiCreditSettings::class)->toArray(), 'enforced' => true, 'sightingRewardCredits' => 5]);
        $quickSightseeing = $this->sighting(['user_id' => User::factory()->create()->id]);

        $this->get(route('submissions.complete', ['token' => $quickSightseeing->formSubmission->event_id]))
            ->assertSee('recibís 5 créditos por haberlo reportado');
    }

    public function test_guest_sighting_waits_for_the_team_without_pinging_it(): void
    {
        $quickSightseeing = $this->sighting(['user_id' => null]);
        $quickSightseeing->forceFill(['created_at' => now()->subHour()])->save();

        $this->assertSame(SightingFollowup::PHASE_WAITING_REVIEW, $this->followupStatus($quickSightseeing)['phase']);
        Notification::assertNothingSent();
    }

    public function test_fresh_sighting_is_being_analyzed(): void
    {
        $quickSightseeing = $this->sighting(['user_id' => User::factory()->create()->id]);

        $status = $this->followupStatus($quickSightseeing);

        $this->assertSame(SightingFollowup::PHASE_ANALYZING, $status['phase']);
        $this->assertSame('processing', $status['stage']);
    }

    public function test_late_sighting_admits_the_delay_and_pings_the_team_once(): void
    {
        $quickSightseeing = $this->sighting(['user_id' => User::factory()->create()->id]);
        $quickSightseeing->forceFill(['created_at' => now()->subMinutes(6)])->save();

        $this->assertSame(SightingFollowup::PHASE_DELAYED, $this->followupStatus($quickSightseeing)['phase']);
        $this->assertSame(SightingFollowup::PHASE_DELAYED, $this->followupStatus($quickSightseeing)['phase']);

        Notification::assertSentOnDemandTimes(QuickSightingDelayedTelegram::class, 1);
        $this->assertNotNull($quickSightseeing->fresh()->delay_reported_at);
    }

    public function test_linked_sighting_is_comparing_until_the_scan_is_stamped(): void
    {
        MatchingSettings::fake([...app(MatchingSettings::class)->toArray(), 'matchThreshold' => 80]);
        [$quickSightseeing, $seenPet] = $this->linkedSighting();
        $this->pair($seenPet, 85, ['reward_optin' => true]);
        $this->pair($seenPet, 55);
        $this->pair($seenPet, 30);

        $status = $this->followupStatus($quickSightseeing);

        $this->assertSame(SightingFollowup::PHASE_COMPARING, $status['phase']);
        $this->assertSame('processed', $status['stage']);
        $this->assertSame(3, $status['compared_count']);
        $this->assertSame(2, $status['total_count']);
        $this->assertTrue($status['matches'][0]['close']);
        $this->assertTrue($status['matches'][0]['reward_offered']);
        $this->assertFalse($status['matches'][1]['close']);
        $this->assertFalse($status['matches'][1]['reward_offered']);
        $this->assertStringContainsString('avistaje='.$quickSightseeing->formSubmission->event_id, $status['matches'][0]['url']);
        $this->assertNotContains(QuickSightingFunnelStep::ResultsShown->value, $this->recordedSteps($quickSightseeing));
    }

    public function test_scanned_sighting_is_done_and_counts_results_shown(): void
    {
        [$quickSightseeing, $seenPet] = $this->linkedSighting(['scanned_at' => now()]);
        $this->pair($seenPet, 85);

        $this->assertSame(SightingFollowup::PHASE_DONE, $this->followupStatus($quickSightseeing)['phase']);
        $this->assertContains(QuickSightingFunnelStep::ResultsShown->value, $this->recordedSteps($quickSightseeing));
    }

    public function test_scanned_sighting_without_matches_is_done_without_results_shown(): void
    {
        [$quickSightseeing] = $this->linkedSighting(['scanned_at' => now()]);

        $status = $this->followupStatus($quickSightseeing);

        $this->assertSame(SightingFollowup::PHASE_DONE, $status['phase']);
        $this->assertSame([], $status['matches']);
        $this->assertSame([], $this->recordedSteps($quickSightseeing));
    }

    public function test_old_link_without_stamp_counts_as_compared(): void
    {
        [$quickSightseeing] = $this->linkedSighting(['linked_at' => now()->subHour()]);

        $this->assertSame(SightingFollowup::PHASE_DONE, $this->followupStatus($quickSightseeing)['phase']);
    }

    public function test_sighting_linked_by_staff_to_a_lost_case_points_to_it(): void
    {
        $lostPet = LostPet::factory()->create();
        $quickSightseeing = $this->sighting([
            'user_id' => User::factory()->create()->id,
            'linked_post_id' => $lostPet->id,
            'linked_post_type' => LostPet::class,
            'linked_at' => now(),
        ]);

        $status = $this->followupStatus($quickSightseeing);

        $this->assertSame(SightingFollowup::PHASE_LINKED_CASE, $status['phase']);
        $this->assertSame(route('pet.profile', $lostPet->petable_id), $status['case_url']);
        $this->assertSame([], $status['matches']);
    }

    public function test_scan_job_stamps_the_sighting_once(): void
    {
        [$quickSightseeing, $seenPet] = $this->linkedSighting();

        ScanSightingsForPostJob::dispatchSync($seenPet);
        $firstStamp = $quickSightseeing->fresh()->scanned_at;
        $this->travel(10)->minutes();
        ScanSightingsForPostJob::dispatchSync($seenPet);

        $this->assertNotNull($firstStamp);
        $this->assertTrue($firstStamp->equalTo($quickSightseeing->fresh()->scanned_at));
        $this->assertSame([QuickSightingFunnelStep::ScanFinished->value], $this->recordedSteps($quickSightseeing));
        Notification::assertNothingSent();
    }

    public function test_scan_rings_the_sighter_when_they_were_told_about_a_delay(): void
    {
        [$quickSightseeing, $seenPet] = $this->linkedSighting(['delay_reported_at' => now()->subMinute()]);

        app(SightingFollowup::class)->markScanned($seenPet);

        Notification::assertSentTo($quickSightseeing->user, InAppNotification::class);
    }

    public function test_opening_a_match_from_the_followup_is_counted(): void
    {
        [$quickSightseeing, $seenPet] = $this->linkedSighting(['scanned_at' => now()]);
        $pair = $this->pair($seenPet, 85);

        $this->get(route('pet.sightseeings.show', ['petSightseeing' => $pair->id, 'avistaje' => 'otro-token']))->assertOk();
        $this->assertSame([], $this->recordedSteps($quickSightseeing));

        $this->get(route('pet.sightseeings.show', ['petSightseeing' => $pair->id, 'avistaje' => $quickSightseeing->formSubmission->event_id]))->assertOk();
        $this->assertSame([QuickSightingFunnelStep::MatchOpened->value], $this->recordedSteps($quickSightseeing));
    }

    public function test_form_sets_the_expectation_only_when_switched_on(): void
    {
        $this->get(route('quick-sighting.create'))->assertOk()->assertSee('Enviar y buscar a su familia')->assertSee('quedate un minuto')
            ->assertSee('<body class="mm-v2">', false)
            ->assertDontSee('from-amber-50 via-orange-50', false)
            ->assertSee('class="qs-icon"', false)
            ->assertDontSee('📷')
            ->assertDontSee('🐕');

        QuickSightingSettings::fake(['liveFollowupV2' => false, 'delayMinutes' => 5]);

        $this->get(route('quick-sighting.create'))->assertOk()->assertSee('Enviar reporte')->assertDontSee('quedate un minuto')
            ->assertDontSee('<body class="mm-v2">', false);
    }

    public function test_funnel_counts_each_sighting_once_per_step(): void
    {
        $funnel = app(SightingFunnel::class);
        $first = $this->sighting();
        $second = $this->sighting();

        $funnel->record($first, QuickSightingFunnelStep::Submitted);
        $funnel->record($first, QuickSightingFunnelStep::Submitted);
        $funnel->record($second, QuickSightingFunnelStep::Submitted);
        $funnel->record($second, QuickSightingFunnelStep::PageOpened);

        $counts = $funnel->counts();

        $this->assertGreaterThanOrEqual(2, $counts['submitted']['count']);
        $this->assertSame(
            2,
            Activity::query()->where('log_name', SightingFunnel::LOG_NAME)->where('event', 'submitted')->whereIn('subject_id', [$first->id, $second->id])->count()
        );
    }

    public function test_staff_with_system_permission_can_switch_it(): void
    {
        $user = User::factory()->create();
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        $this->actingAs($user)->get(route('admin.quick-sighting-settings.index'))->assertOk()->assertSee('Embudo del seguimiento');

        $this->actingAs($user)
            ->put(route('admin.quick-sighting-settings.update'), ['live_followup_v2' => '0', 'delay_minutes' => 8])
            ->assertRedirect(route('admin.quick-sighting-settings.index'));

        $settings = app(QuickSightingSettings::class);
        $this->assertFalse($settings->liveFollowupV2);
        $this->assertSame(8, $settings->delayMinutes);
    }

    public function test_others_cannot_open_the_switch(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.quick-sighting-settings.index'))
            ->assertForbidden();
    }
}
