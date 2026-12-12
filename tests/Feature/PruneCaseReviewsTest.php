<?php

namespace Tests\Feature;

use App\Console\Commands\PruneCaseReviews;
use App\Enums\CaseReviewRunStatus;
use App\Models\CaseReviewRun;
use App\Models\CaseReviewSpare;
use App\Models\FoundPet;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\BuildsCaseReviewFixtures;
use Tests\TestCase;

#[CoversClass(PruneCaseReviews::class)]
class PruneCaseReviewsTest extends TestCase
{
    use BuildsCaseReviewFixtures;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCaseReview();
    }

    public function test_runs_of_cases_closed_long_ago_go_and_spares_stay(): void
    {
        $closed = $this->lostCase();
        $active = $this->lostCase();
        $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value], look: 0.9);
        $item = $this->runReview($closed)->items()->sole();
        $this->runReview($active);
        $this->actingAs($closed->user)->postJson(route('pet.case-review.spare', [$closed->petable, $item]))->assertOk();

        $closed->forceFill(['status' => PostStatus::REUNITED->value])->save();
        $this->travel(PruneCaseReviews::DAYS_AFTER_CLOSING + 1)->days();

        $this->artisan('app:prune-case-reviews', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(1, CaseReviewRun::query()->where('lost_pet_id', $closed->id)->count());

        $this->artisan('app:prune-case-reviews')->assertSuccessful();

        $this->assertSame(0, CaseReviewRun::query()->where('lost_pet_id', $closed->id)->count());
        $this->assertSame(1, CaseReviewRun::query()->where('lost_pet_id', $active->id)->count());
        $this->assertNull(CaseReviewSpare::query()->sole()->case_review_item_id);
    }

    public function test_runs_stuck_building_are_failed_so_families_can_ask_again(): void
    {
        $lostPet = $this->lostCase();
        $run = CaseReviewRun::create(['lost_pet_id' => $lostPet->id, 'number' => 1, 'status' => CaseReviewRunStatus::Building]);

        $this->travel(PruneCaseReviews::STUCK_HOURS + 1)->hours();
        $this->artisan('app:prune-case-reviews')->assertSuccessful();

        $this->assertSame(CaseReviewRunStatus::Failed, $run->refresh()->status);
    }
}
