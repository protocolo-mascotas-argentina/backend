<?php

namespace Tests\Feature;

use App\Events\PetAdopted;
use App\Events\PetDeceased;
use App\Events\PostDesisted;
use App\Listeners\CloseComparisons;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CloseComparisons::class)]
class CloseComparisonsTest extends TestCase
{
    use RefreshDatabase;

    private function comparison(LostPet $lostPet, FoundPet $foundPet): PetComparison
    {
        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 100,
            'match' => 90,
            'version' => 6,
            'distance' => 5,
        ]);
    }

    private function sightseeing(LostPet $lostPet, SeenPet $seenPet): PetSightseeing
    {
        return PetSightseeing::create([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 100,
            'match' => 90,
            'version' => 6,
            'distance' => 5,
        ]);
    }

    public function test_desisted_lost_post_closes_its_comparisons_and_sightseeings(): void
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create();
        $lostPet = LostPet::factory()->create(['petable_id' => $pet->id, 'petable_type' => Pet::class]);
        $foundPet = FoundPet::factory()->create();
        $seenPet = SeenPet::factory()->create();

        $comparison = $this->comparison($lostPet, $foundPet);
        $sightseeing = $this->sightseeing($lostPet, $seenPet);

        event(new PostDesisted($user, $pet, $lostPet));

        $this->assertModelMissing($comparison);
        $this->assertModelMissing($sightseeing);
    }

    public function test_adopted_found_post_closes_only_its_comparisons(): void
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create();
        $foundPet = FoundPet::factory()->create(['petable_id' => $pet->id, 'petable_type' => Pet::class]);
        $lostPet = LostPet::factory()->create();
        $otherLost = LostPet::factory()->create();
        $otherFound = FoundPet::factory()->create();

        $comparison = $this->comparison($lostPet, $foundPet);
        $unrelated = $this->comparison($otherLost, $otherFound);

        event(new PetAdopted($user, $pet, $foundPet));

        $this->assertModelMissing($comparison);
        $this->assertModelExists($unrelated);
    }

    public function test_deceased_lost_post_closes_its_comparisons(): void
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create();
        $lostPet = LostPet::factory()->create(['petable_id' => $pet->id, 'petable_type' => Pet::class]);
        $foundPet = FoundPet::factory()->create();

        $comparison = $this->comparison($lostPet, $foundPet);

        event(new PetDeceased($user, $pet, $lostPet));

        $this->assertModelMissing($comparison);
    }
}
