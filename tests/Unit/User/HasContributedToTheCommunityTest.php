<?php

namespace Tests\Unit\User;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversMethod;
use Tests\TestCase;

#[CoversMethod(User::class, 'hasContributedToTheCommunity')]
class HasContributedToTheCommunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_contributions_returns_false(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->hasContributedToTheCommunity());
    }

    public function test_user_with_found_pet_returns_true(): void
    {
        $user = User::factory()->create();
        FoundPet::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($user->hasContributedToTheCommunity());
    }

    public function test_user_with_seen_pet_returns_true(): void
    {
        $user = User::factory()->create();
        SeenPet::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($user->hasContributedToTheCommunity());
    }

    public function test_user_with_quick_sightseeing_returns_true(): void
    {
        $user = User::factory()->create();
        $formSubmission = FormSubmission::factory()->create(['user_id' => $user->id]);
        QuickSightseeing::factory()->create(['form_submission_id' => $formSubmission->id]);

        $this->assertTrue($user->hasContributedToTheCommunity());
    }

    public function test_user_with_form_submission_but_no_quick_sightseeing_returns_false(): void
    {
        $user = User::factory()->create();
        FormSubmission::factory()->create(['user_id' => $user->id]);

        $this->assertFalse($user->hasContributedToTheCommunity());
    }

    public function test_user_with_multiple_contributions_returns_true(): void
    {
        $user = User::factory()->create();
        FoundPet::factory()->create(['user_id' => $user->id]);
        SeenPet::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($user->hasContributedToTheCommunity());
    }
}
