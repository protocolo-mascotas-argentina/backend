<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class SightseeingVoteRouteRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function createSightseeing(): PetSightseeing
    {
        $lostPet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ]);

        $seenPet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
        ]);

        $lostPost = LostPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'lost_at' => now()->subDays(5),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create()->id,
            'petable_id' => $lostPet->id,
            'petable_type' => Pet::class,
        ]);

        $seenPost = SeenPet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'seen_at' => now()->subDays(3),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create()->id,
            'petable_id' => $seenPet->id,
            'petable_type' => Pet::class,
        ]);

        return PetSightseeing::create([
            'lost_pet_id' => $lostPost->id,
            'seen_pet_id' => $seenPost->id,
            'match' => 85,
            'score' => 42,
            'distance' => 2.5,
            'votes_balance' => 0,
            'version' => 1,
        ]);
    }

    public function test_authenticated_sightseeing_index_renders_vote_script(): void
    {
        $this->createSightseeing();

        config(['biz.match-treshold' => 80]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('pet.sightseeings.index'));

        $response->assertStatus(200);
        $response->assertSee(route('pet.sightseeings.upvote', ['petSightseeing' => '__ID__']), false);
    }

    public function test_authenticated_sightseeing_show_renders_vote_script(): void
    {
        $sightseeing = $this->createSightseeing();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('pet.sightseeings.show', $sightseeing));

        $response->assertStatus(200);
        $response->assertSee(route('pet.sightseeings.upvote', ['petSightseeing' => '__ID__']), false);
    }

    public function test_authenticated_seen_pet_profile_renders_vote_script(): void
    {
        $sightseeing = $this->createSightseeing();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $sightseeing->seenPet->petable));

        $response->assertStatus(200);
        $response->assertSee(route('pet.sightseeings.upvote', ['petSightseeing' => '__ID__']), false);
    }
}
