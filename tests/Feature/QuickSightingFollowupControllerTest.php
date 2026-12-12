<?php

namespace Tests\Feature;

use App\Http\Controllers\QuickSightingFollowupController;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\PetSightseeing;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(QuickSightingFollowupController::class)]
class QuickSightingFollowupControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_status_returns_404_for_invalid_token(): void
    {
        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => 'invalid-token']));

        $response->assertNotFound();
        $response->assertJson(['error' => 'not_found']);
    }

    public function test_status_returns_404_for_non_qs_submission(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => 'LD',
        ]);

        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => $formSubmission->event_id]));

        $response->assertNotFound();
    }

    public function test_status_returns_processing_when_not_yet_linked(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);

        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => $eventId,
        ]);

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => null,
            'linked_post_type' => null,
        ]);

        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => $eventId]));

        $response->assertOk();
        $response->assertJson([
            'stage' => 'processing',
            'matches' => [],
        ]);
    }

    public function test_status_returns_processed_when_linked_to_seen_pet(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);

        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => $eventId,
        ]);

        $seenPet = SeenPet::factory()->create();

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
        ]);

        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => $eventId]));

        $response->assertOk();
        $response->assertJson([
            'stage' => 'processed',
            'seen_pet_id' => $seenPet->id,
            'matches' => [],
        ]);
    }

    public function test_status_returns_matches_when_sightseeings_exist(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);

        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => $eventId,
        ]);

        $seenPet = SeenPet::factory()->create();
        $lostPet = LostPet::factory()->create();

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
        ]);

        PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 85,
            'match' => 78,
            'distance' => 5.2,
            'votes_balance' => 0,
            'version' => 1,
        ]);

        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => $eventId]));

        $response->assertOk();
        $response->assertJson([
            'stage' => 'processed',
            'seen_pet_id' => $seenPet->id,
        ]);
        $response->assertJsonCount(1, 'matches');
        $response->assertJsonPath('matches.0.pet_name', $lostPet->pet_name);
        $response->assertJsonPath('matches.0.score', 85);
        $response->assertJsonPath('matches.0.match', 78);
    }

    public function test_status_returns_total_count_and_limits_to_20(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);

        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => $eventId,
        ]);

        $seenPet = SeenPet::factory()->create();

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
        ]);

        for ($i = 0; $i < 25; $i++) {
            $lostPet = LostPet::factory()->create();
            PetSightseeing::create([
                'lost_pet_id' => $lostPet->id,
                'seen_pet_id' => $seenPet->id,
                'score' => 90 - $i,
                'match' => 90 - $i,
                'distance' => $i + 1,
                'votes_balance' => 0,
                'version' => 1,
            ]);
        }

        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => $eventId]));

        $response->assertOk();
        $response->assertJsonCount(20, 'matches');
        $response->assertJsonPath('total_count', 25);
    }

    public function test_status_returns_all_matches_when_all_param_is_set(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);

        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => $eventId,
        ]);

        $seenPet = SeenPet::factory()->create();

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
        ]);

        for ($i = 0; $i < 25; $i++) {
            $lostPet = LostPet::factory()->create();
            PetSightseeing::create([
                'lost_pet_id' => $lostPet->id,
                'seen_pet_id' => $seenPet->id,
                'score' => 90 - $i,
                'match' => 90 - $i,
                'distance' => $i + 1,
                'votes_balance' => 0,
                'version' => 1,
            ]);
        }

        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => $eventId]).'?all=1');

        $response->assertOk();
        $response->assertJsonCount(25, 'matches');
    }

    public function test_status_excludes_matches_at_or_below_40_percent(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);

        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => $eventId,
        ]);

        $seenPet = SeenPet::factory()->create();

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
        ]);

        $aboveThreshold = LostPet::factory()->create();
        PetSightseeing::create([
            'lost_pet_id' => $aboveThreshold->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 85,
            'match' => 55,
            'distance' => 3,
            'votes_balance' => 0,
            'version' => 1,
        ]);

        $atThreshold = LostPet::factory()->create();
        PetSightseeing::create([
            'lost_pet_id' => $atThreshold->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 60,
            'match' => 40,
            'distance' => 5,
            'votes_balance' => 0,
            'version' => 1,
        ]);

        $belowThreshold = LostPet::factory()->create();
        PetSightseeing::create([
            'lost_pet_id' => $belowThreshold->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 50,
            'match' => 30,
            'distance' => 10,
            'votes_balance' => 0,
            'version' => 1,
        ]);

        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => $eventId]));

        $response->assertOk();
        $response->assertJsonCount(1, 'matches');
        $response->assertJsonPath('total_count', 1);
        $response->assertJsonPath('matches.0.match', 55);
    }

    public function test_status_returns_picture_field_in_matches(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);

        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => $eventId,
        ]);

        $seenPet = SeenPet::factory()->create();
        $lostPet = LostPet::factory()->create();

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
        ]);

        PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 85,
            'match' => 78,
            'distance' => 5.2,
            'votes_balance' => 0,
            'version' => 1,
        ]);

        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => $eventId]));

        $response->assertOk();
        $response->assertJsonStructure([
            'matches' => [
                ['id', 'score', 'match', 'distance', 'pet_name', 'mmn', 'thumbnail', 'picture', 'location', 'lost_at', 'url'],
            ],
        ]);
    }

    public function test_status_excludes_downvoted_matches(): void
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);

        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => $eventId,
        ]);

        $seenPet = SeenPet::factory()->create();
        $lostPet = LostPet::factory()->create();

        QuickSightseeing::factory()->create([
            'form_submission_id' => $formSubmission->id,
            'linked_post_id' => $seenPet->id,
            'linked_post_type' => SeenPet::class,
        ]);

        PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 85,
            'match' => 78,
            'distance' => 5.2,
            'votes_balance' => -1,
            'version' => 1,
        ]);

        $response = $this->getJson(route('quick-sighting.followup.status', ['token' => $eventId]));

        $response->assertOk();
        $response->assertJsonCount(0, 'matches');
    }
}
