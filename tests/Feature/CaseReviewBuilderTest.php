<?php

namespace Tests\Feature;

use App\Enums\CaseReviewTier;
use App\Models\CaseReviewItem;
use App\Models\FoundPet;
use App\Models\SeenPet;
use App\Services\CaseReview\CaseReviewBuilder;
use App\Services\CaseReview\CaseReviewNotBuildable;
use App\Services\MatchingShowcase\CandidateFunnel;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\BuildsCaseReviewFixtures;
use Tests\CountsQueries;
use Tests\TestCase;

#[CoversClass(CaseReviewBuilder::class)]
#[CoversClass(CandidateFunnel::class)]
class CaseReviewBuilderTest extends TestCase
{
    use BuildsCaseReviewFixtures;
    use CountsQueries;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCaseReview();
    }

    public function test_every_reason_is_kept_not_only_the_first(): void
    {
        $lostPet = $this->lostCase();
        $post = $this->candidatePost(FoundPet::class, [
            'gender' => Gender::FEMALE->value,
            'found_at' => '2019-03-05',
            'status' => PostStatus::REUNITED->value,
        ], lat: -31.4200, lng: -64.1800);

        $item = $this->item($this->runReview($lostPet)->id, $post);

        $this->assertSame(['sex', 'dates', 'radius', 'closed'], array_column($item->reasons, 'code'));
        $this->assertSame(['code' => 'sex', 'lost' => 'M', 'theirs' => 'F'], $item->reasons[0]);
        $this->assertSame(5, $item->reasons[1]['days_before']);
        $this->assertGreaterThan(500, $item->reasons[2]['km']);
        $this->assertSame('R', $item->reasons[3]['status']);
        $this->assertSame(CaseReviewTier::Montage, $item->tier);
        $this->assertFalse($item->needs_decision);
    }

    public function test_photos_rescue_strict_discards_at_the_configured_scores(): void
    {
        $lostPet = $this->lostCase();
        $sexLow = $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value], look: 0.70);
        $sexHigh = $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value], look: 0.80);
        $catHigh = $this->candidatePost(FoundPet::class, ['species' => 'cat'], look: 0.80);
        $catHigher = $this->candidatePost(FoundPet::class, ['species' => 'cat'], look: 0.90);
        $farHigh = $this->candidatePost(FoundPet::class, [], look: 0.78, lat: -31.4200, lng: -64.1800);

        $run = $this->runReview($lostPet);

        $this->assertSame(CaseReviewTier::Montage, $this->item($run->id, $sexLow)->tier);
        $this->assertSame(CaseReviewTier::Rescued, $this->item($run->id, $sexHigh)->tier);
        $this->assertTrue($this->item($run->id, $sexHigh)->needs_decision);
        $this->assertSame(CaseReviewTier::Montage, $this->item($run->id, $catHigh)->tier);
        $this->assertSame(CaseReviewTier::Rescued, $this->item($run->id, $catHigher)->tier);
        $this->assertSame(CaseReviewTier::Rescued, $this->item($run->id, $farHigh)->tier);
        $this->assertNotNull($this->item($run->id, $sexHigh)->details['traits']);
        $this->assertNull($this->item($run->id, $sexLow)->details);
    }

    public function test_a_sighting_ruled_out_only_by_sex_needs_just_the_photo_floor(): void
    {
        $lostPet = $this->lostCase();
        $sexOnly = $this->candidatePost(SeenPet::class, ['gender' => Gender::FEMALE->value, 'seen_at' => '2019-03-12'], look: 0.71);
        $sexAndFar = $this->candidatePost(SeenPet::class, ['gender' => Gender::FEMALE->value, 'seen_at' => '2019-03-12'], look: 0.71, lat: -31.4200, lng: -64.1800);

        $run = $this->runReview($lostPet);

        $this->assertSame(CaseReviewTier::Rescued, $this->item($run->id, $sexOnly)->tier);
        $this->assertSame(CaseReviewTier::Montage, $this->item($run->id, $sexAndFar)->tier);
    }

    public function test_fresh_sightings_never_fast_forward_unless_another_species(): void
    {
        $lostPet = $this->lostCase();
        $fresh = $this->candidatePost(SeenPet::class, ['gender' => Gender::FEMALE->value, 'seen_at' => '2019-03-19 08:00:00', 'created_at' => '2019-03-19 09:00:00']);
        $freshCat = $this->candidatePost(SeenPet::class, ['species' => 'cat', 'seen_at' => '2019-03-19 08:00:00', 'created_at' => '2019-03-19 09:00:00']);
        $old = $this->candidatePost(SeenPet::class, ['gender' => Gender::FEMALE->value, 'seen_at' => '2019-03-12']);

        $run = $this->runReview($lostPet);
        $freshItem = $this->item($run->id, $fresh);

        $this->assertSame(CaseReviewTier::Urgent, $freshItem->tier);
        $this->assertTrue($freshItem->urgent);
        $this->assertTrue($freshItem->needs_decision);
        $this->assertSame(CaseReviewTier::Montage, $this->item($run->id, $freshCat)->tier);
        $this->assertSame(CaseReviewTier::Montage, $this->item($run->id, $old)->tier);
    }

    public function test_engine_pairs_are_kept_or_discarded_by_traits(): void
    {
        $lostPet = $this->lostCase();
        $kept = $this->candidatePost(FoundPet::class, [], look: 0.6);
        $comparison = $this->compare($lostPet, $kept, 85);
        $weak = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $weak, 40);
        $dismissed = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $dismissed, 90)->forceFill(['owner_dismissed_at' => now()])->save();

        $run = $this->runReview($lostPet);
        $keptItem = $this->item($run->id, $kept);

        $this->assertSame(CaseReviewTier::Kept, $keptItem->tier);
        $this->assertSame([], $keptItem->reasons);
        $this->assertSame($comparison->id, $keptItem->comparison_id);
        $this->assertSame(85, $keptItem->trait_match);
        $this->assertTrue($keptItem->needs_decision);
        $this->assertEqualsWithDelta(0.6, $keptItem->photo_score, 0.001);

        $weakItem = $this->item($run->id, $weak);
        $this->assertSame(CaseReviewTier::Traits, $weakItem->tier);
        $this->assertSame([['code' => 'traits', 'match' => 40]], $weakItem->reasons);
        $this->assertFalse($weakItem->needs_decision);
        $this->assertFalse($weakItem->has_photo);

        $dismissedItem = $this->item($run->id, $dismissed);
        $this->assertSame(CaseReviewTier::Kept, $dismissedItem->tier);
        $this->assertFalse($dismissedItem->needs_decision);
        $this->assertTrue($dismissedItem->details['owner_dismissed']);
    }

    public function test_sightings_play_first_freshest_first_then_found_full_slides_before_the_montage(): void
    {
        $lostPet = $this->lostCase();
        $montage = $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $found = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $found, 85);
        $olderSeen = $this->candidatePost(SeenPet::class, ['seen_at' => '2019-03-11']);
        $this->compare($lostPet, $olderSeen, 85);
        $newerSeen = $this->candidatePost(SeenPet::class, ['seen_at' => '2019-03-14']);
        $this->compare($lostPet, $newerSeen, 85);
        $newestRescued = $this->candidatePost(SeenPet::class, ['seen_at' => '2019-03-15', 'gender' => Gender::FEMALE->value], look: 0.9);

        $run = $this->runReview($lostPet);

        $this->assertSame(
            ["seen:{$newestRescued->id}", "seen:{$newerSeen->id}", "seen:{$olderSeen->id}", "found:{$found->id}", "found:{$montage->id}"],
            $run->items()->get()->map->ref()->all(),
        );
        $this->assertSame([0, 1, 2, 3, 4], $run->items()->pluck('position')->all());
    }

    public function test_a_later_run_holds_only_new_or_changed_posts(): void
    {
        $lostPet = $this->lostCase();
        $unchanged = $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $changed = $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value]);

        $first = $this->runReview($lostPet);
        $this->assertSame(2, $first->items_count);

        $this->travel(1)->hours();
        $changed->forceFill(['gender' => Gender::MALE->value])->save();
        $this->compare($lostPet, $changed, 85);
        $new = $this->candidatePost(SeenPet::class, ['seen_at' => '2019-03-15', 'created_at' => now()]);

        $second = $this->runReview($lostPet);

        $this->assertSame(2, $second->number);
        $this->assertEqualsCanonicalizing(["found:{$changed->id}", "seen:{$new->id}"], $second->items()->get()->map->ref()->all());
        $this->assertSame(CaseReviewTier::Kept, $this->item($second->id, $changed)->tier);
        $this->assertSame(3, $second->scanned_count, 'The scan still covers every post in the window.');
        $this->assertNotNull($unchanged);
    }

    public function test_a_change_on_the_pet_alone_brings_the_post_back(): void
    {
        $lostPet = $this->lostCase();
        $post = $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $this->runReview($lostPet);

        $this->travel(1)->hours();
        $post->petable->forceFill(['size' => (int) $post->petable->size === 3 ? 2 : 3])->save();

        $this->assertSame(["found:{$post->id}"], $this->runReview($lostPet)->items()->get()->map->ref()->all());
        $this->assertSame(0, $this->runReview($lostPet)->items_count);
    }

    public function test_posts_without_a_place_are_reviewed_too(): void
    {
        $lostPet = $this->lostCase();
        $unplaced = $this->candidatePost(FoundPet::class);
        $unplaced->location->forceFill(['lat' => null, 'lng' => null])->save();
        $noLocation = $this->candidatePost(SeenPet::class, [], look: 0.8);
        $noLocation->location->forceFill(['lat' => null, 'lng' => null])->save();

        $run = $this->runReview($lostPet);
        $item = $this->item($run->id, $unplaced);

        $this->assertSame([['code' => 'unplaced']], $item->reasons);
        $this->assertSame(CaseReviewTier::Montage, $item->tier);
        $this->assertNull($item->distance_km);
        $this->assertSame(CaseReviewTier::Rescued, $this->item($run->id, $noLocation)->tier);
        $this->assertSame(2, $run->scanned_count);
        $this->assertSame(2, $run->stats['by_reason']['unplaced']);
    }

    public function test_the_run_stats_cover_the_whole_scan(): void
    {
        $lostPet = $this->lostCase(look: null);
        $this->candidatePost(FoundPet::class, ['species' => 'cat', 'gender' => Gender::FEMALE->value]);
        $this->candidatePost(SeenPet::class, ['gender' => Gender::FEMALE->value]);
        $this->candidatePost(FoundPet::class, ['created_at' => '2018-12-01']);

        $run = $this->runReview($lostPet);

        $this->assertSame(2, $run->scanned_count);
        $this->assertSame(1, $run->stats['found']);
        $this->assertSame(1, $run->stats['seen']);
        $this->assertEquals(['species' => 1, 'sex' => 2, 'dates' => 0, 'radius' => 0, 'unplaced' => 0, 'closed' => 0], $run->stats['by_reason']);
        $this->assertFalse($run->stats['lost_has_photo_vectors']);
    }

    public function test_query_count_stays_flat_as_the_window_fills(): void
    {
        $lostPet = $this->lostCase();

        foreach (range(1, 4) as $i) {
            $this->candidatePost(FoundPet::class, ['species' => 'cat'], look: 0.3);
        }

        $small = $this->countQueries(fn () => $this->runReview($lostPet));

        $lostPet = $this->lostCase();

        foreach (range(1, 20) as $i) {
            $this->candidatePost(FoundPet::class, ['species' => 'cat'], look: 0.3);
        }

        $this->assertQueryCountAtMost($small, fn () => $this->runReview($lostPet));
    }

    public function test_a_case_without_location_cannot_be_reviewed(): void
    {
        $lostPet = $this->lostCase();
        $lostPet->location->forceFill(['lat' => null, 'lng' => null])->save();

        $this->expectException(CaseReviewNotBuildable::class);

        $this->runReview($lostPet->refresh());
    }

    private function item(int $runId, FoundPet|SeenPet $post): CaseReviewItem
    {
        return CaseReviewItem::query()
            ->where('case_review_run_id', $runId)
            ->where('kind', $post instanceof FoundPet ? 'found' : 'seen')
            ->where('counterpart_id', $post->id)
            ->firstOrFail();
    }

    private function countQueries(\Closure $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
