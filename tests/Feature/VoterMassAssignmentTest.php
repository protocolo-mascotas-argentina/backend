<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\User;
use App\Traits\Voter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversTrait;
use Tests\TestCase;

/**
 * Casting a vote once flipped Model::unguard() for the whole process, so any
 * later mass assignment in the same worker or request ignored $fillable.
 */
#[CoversTrait(Voter::class)]
class VoterMassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_voting_keeps_mass_assignment_protection_on(): void
    {
        $comparison = PetComparison::create([
            'lost_pet_id' => LostPet::factory()->create(['contact_id' => Contact::factory()])->id,
            'found_pet_id' => FoundPet::factory()->create(['contact_id' => Contact::factory()])->id,
            'score' => 900,
            'match' => 90,
            'version' => 6,
            'distance' => 3,
        ]);
        $user = User::factory()->create();

        $user->upVote($comparison);
        $user->downVote($comparison);

        $this->assertFalse(Model::isUnguarded());
        $this->assertSame(1, $comparison->voters()->count());
    }
}
