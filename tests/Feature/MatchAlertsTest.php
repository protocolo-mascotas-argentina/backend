<?php

namespace Tests\Feature;

use App\Ai\Agents\PetPhotoViewAgent;
use App\Enums\MatchAlertReason;
use App\Enums\MediaCategory;
use App\Events\PetMatchDetected;
use App\Events\PetSightingMatchDetected;
use App\Jobs\ScoreEnginePhotoSimilarityJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetPhotoSimilarity;
use App\Models\PetPhotoSimilarityRun;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\EnginePhotoCapReached;
use App\Services\Comparison\EnginePhotoCheck;
use App\Services\Comparison\MatchAlerter;
use App\Services\MatchCase\MatchCaseGate;
use App\Services\Media\MediaClassification;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * A pair alerts once, the first time it qualifies: structurally over the
 * threshold, or just below it with photos that look alike. Photos only ever
 * escalate, and the engine pays for them within a daily budget.
 */
#[CoversClass(MatchAlerter::class)]
#[CoversClass(EnginePhotoCheck::class)]
#[CoversClass(ScoreEnginePhotoSimilarityJob::class)]
#[CoversClass(MatchCaseGate::class)]
class MatchAlertsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        MatchingSettings::fake([
            'matchThreshold' => 80,
            'urgentSightingHours' => 72,
            'photoEscalationScore' => 0.80,
            'sightingPhotoDailyCap' => 2,
            'comparisonPhotoDailyCap' => 1,
        ]);

        config([
            'biz.photo_similarity.enabled' => true,
            'biz.photo_similarity.embedding_model' => 'gemini-embedding-2',
            'biz.photo_similarity.embedding_dimensions' => 4,
            'services.telegram-bot-api.chat_id' => '123',
        ]);
    }

    public function test_a_structural_match_over_the_threshold_alerts(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        $sighting = $this->makeSighting(match: 90);

        $this->assertTrue(app(MatchAlerter::class)->evaluate($sighting));

        $sighting->refresh();
        $this->assertNotNull($sighting->notified_at);
        $this->assertSame(MatchAlertReason::Structural, $sighting->alert_reason);
        Event::assertDispatched(PetSightingMatchDetected::class);
    }

    public function test_a_pair_alerts_only_once(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        $sighting = $this->makeSighting(match: 90);

        app(MatchAlerter::class)->evaluate($sighting);
        $this->assertFalse(app(MatchAlerter::class)->evaluate($sighting->fresh()));

        Event::assertDispatchedTimes(PetSightingMatchDetected::class, 1);
    }

    public function test_alike_photos_escalate_a_pair_just_below_the_threshold(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        $sighting = $this->makeSighting(match: 70);
        $this->recordPhotoScore($sighting, 0.91);

        $this->assertTrue(app(MatchAlerter::class)->evaluate($sighting));

        $sighting->refresh();
        $this->assertSame(MatchAlertReason::Photo, $sighting->alert_reason);
        $this->assertTrue($sighting->isPhotoEscalated());
        $this->assertEqualsWithDelta(0.91, $sighting->photo_score, 0.0001);
    }

    public function test_photos_below_the_escalation_score_do_not_escalate(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        $sighting = $this->makeSighting(match: 70);
        $this->recordPhotoScore($sighting, 0.60);

        $this->assertFalse(app(MatchAlerter::class)->evaluate($sighting));
        Event::assertNotDispatched(PetSightingMatchDetected::class);
    }

    public function test_photos_cannot_escalate_a_pair_below_the_floor(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        $sighting = $this->makeSighting(match: 50);
        $this->recordPhotoScore($sighting, 0.99);

        $this->assertFalse(app(MatchAlerter::class)->evaluate($sighting));
    }

    public function test_unlike_photos_never_hold_back_a_structural_alert(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        $sighting = $this->makeSighting(match: 90);
        $this->recordPhotoScore($sighting, 0.10);

        $this->assertTrue(app(MatchAlerter::class)->evaluate($sighting));
        $this->assertSame(MatchAlertReason::Structural, $sighting->fresh()->alert_reason);
    }

    public function test_a_stale_sighting_does_not_alert(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        $sighting = $this->makeSighting(match: 95, seenAt: now()->subDays(4));

        $this->assertFalse(app(MatchAlerter::class)->evaluate($sighting));
    }

    public function test_pairs_photos_cannot_decide_skip_loading_photo_scores(): void
    {
        Event::fake([PetSightingMatchDetected::class]);
        $stale = $this->makeSighting(match: 75, seenAt: now()->subDays(4));
        $belowFloor = $this->makeSighting(match: 50);

        $this->assertFalse(app(MatchAlerter::class)->evaluate($stale));
        $this->assertFalse(app(MatchAlerter::class)->evaluate($belowFloor));

        $this->assertFalse($stale->relationLoaded('counterpartPhotoSimilarities'));
        $this->assertFalse($belowFloor->relationLoaded('counterpartPhotoSimilarities'));
    }

    public function test_photo_escalation_applies_to_lost_vs_found_comparisons_too(): void
    {
        Event::fake([PetMatchDetected::class]);
        $comparison = $this->makeComparison(match: 70);
        $this->recordPhotoScore($comparison, 0.88);

        $this->assertTrue(app(MatchAlerter::class)->evaluate($comparison));
        $this->assertSame(MatchAlertReason::Photo, $comparison->fresh()->alert_reason);
        Event::assertDispatched(PetMatchDetected::class);
    }

    public function test_the_photo_check_queues_one_engine_run_per_post(): void
    {
        Queue::fake([ScoreEnginePhotoSimilarityJob::class]);
        $sighting = $this->makeSighting(match: 70);

        $check = app(EnginePhotoCheck::class);

        $this->assertTrue($check->requestFor($sighting));
        $this->assertFalse($check->requestFor($sighting));

        Queue::assertPushed(ScoreEnginePhotoSimilarityJob::class, 1);
        $this->assertSame(1, $check->usedToday('sighting'));
    }

    public function test_the_photo_check_skips_implausible_stale_or_scored_pairs(): void
    {
        Queue::fake([ScoreEnginePhotoSimilarityJob::class]);
        $check = app(EnginePhotoCheck::class);

        $this->assertFalse($check->requestFor($this->makeSighting(match: 40)));
        $this->assertFalse($check->requestFor($this->makeSighting(match: 90, seenAt: now()->subDays(5))));

        $scored = $this->makeSighting(match: 85);
        $this->recordPhotoScore($scored, 0.5);
        $this->assertFalse($check->requestFor($scored));

        Queue::assertNothingPushed();
    }

    public function test_the_photo_check_respects_the_feature_switch(): void
    {
        Queue::fake([ScoreEnginePhotoSimilarityJob::class]);
        config(['biz.photo_similarity.enabled' => false]);

        $this->assertFalse(app(EnginePhotoCheck::class)->requestFor($this->makeSighting(match: 70)));
        Queue::assertNothingPushed();
    }

    public function test_the_daily_cap_stops_spending_and_warns_once(): void
    {
        Queue::fake([ScoreEnginePhotoSimilarityJob::class]);
        Notification::fake();

        $check = app(EnginePhotoCheck::class);

        $this->assertTrue($check->requestFor($this->makeComparison(match: 70)));
        $this->assertFalse($check->requestFor($this->makeComparison(match: 70)));
        $this->assertFalse($check->requestFor($this->makeComparison(match: 70)));

        Queue::assertPushed(ScoreEnginePhotoSimilarityJob::class, 1);
        Notification::assertSentOnDemandTimes(EnginePhotoCapReached::class, 1);
    }

    public function test_the_sighting_budget_is_separate_from_the_comparison_budget(): void
    {
        Queue::fake([ScoreEnginePhotoSimilarityJob::class]);
        Notification::fake();

        $check = app(EnginePhotoCheck::class);

        $this->assertTrue($check->requestFor($this->makeComparison(match: 70)));
        $this->assertTrue($check->requestFor($this->makeSighting(match: 70)));
        $this->assertTrue($check->requestFor($this->makeSighting(match: 70)));
        $this->assertFalse($check->requestFor($this->makeSighting(match: 70)));

        Queue::assertPushed(ScoreEnginePhotoSimilarityJob::class, 3);
    }

    public function test_an_engine_run_scores_an_unsupported_sighting_and_escalates_its_pair(): void
    {
        Storage::fake('public');
        config(['media-library.disk_name' => 'public']);
        Event::fake([PetSightingMatchDetected::class]);

        $sighting = $this->makeSighting(match: 70);
        $this->attachPhoto($sighting->lostPet->petable);
        $this->attachPhoto($sighting->seenPet->petable);

        PetPhotoViewAgent::fake([
            ['pet_visible' => true, 'view' => 'face', 'confidence' => 9],
            ['pet_visible' => true, 'view' => 'face', 'confidence' => 9],
        ]);
        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        ScoreEnginePhotoSimilarityJob::dispatchSync($sighting->seenPet);

        $this->assertDatabaseHas('pet_photo_similarity_runs', [
            'post_id' => $sighting->seen_pet_id,
            'source' => PetPhotoSimilarityRun::SOURCE_ENGINE,
        ]);
        $this->assertSame(MatchAlertReason::Photo, $sighting->fresh()->alert_reason);
        Event::assertDispatched(PetSightingMatchDetected::class);
    }

    public function test_an_engine_run_skips_inactive_posts(): void
    {
        $sighting = $this->makeSighting(match: 70);
        $sighting->seenPet->update(['status' => PostStatus::EXPIRED->value]);

        PetPhotoViewAgent::fake();
        Embeddings::fake();

        ScoreEnginePhotoSimilarityJob::dispatchSync($sighting->seenPet->fresh());

        Embeddings::assertNothingGenerated();
    }

    public function test_a_photo_escalated_comparison_can_enter_a_match_case_below_the_threshold(): void
    {
        $comparison = $this->makeComparison(match: 70);
        $comparison->update(['votes_balance' => 5, 'alert_reason' => MatchAlertReason::Photo->value]);
        $this->upvoteByStrangers($comparison, 3);

        $this->assertTrue(app(MatchCaseGate::class)->isEligible($comparison->fresh()));
    }

    public function test_a_plain_comparison_below_the_threshold_stays_out_of_match_cases(): void
    {
        $comparison = $this->makeComparison(match: 70);
        $comparison->update(['votes_balance' => 5]);
        $this->upvoteByStrangers($comparison, 3);

        $this->assertFalse(app(MatchCaseGate::class)->isEligible($comparison->fresh()));
    }

    private function makeSighting(int $match, mixed $seenAt = null): PetSightseeing
    {
        $lostPet = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => Pet::factory(),
            'petable_type' => Pet::class,
        ]);
        $seenPet = SeenPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'seen_at' => $seenAt ?? now()->subHours(3),
        ]);

        return PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => $match * 10,
            'match' => $match,
            'version' => 6,
            'distance' => 2,
        ])->load(['lostPet', 'seenPet']);
    }

    private function makeComparison(int $match): PetComparison
    {
        $lostPet = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => Pet::factory(),
            'petable_type' => Pet::class,
            'user_id' => User::factory(),
        ]);
        $foundPet = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => $match * 10,
            'match' => $match,
            'version' => 6,
            'distance' => 2,
        ]);
    }

    private function recordPhotoScore(PetComparison|PetSightseeing $pair, float $score): void
    {
        $counterpart = $pair instanceof PetComparison ? $pair->foundPet : $pair->seenPet;

        PetPhotoSimilarity::create([
            'lost_pet_id' => $pair->lost_pet_id,
            'counterpart_type' => $counterpart->getMorphClass(),
            'counterpart_id' => $counterpart->getKey(),
            'model' => 'gemini-embedding-2',
            'score' => $score,
        ]);

        $pair->unsetRelation('counterpartPhotoSimilarities');
    }

    private function upvoteByStrangers(PetComparison $comparison, int $count): void
    {
        User::factory()->count($count)->create()->each(fn (User $user) => $user->upVote($comparison));
    }

    private function attachPhoto(Pet $pet): void
    {
        $image = imagecreatetruecolor(20, 20);
        imagefill($image, 0, 0, imagecolorallocate($image, 120, 80, 40));
        ob_start();
        imagejpeg($image, null, 85);
        $content = ob_get_clean();
        imagedestroy($image);

        $pet->addMediaFromString($content)
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->withCustomProperties([MediaClassification::KEY_CATEGORY => MediaCategory::PetPhoto->value])
            ->toMediaCollection('photos');

        $pet->unsetRelation('media');
    }
}
