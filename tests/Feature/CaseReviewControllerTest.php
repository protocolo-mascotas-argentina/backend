<?php

namespace Tests\Feature;

use App\Enums\CaseReviewDecision;
use App\Enums\CaseReviewRunStatus;
use App\Http\Controllers\CaseReviewController;
use App\Jobs\BuildCaseReviewJob;
use App\Models\CaseReviewMark;
use App\Models\CaseReviewRun;
use App\Models\CaseReviewSpare;
use App\Models\CaseReviewViewer;
use App\Models\FoundPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\UrgentSightingSparedTelegram;
use App\Services\CaseReview\CaseReviewPresenter;
use App\Services\CaseReview\CaseReviewProgress;
use App\Services\CaseReview\CaseReviewRequester;
use App\Services\CaseReview\CaseReviewSpares;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\BuildsCaseReviewFixtures;
use Tests\TestCase;

#[CoversClass(CaseReviewController::class)]
#[CoversClass(CaseReviewPresenter::class)]
#[CoversClass(CaseReviewProgress::class)]
#[CoversClass(CaseReviewRequester::class)]
#[CoversClass(CaseReviewSpares::class)]
class CaseReviewControllerTest extends TestCase
{
    use BuildsCaseReviewFixtures;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCaseReview();
    }

    public function test_the_owner_sees_the_review_once_it_is_open_to_families(): void
    {
        $lostPet = $this->lostCase();
        $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $this->runReview($lostPet);

        $this->actingAs($lostPet->user)->get(route('pet.case-review.show', $lostPet->petable))
            ->assertOk()
            ->assertSee('Repaso caso por caso')
            ->assertSee('Tu ojo es la mejor doble verificación', false)
            ->assertSee($lostPet->petable->reference());
    }

    public function test_while_closed_to_families_the_owner_is_kept_out(): void
    {
        MatchingSettings::fake(['caseReviewForOwners' => false]);
        $lostPet = $this->lostCase();

        $this->actingAs($lostPet->user)->get(route('pet.case-review.show', $lostPet->petable))->assertForbidden();
    }

    public function test_moderators_get_in_while_closed_to_families(): void
    {
        MatchingSettings::fake(['caseReviewForOwners' => false]);
        $lostPet = $this->lostCase();

        $this->actingAs($this->moderator())->get(route('pet.case-review.show', $lostPet->petable))->assertOk();
    }

    public function test_strangers_and_guests_cannot_open_a_review(): void
    {
        $lostPet = $this->lostCase();

        $this->get(route('pet.case-review.show', $lostPet->petable))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('pet.case-review.show', $lostPet->petable))->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson(route('pet.case-review.slides', $lostPet->petable))->assertForbidden();
    }

    public function test_a_family_asks_for_one_run_a_day_and_only_paid_posts_spend(): void
    {
        Queue::fake();
        $lostPet = $this->lostCase();

        $this->actingAs($lostPet->user)->post(route('pet.case-review.store', $lostPet->petable))
            ->assertRedirect(route('pet.case-review.show', $lostPet->petable))
            ->assertSessionHas('success');

        $run = CaseReviewRun::query()->where('lost_pet_id', $lostPet->id)->sole();
        $this->assertSame(CaseReviewRunStatus::Building, $run->status);
        Queue::assertPushed(BuildCaseReviewJob::class, fn (BuildCaseReviewJob $job): bool => $job->run->is($run) && $job->spend === false);

        $run->update(['status' => CaseReviewRunStatus::Ready]);

        $this->actingAs($lostPet->user)->post(route('pet.case-review.store', $lostPet->petable))
            ->assertSessionHas('error');
        $this->assertSame(1, CaseReviewRun::query()->where('lost_pet_id', $lostPet->id)->count());

        $this->actingAs($this->moderator())->post(route('pet.case-review.store', $lostPet->petable))
            ->assertSessionHas('success');
        $this->assertSame(2, CaseReviewRun::query()->where('lost_pet_id', $lostPet->id)->max('number'));
    }

    public function test_slides_come_in_pages_with_worded_reasons_and_no_numbers_for_families(): void
    {
        $lostPet = $this->lostCase();
        $rescued = $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value], look: 0.9);

        foreach (range(1, 3) as $i) {
            $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        }

        $this->runReview($lostPet);

        $page = $this->actingAs($lostPet->user)
            ->getJson(route('pet.case-review.slides', [$lostPet->petable, 'limit' => 2]))
            ->assertOk()
            ->assertJsonPath('total', 4)
            ->assertJsonPath('next', 2)
            ->json();

        $first = $page['items'][0];
        $this->assertSame('rescued', $first['tier']);
        $this->assertTrue($first['full']);
        $this->assertTrue($first['needs_decision']);
        $this->assertSame('Fotos muy parecidas', $first['similarity']['label']);
        $this->assertSame($rescued->petable->reference(), $first['ref']);
        $this->assertSame($rescued->petable->reference(), $page['items'][0]['ref']);
        $this->assertStringStartsWith('MMN ', (string) $page['items'][1]['ref'], 'Montage tiles carry their MMN too.');
        $this->assertSame('Según lo cargado: macho ↔ hembra', $first['reasons'][0]['text']);
        $this->assertNull($first['staff']);
        $this->assertNotEmpty($first['photos']);
        $this->assertStringContainsString((string) $rescued->petable->getRouteKey(), (string) $first['url']);
        $this->assertFalse($page['items'][1]['full']);
        $this->assertArrayNotHasKey('traits', $page['items'][1]);

        $staffPage = $this->actingAs($this->moderator())->getJson(route('pet.case-review.slides', $lostPet->petable))->json();
        $this->assertEqualsWithDelta(0.9, $staffPage['items'][0]['staff']['photo_score'], 0.001);

        $this->actingAs($lostPet->user)
            ->getJson(route('pet.case-review.slides', [$lostPet->petable, 'filter' => 'decision']))
            ->assertJsonPath('total', 1);
    }

    public function test_a_post_without_a_place_explains_why_the_engine_never_crossed_it(): void
    {
        $lostPet = $this->lostCase();
        $post = $this->candidatePost(FoundPet::class, [], look: 0.9);
        $post->location->forceFill(['lat' => null, 'lng' => null])->save();
        $this->runReview($lostPet);

        $slide = $this->actingAs($lostPet->user)->getJson(route('pet.case-review.slides', $lostPet->petable))->json('items.0');

        $this->assertSame('Sin ubicación', $slide['reasons'][0]['label']);
        $this->assertStringContainsString('nunca pudo cruzarlo', $slide['reasons'][0]['text']);
        $this->assertStringNotContainsString('km', (string) $slide['place']);
    }

    public function test_montage_tiles_carry_a_few_photos_to_cycle_through(): void
    {
        $lostPet = $this->lostCase();
        $post = $this->candidatePost(FoundPet::class, ['species' => 'cat']);

        foreach (range(1, 5) as $i) {
            $this->attachPhoto($post->petable);
        }

        $this->runReview($lostPet);

        $tile = $this->actingAs($lostPet->user)->getJson(route('pet.case-review.slides', $lostPet->petable))->json('items.0');

        $this->assertFalse($tile['full']);
        $this->assertCount(CaseReviewPresenter::MONTAGE_PHOTOS, $tile['photos']);
    }

    public function test_after_an_update_the_review_walks_every_case_once_not_just_the_update(): void
    {
        $lostPet = $this->lostCase();
        $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $changed = $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $this->runReview($lostPet);

        $this->travel(1)->hours();
        $changed->forceFill(['gender' => Gender::FEMALE->value])->save();
        $new = $this->candidatePost(SeenPet::class, ['species' => 'cat', 'created_at' => now()]);
        $this->runReview($lostPet);

        $user = $lostPet->user;
        $current = $this->actingAs($user)->getJson(route('pet.case-review.slides', $lostPet->petable))->json();

        $this->assertSame(3, $current['total'], 'Every post once, by its latest slide.');
        $this->assertSame(2, $this->actingAs($user)->getJson(route('pet.case-review.slides', [$lostPet->petable, 'scope' => 'latest']))->json('total'));
        $this->assertSame(4, $this->actingAs($user)->getJson(route('pet.case-review.slides', [$lostPet->petable, 'scope' => 'all']))->json('total'));
        $this->assertSame($current['total'], $this->actingAs($user)->getJson(route('pet.case-review.summary', $lostPet->petable))->json('total'));
        $this->assertSame($new->petable->reference(), $current['items'][0]['ref'], 'The newest update plays first.');
    }

    public function test_continuing_skips_what_the_viewer_already_reviewed(): void
    {
        $lostPet = $this->lostCase();
        $rescued = $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value], look: 0.9);
        $seenRescued = $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value], look: 0.88);
        $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $items = $this->runReview($lostPet)->items()->get()->keyBy(fn ($item) => $item->ref());
        $montage = $items->filter(fn ($item) => ! $item->tier->isFullSlide())->values();
        $user = $lostPet->user;

        $this->actingAs($user)->postJson(route('pet.case-review.marks', $lostPet->petable), ['marks' => [
            ['id' => $items["found:{$rescued->id}"]->id, 'decision' => 'discarded'],
            ['id' => $items["found:{$seenRescued->id}"]->id, 'decision' => 'seen'],
            ['id' => $montage[0]->id, 'decision' => 'seen'],
        ]])->assertOk();

        $pending = $this->actingAs($user)->getJson(route('pet.case-review.slides', [$lostPet->petable, 'filter' => 'pending']))->json();

        $this->assertSame(2, $pending['total']);
        $this->assertEqualsCanonicalizing(
            [$items["found:{$seenRescued->id}"]->id, $montage[1]->id],
            array_column($pending['items'], 'id'),
            'Seeing a slide that waits for a decision does not count as reviewing it.',
        );
        $this->assertSame(1, $this->actingAs($user)->getJson(route('pet.case-review.slides', [$lostPet->petable, 'filter' => 'decision']))->json('total'));
        $this->assertSame(2, $this->actingAs($user)->getJson(route('pet.case-review.summary', $lostPet->petable))->json('remaining'));

        $this->actingAs($user)->get(route('pet.case-review.show', $lostPet->petable))->assertSee('Seguí donde quedaste (2)', false);
    }

    public function test_restricted_counterpart_photos_stay_hidden_from_families(): void
    {
        $lostPet = $this->lostCase();
        $post = $this->candidatePost(FoundPet::class, [], look: 0.9);
        $this->compare($lostPet, $post, 85);
        $this->attachPhoto($post->petable, visibility: 3);

        $this->runReview($lostPet);

        $photos = $this->actingAs($lostPet->user)->getJson(route('pet.case-review.slides', $lostPet->petable))->json('items.0.photos');

        $this->assertCount(1, $photos);
    }

    public function test_marks_never_downgrade_a_decision_and_count_towards_coverage(): void
    {
        $lostPet = $this->lostCase();
        $kept = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $kept, 85);
        $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $run = $this->runReview($lostPet);
        [$keptItem, $montageItem] = $run->items()->get()->all();
        $user = $lostPet->user;

        $this->actingAs($user)->postJson(route('pet.case-review.marks', $lostPet->petable), [
            'marks' => [['id' => $keptItem->id, 'decision' => 'seen'], ['id' => $montageItem->id, 'decision' => 'seen']],
            'seconds' => 30,
        ])->assertOk()->assertJsonPath('recorded', 2);

        $summary = $this->actingAs($user)->getJson(route('pet.case-review.summary', $lostPet->petable))->json();
        $this->assertSame(2, $summary['total']);
        $this->assertSame(1, $summary['reviewed'], 'A slide that waits for a decision is not reviewed by being seen.');
        $this->assertSame(1, $summary['pending_decisions']);
        $this->assertSame(30, $summary['seconds_watched']);

        $this->actingAs($user)->postJson(route('pet.case-review.marks', $lostPet->petable), [
            'marks' => [['id' => $keptItem->id, 'decision' => 'discarded']],
            'seconds' => 9999,
        ])->assertUnprocessable();

        $this->actingAs($user)->postJson(route('pet.case-review.marks', $lostPet->petable), [
            'marks' => [['id' => $keptItem->id, 'decision' => 'discarded']],
            'seconds' => 500,
        ])->assertOk();
        $this->actingAs($user)->postJson(route('pet.case-review.marks', $lostPet->petable), [
            'marks' => [['id' => $keptItem->id, 'decision' => 'seen']],
        ])->assertOk();

        $this->assertSame(CaseReviewDecision::Discarded, CaseReviewMark::query()->where('case_review_item_id', $keptItem->id)->value('decision'));
        $this->assertSame(90, CaseReviewViewer::query()->where('user_id', $user->id)->value('seconds_watched'), 'A heartbeat adds at most a minute.');

        $summary = $this->actingAs($user)->getJson(route('pet.case-review.summary', $lostPet->petable))->json();
        $this->assertSame(100, $summary['coverage']);
    }

    public function test_marks_on_another_case_are_ignored(): void
    {
        $lostPet = $this->lostCase();
        $other = $this->lostCase();
        $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $this->runReview($lostPet);
        $foreignItem = $this->runReview($other)->items()->first();

        $this->actingAs($lostPet->user)->postJson(route('pet.case-review.marks', $lostPet->petable), [
            'marks' => [['id' => $foreignItem->id, 'decision' => 'seen']],
        ])->assertJsonPath('recorded', 0);

        $this->actingAs($lostPet->user)
            ->postJson(route('pet.case-review.spare', [$lostPet->petable, $foreignItem]))
            ->assertNotFound();
    }

    public function test_sparing_an_urgent_sighting_pings_the_team_and_can_be_undone(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => '123']);

        $lostPet = $this->lostCase();
        $this->candidatePost(SeenPet::class, ['gender' => Gender::FEMALE->value, 'seen_at' => '2019-03-19 08:00:00', 'created_at' => '2019-03-19 09:00:00']);
        $item = $this->runReview($lostPet)->items()->sole();

        $this->actingAs($lostPet->user)->postJson(route('pet.case-review.spare', [$lostPet->petable, $item]))->assertOk();
        $this->actingAs($lostPet->user)->postJson(route('pet.case-review.spare', [$lostPet->petable, $item]))->assertOk();

        $spare = CaseReviewSpare::query()->sole();
        $this->assertTrue($spare->urgent);
        $this->assertFalse($spare->by_staff);
        Notification::assertSentOnDemandTimes(UrgentSightingSparedTelegram::class, 1);
        Notification::assertSentOnDemand(UrgentSightingSparedTelegram::class, function (UrgentSightingSparedTelegram $notification) use ($lostPet): bool {
            $text = json_encode($notification->toTelegram(new \stdClass)->toArray());

            return str_contains($text, $lostPet->petable->reference()) && str_contains($text, 'MMN ');
        });

        $this->actingAs($lostPet->user)->getJson(route('pet.case-review.slides', [$lostPet->petable, 'filter' => 'spared']))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.decision', 'spared');

        $this->actingAs($lostPet->user)->deleteJson(route('pet.case-review.unspare', [$lostPet->petable, $item]))->assertOk();

        $this->assertSame(0, CaseReviewSpare::query()->count());
        $this->assertSame(CaseReviewDecision::Seen, CaseReviewMark::query()->sole()->decision);
    }

    public function test_the_page_tells_moderators_how_far_the_family_got(): void
    {
        $lostPet = $this->lostCase();
        $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $item = $this->runReview($lostPet)->items()->sole();
        CaseReviewMark::create(['case_review_item_id' => $item->id, 'user_id' => $lostPet->user_id, 'decision' => CaseReviewDecision::Seen]);

        $this->actingAs($this->moderator())->get(route('pet.case-review.show', $lostPet->petable))
            ->assertSee('La familia repasó 1 de 1 (100%)');
    }

    public function test_a_case_never_reviewed_offers_to_build_one(): void
    {
        $lostPet = $this->lostCase();

        $this->actingAs($lostPet->user)->get(route('pet.case-review.show', $lostPet->petable))
            ->assertOk()
            ->assertSee('Armar el repaso')
            ->assertDontSee('Revisá cada caso');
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
