<?php

namespace Tests\Feature\Seguimiento;

use App\Http\Controllers\Seguimiento\SeguimientoApiController;
use App\Http\Requests\Seguimiento\UpdatesRequest;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\PageHit;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Seguimiento\UpdatesAggregator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(SeguimientoApiController::class)]
#[CoversClass(UpdatesAggregator::class)]
#[CoversClass(UpdatesRequest::class)]
class UpdatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_returns_empty_when_no_pets_provided(): void
    {
        $response = $this->getJson('/api/seguimiento/updates?pets=');

        $response->assertOk();
        $response->assertJsonStructure(['server_time', 'pets']);
    }

    public function test_returns_comments_for_anonymous_user(): void
    {
        $pet = $this->makeLostPet();

        $pet->comments()->create([
            'comment' => 'Lo vi en la plaza',
            'is_approved' => true,
        ]);

        $response = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since=".now()->subDay()->toIso8601String());

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.counts.comments", 1);
        $response->assertJsonPath("pets.{$pet->id}.summary.is_owner", false);
    }

    public function test_messages_hidden_from_anonymous_visible_to_owner(): void
    {
        /** @var User $owner */
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner);

        $lostPet = $pet->lostPet;
        $lostPet->messages()->create([
            'name' => 'Reportante',
            'body' => 'Tengo información',
        ]);

        $since = now()->subDay()->toIso8601String();

        $anonResp = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since={$since}");
        $anonResp->assertOk();
        $anonResp->assertJsonPath("pets.{$pet->id}.counts.messages", 0);

        Cache::flush();

        $ownerResp = $this->actingAs($owner)->getJson("/api/seguimiento/updates?pets={$pet->id}&since={$since}");
        $ownerResp->assertOk();
        $ownerResp->assertJsonPath("pets.{$pet->id}.counts.messages", 1);
        $ownerResp->assertJsonPath("pets.{$pet->id}.summary.is_owner", true);
    }

    public function test_since_filter_excludes_old_events(): void
    {
        $pet = $this->makeLostPet();

        $comment = $pet->comments()->create([
            'comment' => 'Antiguo',
            'is_approved' => true,
        ]);
        $comment->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->save();

        $response = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since=".now()->subDay()->toIso8601String());

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.counts.comments", 0);
    }

    public function test_returns_matches_for_lost_pet(): void
    {
        $pet = $this->makeLostPet();
        $foundPet = $this->makeFoundPet();

        PetComparison::create([
            'lost_pet_id' => $pet->lostPet->id,
            'found_pet_id' => $foundPet->foundPet->id,
            'match' => 90,
            'score' => 400,
            'distance' => 3,
            'version' => 6,
            'votes_balance' => 2,
        ]);

        $response = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since=".now()->subDay()->toIso8601String());

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.counts.matches", 1);
    }

    public function test_hides_matches_without_positive_votes_balance(): void
    {
        $pet = $this->makeLostPet();
        $foundPet = $this->makeFoundPet();

        PetComparison::create([
            'lost_pet_id' => $pet->lostPet->id,
            'found_pet_id' => $foundPet->foundPet->id,
            'match' => 90,
            'score' => 400,
            'distance' => 3,
            'version' => 6,
            'votes_balance' => 0,
        ]);

        $response = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since=".now()->subDay()->toIso8601String());

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.counts.matches", 0);
    }

    public function test_hides_sightings_without_positive_votes_balance(): void
    {
        $pet = $this->makeLostPet();
        $seenPet = $this->makeSeenPet();

        PetSightseeing::create([
            'lost_pet_id' => $pet->lostPet->id,
            'seen_pet_id' => $seenPet->seenPet->id,
            'match' => 85,
            'score' => 400,
            'distance' => 2.5,
            'version' => 6,
            'votes_balance' => 0,
        ]);

        $response = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since=".now()->subDay()->toIso8601String());

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.counts.sightings", 0);
    }

    public function test_returns_discarded_records_for_no_match_review(): void
    {
        $pet = $this->makeLostPet();
        $foundPet = $this->makeFoundPet();
        $seenPet = $this->makeSeenPet();

        PetComparison::create([
            'lost_pet_id' => $pet->lostPet->id,
            'found_pet_id' => $foundPet->foundPet->id,
            'match' => 62,
            'score' => 280,
            'distance' => 4,
            'version' => 6,
            'votes_balance' => 0,
        ]);

        PetSightseeing::create([
            'lost_pet_id' => $pet->lostPet->id,
            'seen_pet_id' => $seenPet->seenPet->id,
            'match' => 65,
            'score' => 300,
            'distance' => 3.2,
            'version' => 6,
            'votes_balance' => -1,
        ]);

        $response = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since=".now()->subDay()->toIso8601String());

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.discarded.total", 2);
        $response->assertJsonCount(2, "pets.{$pet->id}.discarded.items");
    }

    public function test_caps_pets_at_20(): void
    {
        $ids = [];
        for ($i = 0; $i < 25; $i++) {
            $ids[] = $this->makeLostPet()->id;
        }

        $response = $this->getJson('/api/seguimiento/updates?pets='.implode(',', $ids).'&since='.now()->subDay()->toIso8601String());

        $response->assertOk();
        $payload = $response->json('pets');
        $this->assertLessThanOrEqual(20, count($payload));
    }

    public function test_does_not_flag_expiring_soon_when_far_in_future(): void
    {
        $pet = $this->makeLostPet();
        $pet->lostPet->forceFill(['expires_at' => now()->addDays(30)])->save();

        $since = now()->subDay()->toIso8601String();
        $response = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since={$since}");

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.summary.is_expiring_soon", false);
        $response->assertJsonPath("pets.{$pet->id}.summary.is_expired", false);
        $response->assertJsonPath("pets.{$pet->id}.counts.expiry", 0);
    }

    public function test_flags_expiring_soon_within_threshold(): void
    {
        $pet = $this->makeLostPet();
        $pet->lostPet->forceFill(['expires_at' => now()->addDays(2)])->save();

        $since = now()->subDay()->toIso8601String();
        $response = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since={$since}");

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.summary.is_expiring_soon", true);
        $response->assertJsonPath("pets.{$pet->id}.summary.is_expired", false);
        $response->assertJsonPath("pets.{$pet->id}.counts.expiry", 1);
    }

    public function test_flags_expired_when_in_past(): void
    {
        $pet = $this->makeLostPet();
        $pet->lostPet->forceFill(['expires_at' => now()->subDay()])->save();

        $since = now()->subDays(3)->toIso8601String();
        $response = $this->getJson("/api/seguimiento/updates?pets={$pet->id}&since={$since}");

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.summary.is_expired", true);
        $response->assertJsonPath("pets.{$pet->id}.summary.is_expiring_soon", false);
        $response->assertJsonPath("pets.{$pet->id}.counts.expiry", 1);
    }

    public function test_returns_tracking_stats_for_owner(): void
    {
        // Freeze to mid-week so a "yesterday" hit stays inside the current week
        // (startOfWeek) regardless of which weekday the suite runs on.
        $this->travelTo(now()->startOfWeek()->addDays(3)->setTime(12, 0));

        /** @var User $owner */
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner);

        PageHit::create([
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'hit_at' => now()->subDays(10),
            'identifier' => "pet_profile_{$pet->id}",
        ]);

        PageHit::create([
            'user_id' => $owner->id,
            'ip_address' => '127.0.0.1',
            'hit_at' => now()->subDay(),
            'identifier' => "pet_profile_{$pet->id}",
        ]);

        activity()
            ->performedOn($pet)
            ->log('Solicita datos de contacto');

        Activity::query()
            ->latest('id')
            ->first()
            ?->forceFill([
                'created_at' => now()->subDays(10),
                'updated_at' => now()->subDays(10),
            ])
            ?->save();

        activity()
            ->performedOn($pet)
            ->log('Solicita datos de contacto');

        $since = now()->subDay()->toIso8601String();
        $response = $this->actingAs($owner)->getJson("/api/seguimiento/updates?pets={$pet->id}&since={$since}");

        $response->assertOk();
        $response->assertJsonPath("pets.{$pet->id}.summary.tracking.total.visits", 2);
        $response->assertJsonPath("pets.{$pet->id}.summary.tracking.total.clicks", 2);
        $response->assertJsonPath("pets.{$pet->id}.summary.tracking.week.visits", 1);
        $response->assertJsonPath("pets.{$pet->id}.summary.tracking.week.clicks", 1);
    }

    private function makeLostPet(?User $owner = null): Pet
    {
        $pet = Pet::factory()->create();
        LostPet::factory()->create([
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner?->id ?? User::factory()->create()->id,
        ]);

        return $pet->fresh()->load('lostPet');
    }

    private function makeFoundPet(): Pet
    {
        $pet = Pet::factory()->create();
        FoundPet::factory()->create([
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        return $pet->fresh()->load('foundPet');
    }

    private function makeSeenPet(): Pet
    {
        $pet = Pet::factory()->create();
        SeenPet::factory()->create([
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        return $pet->fresh()->load('seenPet');
    }
}
