<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\MatchCase\MatchCaseGate;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(MatchCaseGate::class)]
class MatchCaseGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Permission::findOrCreate('manage posts');

        app(MatchingSettings::class)->fill(['matchThreshold' => 80])->save();
    }

    public function test_a_backed_comparison_between_active_posts_opens_a_case(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 2);

        $matchCase = app(MatchCaseGate::class)->promoteIfEligible($comparison);

        $this->assertInstanceOf(MatchCase::class, $matchCase);
        $this->assertSame('auto', $matchCase->whitelist_source);
        $this->assertCount(2, $matchCase->participants);
        $this->assertNotNull($matchCase->expires_at);
    }

    public function test_the_two_families_cannot_vote_their_own_coincidence_into_the_process(): void
    {
        $comparison = $this->comparison();

        $comparison->lostPet->user->upVote($comparison);
        $comparison->foundPet->user->upVote($comparison);

        $gate = app(MatchCaseGate::class);

        $this->assertSame(0, $gate->communityBalance($comparison));
        $this->assertNull($gate->promoteIfEligible($comparison));
        $this->assertDatabaseCount('match_cases', 0);
    }

    public function test_a_comparison_below_the_match_threshold_stays_out(): void
    {
        $comparison = $this->comparison(['match' => 40]);
        $this->voteUp($comparison, 3);

        $this->assertNull(app(MatchCaseGate::class)->promoteIfEligible($comparison));
        $this->assertDatabaseCount('match_cases', 0);
    }

    public function test_an_inactive_post_keeps_the_comparison_out(): void
    {
        $comparison = $this->comparison();
        $comparison->foundPet->update(['status' => PostStatus::EXPIRED->value]);
        $this->voteUp($comparison, 3);

        $this->assertNull(app(MatchCaseGate::class)->promoteIfEligible($comparison->fresh()));
    }

    public function test_an_admin_promotes_a_comparison_the_gate_rejected(): void
    {
        $comparison = $this->comparison(['match' => 40]);

        $admin = User::factory()->create();
        $admin->givePermissionTo('manage posts');

        $matchCase = app(MatchCaseGate::class)->forcePromote($comparison, $admin);

        $this->assertInstanceOf(MatchCase::class, $matchCase);
        $this->assertSame('admin', $matchCase->whitelist_source);
        $this->assertSame($admin->id, $matchCase->whitelisted_by_user_id);
    }

    public function test_a_comparison_never_opens_two_cases(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 3);

        $gate = app(MatchCaseGate::class);

        $this->assertInstanceOf(MatchCase::class, $gate->promoteIfEligible($comparison));
        $this->assertNull($gate->promoteIfEligible($comparison->fresh()));
        $this->assertDatabaseCount('match_cases', 1);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function comparison(array $attributes = []): PetComparison
    {
        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'perdido@test.com']),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'encontrado@test.com']),
            'status' => PostStatus::ACTIVE->value,
        ]);

        return PetComparison::create(array_merge([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ], $attributes));
    }

    private function voteUp(PetComparison $comparison, int $times): void
    {
        foreach (range(1, $times) as $ignored) {
            User::factory()->create()->upVote($comparison);
        }
    }
}
