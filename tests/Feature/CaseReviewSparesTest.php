<?php

namespace Tests\Feature;

use App\Enums\CaseReviewSpareStatus;
use App\Http\Controllers\Admin\CaseReviewSparesController;
use App\Models\CaseReviewItem;
use App\Models\CaseReviewSpare;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\CaseReview\CaseReviewSpares;
use App\Traits\RescuedByHumans;
use App\Utils\Enums\Gender;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\BuildsCaseReviewFixtures;
use Tests\TestCase;

#[CoversClass(CaseReviewSparesController::class)]
#[CoversClass(CaseReviewSpares::class)]
#[CoversTrait(RescuedByHumans::class)]
class CaseReviewSparesTest extends TestCase
{
    use BuildsCaseReviewFixtures;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCaseReview();
        Notification::fake();
    }

    public function test_moderators_see_open_family_spares_first_by_urgency(): void
    {
        [$lostPet, $post] = $this->sparedPair(FoundPet::class);

        $this->actingAs($this->moderator())->get(route('admin.case-review-spares.index'))
            ->assertOk()
            ->assertSee('Reservados por familias')
            ->assertSee('Otro sexo')
            ->assertSee($post->petable->reference())
            ->assertSee($lostPet->petable->reference())
            ->assertSee('familia');

        $this->actingAs(User::factory()->create())->get(route('admin.case-review-spares.index'))->assertForbidden();
    }

    public function test_promoting_a_found_pair_rescues_it_and_opens_a_case(): void
    {
        [$lostPet, $post] = $this->sparedPair(FoundPet::class);
        $moderator = $this->moderator();

        $this->actingAs($moderator)->post(route('admin.case-review-spares.promote', CaseReviewSpare::query()->sole()))
            ->assertSessionHas('success');

        $comparison = PetComparison::query()->where('lost_pet_id', $lostPet->id)->where('found_pet_id', $post->id)->sole();
        $this->assertTrue($comparison->isRescued());
        $this->assertSame($moderator->id, $comparison->rescued_by_user_id);
        $this->assertTrue($comparison->is_compatible);
        $this->assertTrue(MatchCase::query()->where('pet_comparison_id', $comparison->id)->exists());
        $this->assertSame(CaseReviewSpareStatus::Promoted, CaseReviewSpare::query()->sole()->status);
        $this->assertTrue($lostPet->similars()->whereKey($comparison->id)->exists(), 'A rescued pair is listed whatever its score.');

        $this->actingAs($moderator)->post(route('admin.case-review-spares.promote', CaseReviewSpare::query()->sole()))->assertStatus(409);
    }

    public function test_promoting_a_sighting_rescues_it_into_the_possible_sightings(): void
    {
        [$lostPet, $post] = $this->sparedPair(SeenPet::class);

        $this->actingAs($this->moderator())->post(route('admin.case-review-spares.promote', CaseReviewSpare::query()->sole()));

        $sighting = PetSightseeing::query()->where('lost_pet_id', $lostPet->id)->where('seen_pet_id', $post->id)->sole();
        $this->assertTrue($sighting->isRescued());
        $this->assertTrue($lostPet->possibleSightings()->whereKey($sighting->id)->exists());
    }

    public function test_an_existing_engine_pair_is_rescued_in_place(): void
    {
        [$lostPet, $post] = $this->sparedPair(FoundPet::class);
        $existing = $this->compare($lostPet, $post, 30);

        $this->actingAs($this->moderator())->post(route('admin.case-review-spares.promote', CaseReviewSpare::query()->sole()));

        $this->assertSame(1, PetComparison::query()->where('lost_pet_id', $lostPet->id)->count());
        $this->assertNotNull($existing->refresh()->rescued_at);
        $this->assertSame(30, $existing->match, 'The engine score is left as it was.');
    }

    public function test_dismissing_closes_every_open_spare_of_the_pair(): void
    {
        [$lostPet, $post, $item] = $this->sparedPair(FoundPet::class);
        $moderator = $this->moderator();
        app(CaseReviewSpares::class)->spare($item, $lostPet, $moderator);

        $this->actingAs($moderator)->post(route('admin.case-review-spares.dismiss', CaseReviewSpare::query()->where('by_staff', false)->sole()));

        $this->assertSame(0, CaseReviewSpare::query()->where('status', CaseReviewSpareStatus::Open)->count());
        $this->assertSame(0, PetComparison::query()->count());
    }

    public function test_a_spare_whose_post_is_gone_cannot_be_promoted(): void
    {
        [, $post] = $this->sparedPair(FoundPet::class);
        $post->delete();

        $this->actingAs($this->moderator())->post(route('admin.case-review-spares.promote', CaseReviewSpare::query()->sole()))
            ->assertSessionHas('error', 'La publicación ya no existe.');
    }

    /**
     * @param  class-string<FoundPet|SeenPet>  $class
     * @return array{0: LostPet, 1: FoundPet|SeenPet, 2: CaseReviewItem}
     */
    private function sparedPair(string $class): array
    {
        $lostPet = $this->lostCase();
        $post = $this->candidatePost($class, ['gender' => Gender::FEMALE->value], look: 0.9);
        $item = $this->runReview($lostPet)->items()->sole();

        $this->actingAs($lostPet->user)->postJson(route('pet.case-review.spare', [$lostPet->petable, $item]))->assertOk();

        return [$lostPet, $post, $item];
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
