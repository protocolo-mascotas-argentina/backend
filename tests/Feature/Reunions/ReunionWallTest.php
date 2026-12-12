<?php

namespace Tests\Feature\Reunions;

use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Models\Testimonial;
use App\Services\Reunions\ReunionCard;
use App\Services\Reunions\ReunionWall;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ReunionWall::class)]
#[CoversClass(ReunionCard::class)]
class ReunionWallTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_the_wall_lists_reported_reunions_and_reunited_posts(): void
    {
        $reunion = $this->reunionWithLostPost();
        $markedLost = $this->reunitedLost();
        $markedFound = $this->reunitedFound();

        LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'species' => 'D']);

        $keys = $this->cardKeys();

        $this->assertEqualsCanonicalizing(
            ["reunion-{$reunion->id}", "lost-{$markedLost->id}", "found-{$markedFound->id}"],
            $keys,
        );
    }

    public function test_a_post_tied_to_a_reunion_record_is_not_counted_twice(): void
    {
        $reunion = $this->reunionWithLostPost();

        $this->assertSame(["reunion-{$reunion->id}"], $this->cardKeys());
    }

    public function test_seen_only_reunions_stay_off_the_wall(): void
    {
        $seen = SeenPet::factory()->create(['status' => PostStatus::REUNITED->value]);
        $reunion = ReunitedPet::factory()->create();
        $seen->forceFill(['reunited_pet_id' => $reunion->id])->save();

        $this->assertSame([], $this->cardKeys());
    }

    public function test_reunited_lost_and_found_posts_tied_by_a_match_case_are_one_card(): void
    {
        $lost = $this->reunitedLost(['lost_at' => now()->subDays(10), 'reunited_at' => null]);
        $found = $this->reunitedFound(['found_at' => now()->subDays(8), 'reunited_at' => now()->subDays(2)]);

        MatchCase::factory()->create(['lost_pet_id' => $lost->id, 'found_pet_id' => $found->id]);

        $cards = app(ReunionWall::class)->page([], 1, null)->getCollection();

        $this->assertSame(["lost-{$lost->id}"], $cards->map->key()->all());
        $this->assertSame(6, $cards->first()->timeline->fosterDays);
        $this->assertSame(8, $cards->first()->timeline->lostForDays);
    }

    public function test_hidden_cards_leave_the_wall_but_still_count(): void
    {
        $this->reunionWithLostPost()->update(['reunions_wall_hidden_at' => now()]);
        $visible = $this->reunitedLost();

        $wall = app(ReunionWall::class);

        $this->assertSame(["lost-{$visible->id}"], $this->cardKeys());
        $this->assertSame(2, $wall->stats()['total']);
    }

    public function test_cards_filter_by_species_province_and_long_searches(): void
    {
        $dog = $this->reunitedLost(['species' => 'D', 'lost_at' => now()->subDays(45), 'reunited_at' => now()->subDay()], 'Córdoba');
        $cat = $this->reunitedLost(['species' => 'C', 'lost_at' => now()->subDays(3), 'reunited_at' => now()->subDay()], 'Mendoza');

        $wall = app(ReunionWall::class);

        $this->assertSame(["lost-{$cat->id}"], $wall->page(['species' => 'C'], 1, null)->getCollection()->map->key()->all());
        $this->assertSame(["lost-{$dog->id}"], $wall->page(['province' => 'Córdoba'], 1, null)->getCollection()->map->key()->all());
        $this->assertSame(["lost-{$dog->id}"], $wall->page(['long' => true], 1, null)->getCollection()->map->key()->all());
        $this->assertSame(['Córdoba', 'Mendoza'], $wall->provinces());
    }

    public function test_only_an_approved_testimonial_reaches_a_card(): void
    {
        $approved = $this->reunionWithLostPost();
        Testimonial::factory()->create(['reunited_pet_id' => $approved->id, 'public_message' => 'Volvió a casa', 'person_name' => 'Familia Pérez']);

        $pending = $this->reunionWithLostPost();
        Testimonial::factory()->unapproved()->create(['reunited_pet_id' => $pending->id, 'public_message' => 'Llamame al 1155554444']);

        $cards = app(ReunionWall::class)->page([], 1, null)->getCollection()->keyBy->key();

        $this->assertSame('Volvió a casa', $cards["reunion-{$approved->id}"]->testimonial);
        $this->assertSame('Familia Pérez', $cards["reunion-{$approved->id}"]->testimonialAuthor);
        $this->assertNull($cards["reunion-{$pending->id}"]->testimonial);
    }

    public function test_a_card_names_how_the_family_found_the_pet(): void
    {
        $reunion = $this->reunionWithLostPost(['source' => 'flyer']);

        $card = app(ReunionWall::class)->page([], 1, null)->first();

        $this->assertSame($reunion->id, $card->id);
        $this->assertSame(config('biz.reunited.sources.flyer'), $card->sourceLabel);
    }

    public function test_reunions_that_started_with_a_match_here_lead_the_wall(): void
    {
        $olderOurs = $this->reunionWithLostPost(['source' => 'mision_mascota', 'reunited_at' => now()->subDays(30)]);
        $newestFlyer = $this->reunionWithLostPost(['source' => 'flyer', 'reunited_at' => now()]);
        $marked = $this->reunitedLost(['reunited_at' => now()->subDay()]);
        $newerOurs = $this->reunionWithLostPost(['source' => 'mision_mascota', 'reunited_at' => now()->subDays(10)]);

        $cards = app(ReunionWall::class)->page([], 1, null)->getCollection();

        $this->assertSame(
            ["reunion-{$newerOurs->id}", "reunion-{$olderOurs->id}", "reunion-{$newestFlyer->id}", "lost-{$marked->id}"],
            $cards->map->key()->all(),
        );
        $this->assertSame([true, true, false, false], $cards->pluck('viaMisionMascota')->all());
    }

    public function test_insights_stay_hidden_below_the_minimum_sample(): void
    {
        config(['biz.reunited.wall.min_sample' => 3]);

        $this->reunitedLost();
        $this->reunitedLost();

        $stats = app(ReunionWall::class)->stats();

        $this->assertSame(2, $stats['total']);
        $this->assertNull($stats['medianDays']);
        $this->assertNull($stats['withinWeekPct']);
        $this->assertNull($stats['sources']);
        $this->assertNull($stats['earlyReport']);
        $this->assertNull($stats['provinces']);
    }

    public function test_insights_show_once_enough_reunions_back_them(): void
    {
        config(['biz.reunited.wall.min_sample' => 2]);

        foreach ([2, 4] as $days) {
            $this->reunionWithLostPost(['source' => 'neighbor', 'reunited_at' => now()], [
                'lost_at' => now()->subDays($days),
                'reported_at' => now()->subDays($days),
            ]);
        }

        foreach ([20, 40] as $days) {
            $this->reunionWithLostPost(['source' => 'flyer', 'reunited_at' => now()], [
                'lost_at' => now()->subDays($days),
                'reported_at' => now()->subDays($days - 5),
            ]);
        }

        $stats = app(ReunionWall::class)->stats();

        $this->assertSame(4, $stats['total']);
        $this->assertSame(12, $stats['medianDays']);
        $this->assertSame(50, $stats['withinWeekPct']);
        $this->assertSame(1, $stats['longSearches']);
        $this->assertSame(['early' => 3, 'late' => 30], $stats['earlyReport']);
        $this->assertSame(50, $stats['sources'][config('biz.reunited.sources.flyer')]);
        $this->assertSame(['Buenos Aires' => 4], $stats['provinces']);
    }

    public function test_the_early_report_insight_is_never_claimed_when_the_data_disagrees(): void
    {
        config(['biz.reunited.wall.min_sample' => 1]);

        $this->reunitedLost(['lost_at' => now()->subDays(30), 'reported_at' => now()->subDays(30), 'reunited_at' => now()]);
        $this->reunitedLost(['lost_at' => now()->subDays(10), 'reported_at' => now()->subDays(5), 'reunited_at' => now()]);

        $this->assertNull(app(ReunionWall::class)->stats()['earlyReport']);
    }

    public function test_the_card_behind_a_pet_is_found_for_its_owner(): void
    {
        $reunion = $this->reunionWithLostPost();
        $marked = $this->reunitedLost();
        $active = LostPet::factory()->create();

        $wall = app(ReunionWall::class);

        $this->assertTrue($wall->subjectForPet($reunion->lost->petable)->is($reunion));
        $this->assertTrue($wall->subjectForPet($marked->petable)->is($marked));
        $this->assertNull($wall->subjectForPet($active->petable));
    }

    /**
     * @param  array<string, mixed>  $reunionAttributes
     * @param  array<string, mixed>  $lostAttributes
     */
    private function reunionWithLostPost(array $reunionAttributes = [], array $lostAttributes = []): ReunitedPet
    {
        $lost = LostPet::factory()->create(array_merge([
            'status' => PostStatus::REUNITED->value,
            'species' => 'D',
            'lost_at' => now()->subDays(5),
        ], $lostAttributes));

        $reunion = ReunitedPet::factory()->create(array_merge([
            'lost_id' => $lost->id,
            'species' => 'D',
            'reunited_at' => now(),
        ], $reunionAttributes));

        $lost->forceFill(['reunited_pet_id' => $reunion->id, 'reunited_at' => $reunion->reunited_at])->save();

        return $reunion;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function reunitedLost(array $attributes = [], string $province = 'Buenos Aires'): LostPet
    {
        return LostPet::factory()->create(array_merge([
            'status' => PostStatus::REUNITED->value,
            'species' => 'D',
            'lost_at' => now()->subDays(5),
            'reunited_at' => now(),
            'location_id' => Location::factory()->create(['state' => $province]),
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function reunitedFound(array $attributes = []): FoundPet
    {
        return FoundPet::factory()->create(array_merge([
            'status' => PostStatus::REUNITED->value,
            'species' => 'C',
            'found_at' => now()->subDays(4),
            'reunited_at' => now(),
        ], $attributes));
    }

    /**
     * @return array<int, string>
     */
    private function cardKeys(): array
    {
        return app(ReunionWall::class)->page([], 1, null)->getCollection()->map->key()->all();
    }
}
