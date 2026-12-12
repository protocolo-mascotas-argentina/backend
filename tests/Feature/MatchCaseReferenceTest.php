<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MatchCaseController as AdminMatchCaseController;
use App\Mail\MatchCaseInvitation;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\User;
use App\Traits\HasPublicReference;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * The references people quote back to us: MMC for the case, MMS for the
 * similarity behind it, MMN for each pet.
 */
#[CoversClass(HasPublicReference::class)]
#[CoversClass(AdminMatchCaseController::class)]
class MatchCaseReferenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('manage posts');
    }

    public function test_a_family_sees_the_case_reference_on_its_page(): void
    {
        $matchCase = $this->matchCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($participant->user)
            ->get(route('match-cases.show', $matchCase))
            ->assertOk()
            ->assertSee('Coincidencia '.$matchCase->reference());
    }

    public function test_the_comparison_page_shows_both_its_own_reference_and_the_case_one(): void
    {
        $comparison = $this->comparison();
        $matchCase = MatchCase::factory()->create([
            'pet_comparison_id' => $comparison->id,
            'lost_pet_id' => $comparison->lost_pet_id,
            'found_pet_id' => $comparison->found_pet_id,
        ]);

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('Similitud '.$comparison->reference())
            ->assertSee($matchCase->reference())
            ->assertSee($comparison->lostPet->petable->reference());
    }

    public function test_the_invitation_email_carries_the_case_reference(): void
    {
        $matchCase = $this->matchCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $mail = new MatchCaseInvitation($matchCase, $participant);

        $this->assertStringContainsString('['.$matchCase->reference().']', $mail->envelope()->subject);

        $mail->assertSeeInHtml($matchCase->reference());
    }

    public function test_the_queue_finds_a_case_by_its_own_reference(): void
    {
        $wanted = $this->matchCase();
        $other = $this->matchCase();

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.index', ['ref' => $wanted->referenceCompact()]))
            ->assertOk()
            ->assertSee($wanted->reference())
            ->assertDontSee(route('admin.match-cases.show', $other));
    }

    public function test_the_queue_finds_a_case_by_the_comparison_it_came_from(): void
    {
        $comparison = $this->comparison();
        $wanted = MatchCase::factory()->create([
            'pet_comparison_id' => $comparison->id,
            'lost_pet_id' => $comparison->lost_pet_id,
            'found_pet_id' => $comparison->found_pet_id,
        ]);
        $other = $this->matchCase();

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.index', ['ref' => 'MMS '.$comparison->id]))
            ->assertOk()
            ->assertSee($wanted->reference())
            ->assertDontSee(route('admin.match-cases.show', $other));
    }

    public function test_the_queue_finds_a_case_by_one_of_its_pets(): void
    {
        $wanted = $this->matchCase();
        $other = $this->matchCase();
        $pet = $wanted->foundPet->petable;

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.index', ['ref' => $pet->reference()]))
            ->assertOk()
            ->assertSee($wanted->reference())
            ->assertDontSee(route('admin.match-cases.show', $other));
    }

    public function test_a_reference_that_matches_nothing_returns_an_empty_queue(): void
    {
        $matchCase = $this->matchCase();

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.index', ['ref' => 'Firulais']))
            ->assertOk()
            ->assertDontSee($matchCase->reference());
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('manage posts');

        return $user;
    }

    private function comparison(): PetComparison
    {
        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory(),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory(),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }

    private function matchCase(): MatchCase
    {
        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'perdido@test.com']),
            'user_id' => User::factory(),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'encontrado@test.com']),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $matchCase = MatchCase::factory()->create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
        ]);

        foreach ([[MatchCaseRole::Lost, $lostPet], [MatchCaseRole::Found, $foundPet]] as [$role, $post]) {
            MatchCaseParticipant::factory()->create([
                'match_case_id' => $matchCase->id,
                'role' => $role,
                'user_id' => $post->user_id,
                'contact_id' => $post->contact_id,
                'email' => $post->contact?->email,
                'name' => $post->contact?->fullname,
            ]);
        }

        return $matchCase->load('participants');
    }
}
