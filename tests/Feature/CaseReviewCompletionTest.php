<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CaseReviewSparesController;
use App\Models\CaseReviewCompletion;
use App\Models\CaseReviewItem;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Services\CaseReview\CaseReviewProgress;
use App\Utils\Enums\Gender;
use App\View\Components\Pet\V2\CaseReviewCredits;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\BuildsCaseReviewFixtures;
use Tests\TestCase;

#[CoversClass(CaseReviewProgress::class)]
#[CoversClass(CaseReviewCredits::class)]
#[CoversClass(CaseReviewSparesController::class)]
class CaseReviewCompletionTest extends TestCase
{
    use BuildsCaseReviewFixtures;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCaseReview();
        Notification::fake();
    }

    public function test_finishing_every_case_records_one_completion_per_update(): void
    {
        [$lostPet, $kept, $montage] = $this->caseWithTwoSlides();
        $owner = $lostPet->user;

        $this->mark($lostPet, $owner, [[$montage, 'seen']])->assertJsonPath('completed', false);
        $this->mark($lostPet, $owner, [[$kept, 'discarded']])->assertJsonPath('completed', true);
        $this->mark($lostPet, $owner, [[$kept, 'discarded']]);

        $completion = CaseReviewCompletion::query()->sole();
        $this->assertTrue($completion->is_owner);
        $this->assertFalse($completion->is_staff);
        $this->assertSame(2, $completion->cases_count);
        $this->assertSame('familia', $completion->roleLabel());
    }

    public function test_sparing_the_last_pending_case_completes_the_review(): void
    {
        [$lostPet, $kept, $montage] = $this->caseWithTwoSlides();
        $this->mark($lostPet, $lostPet->user, [[$montage, 'seen']]);

        $this->actingAs($lostPet->user)->postJson(route('pet.case-review.spare', [$lostPet->petable, $kept]))->assertOk();

        $this->assertSame(1, CaseReviewCompletion::query()->count());
    }

    public function test_a_new_update_keeps_the_old_completion_but_marks_it_behind(): void
    {
        [$lostPet, $kept, $montage] = $this->caseWithTwoSlides();
        $this->mark($lostPet, $lostPet->user, [[$montage, 'seen'], [$kept, 'discarded']]);

        $this->travel(1)->hours();
        $this->candidatePost(FoundPet::class, ['species' => 'cat', 'created_at' => now()]);
        $this->runReview($lostPet);

        $family = app(CaseReviewProgress::class)->people($lostPet)->sole();
        $this->assertTrue($family['owner']);
        $this->assertSame(66, $family['coverage']);
        $this->assertNotNull($family['completed_at']);
        $this->assertFalse($family['current']);
    }

    public function test_moderators_see_everyone_by_name_and_families_by_public_identity(): void
    {
        [$lostPet, $kept, $montage] = $this->caseWithTwoSlides();
        $lostPet->user->forceFill(['name' => 'Marta Gómez', 'username' => 'martag'])->save();
        $moderator = $this->moderator();
        $moderator->forceFill(['name' => 'Ana Ruiz', 'username' => 'anar'])->save();
        $this->mark($lostPet, $lostPet->user, [[$montage, 'seen'], [$kept, 'discarded']]);
        $this->mark($lostPet, $moderator, [[$montage, 'seen']]);

        $this->actingAs($moderator)->get(route('pet.case-review.show', $lostPet->petable))
            ->assertSee('Quién lo repasó')
            ->assertSee('Marta Gómez')
            ->assertSee('Ana Ruiz')
            ->assertSee('Repasó todo el', false);

        $this->actingAs($lostPet->user)->get(route('pet.case-review.show', $lostPet->petable))
            ->assertSee('anar')
            ->assertDontSee('Ana Ruiz');
    }

    public function test_guests_see_who_checked_every_case_on_the_pet_page(): void
    {
        [$lostPet, $kept, $montage] = $this->caseWithTwoSlides();
        $lostPet->user->forceFill(['name' => 'Marta Gómez', 'username' => 'martag'])->save();
        $lostPet->forceFill([])->save();

        $this->get(route('pet.profile', $lostPet->petable))->assertOk()->assertSee('post-card', false)->assertDontSee('Repasado caso por caso');

        $this->mark($lostPet, $lostPet->user, [[$montage, 'seen'], [$kept, 'discarded']])->assertJsonPath('completed', true);
        auth()->logout();

        $this->get(route('pet.profile', $lostPet->petable))
            ->assertOk()
            ->assertSee('Repasado caso por caso')
            ->assertSee('martag')
            ->assertSee('2 casos')
            ->assertDontSee('Marta Gómez');
    }

    public function test_the_moderation_queue_tells_whether_the_family_checked_everything(): void
    {
        [$lostPet, $kept, $montage] = $this->caseWithTwoSlides();
        $this->actingAs($lostPet->user)->postJson(route('pet.case-review.spare', [$lostPet->petable, $kept]))->assertOk();

        $this->actingAs($this->moderator())->get(route('admin.case-review-spares.index'))
            ->assertSee('La familia no completó el repaso');

        $this->mark($lostPet, $lostPet->user, [[$montage, 'seen']]);

        $this->actingAs($this->moderator())->get(route('admin.case-review-spares.index'))
            ->assertSee('La familia repasó todo el', false);
    }

    /**
     * @return array{0: LostPet, 1: CaseReviewItem, 2: CaseReviewItem}
     */
    private function caseWithTwoSlides(): array
    {
        $lostPet = $this->lostCase();
        $kept = $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value], look: 0.9);
        $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        [$keptItem, $montageItem] = $this->runReview($lostPet)->items()->get()->all();

        return [$lostPet, $keptItem, $montageItem];
    }

    /**
     * @param  array<int, array{0: CaseReviewItem, 1: string}>  $marks
     */
    private function mark(LostPet $lostPet, User $user, array $marks): TestResponse
    {
        return $this->actingAs($user)->postJson(route('pet.case-review.marks', $lostPet->petable), [
            'marks' => array_map(fn (array $mark): array => ['id' => $mark[0]->id, 'decision' => $mark[1]], $marks),
        ])->assertOk();
    }

    private function moderator(): User
    {
        Permission::findOrCreate('manage posts');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();
        $user->givePermissionTo('manage posts');

        return $user;
    }
}
