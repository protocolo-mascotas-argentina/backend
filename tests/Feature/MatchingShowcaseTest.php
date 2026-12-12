<?php

namespace Tests\Feature;

use App\Actions\BuildMatchingShowcase;
use App\Actions\ScorePhotoSimilarity;
use App\Console\Commands\BuildMatchingShowcaseCommand;
use App\Console\Commands\ValidateMatchingShowcases;
use App\Enums\MediaCategory;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\MatchingShowcase;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetPhotoEmbedding;
use App\Models\PetPhotoSimilarity;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\MatchingShowcase\ShowcaseBuilder;
use App\Services\MatchingShowcase\ShowcaseGuard;
use App\Services\MatchingShowcase\ShowcaseNotBuildable;
use App\Services\MatchingShowcase\ShowcasePresenter;
use App\Services\MatchingShowcase\ShowcaseSampler;
use App\Services\Media\MediaClassification;
use App\Services\PhotoSimilarity\VectorCodec;
use App\Services\Process\Geo\RadiusCalc;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(ShowcaseBuilder::class)]
#[CoversClass(ShowcaseSampler::class)]
#[CoversClass(ShowcaseGuard::class)]
#[CoversClass(ShowcasePresenter::class)]
#[CoversClass(BuildMatchingShowcase::class)]
#[CoversClass(BuildMatchingShowcaseCommand::class)]
#[CoversClass(ValidateMatchingShowcases::class)]
#[CoversClass(MatchingShowcase::class)]
class MatchingShowcaseTest extends TestCase
{
    use DatabaseTransactions;

    private const LOST_LAT = -34.6000;

    private const LOST_LNG = -58.4000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2019-03-20 12:00:00'));

        config([
            'media-library.disk_name' => 'public',
            'biz.photo_similarity.embedding_model' => 'gemini-embedding-2',
            'biz.matching_showcase.window_days_before' => 7,
            'biz.matching_showcase.window_days_after' => 45,
            'biz.matching_showcase.default_radius_km' => 60,
            'biz.matching_showcase.min_photo_score' => 0.70,
            'biz.matching_showcase.max_finalists' => 6,
            'biz.matching_showcase.min_finalists' => 0,
            'biz.matching_showcase.max_photo_pairs' => 40,
            'biz.matching_showcase.max_tiles' => 150,
            'biz.matching_showcase.grid_km' => 0.5,
        ]);

        MatchingSettings::fake(['comparisonThreshold' => 700, 'matchThreshold' => 80]);

        Storage::fake('public');
        Storage::fake(config('filesystems.default'));
        Cache::forget(MatchingShowcase::PUBLIC_CACHE_KEY);
    }

    public function test_the_funnel_mirrors_the_engine_stage_by_stage_and_never_grows(): void
    {
        $lostPet = $this->lostCase();

        $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value]);
        $this->candidatePost(FoundPet::class, ['found_at' => '2019-03-01']);
        $this->candidatePost(FoundPet::class, [], -31.4200, -64.1800);
        $this->compare($lostPet, $this->candidatePost(FoundPet::class), 40);
        $lowPhoto = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $lowPhoto, 85);
        $this->photoScore($lostPet, $lowPhoto, 0.50);
        $found = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $found, 90);
        $this->photoScore($lostPet, $found, 0.91);
        $seen = $this->candidatePost(SeenPet::class, ['gender' => Gender::UNDETERMINED->value]);
        $this->compare($lostPet, $seen, 80);
        $this->photoScore($lostPet, $seen, 0.95);
        $this->candidatePost(FoundPet::class, ['created_at' => '2018-12-01']);

        $result = app(ShowcaseBuilder::class)->build($lostPet, spend: false);
        $snapshot = $result->snapshot;

        $this->assertSame(
            ['universe' => 8, 'species' => 7, 'sex' => 6, 'dates' => 5, 'radius' => 4, 'traits' => 3, 'photo' => 2],
            $snapshot['counts'],
        );
        $this->assertTrue($result->isPublishable());
        $this->assertSame(['seen', 'found'], array_column($snapshot['finalists'], 'kind'));
        $this->assertSame([95, 91], array_column($snapshot['finalists'], 'photo_score'));
        $this->assertSame([80, 90], array_column($snapshot['finalists'], 'trait_score'));
        $this->assertSame(route('pet.sightseeings.show', PetSightseeing::query()->where('seen_pet_id', $seen->id)->value('id')), $snapshot['finalists'][0]['url']);
        $this->assertSame(2, $snapshot['finalists'][1]['days_after']);
        $this->assertCount(8, $snapshot['tiles']);
        $this->assertSame([null, null], collect($snapshot['tiles'])->whereNotNull('f')->pluck('o')->all());
        $this->assertSame('Luna', $snapshot['lost']['name']);
        $this->assertStringContainsString('se publicaron 8 mascotas', $snapshot['stages'][0]['caption']);
        $this->assertStringContainsString('Descartamos 1 de otra especie.', $snapshot['stages'][1]['caption']);
        $this->assertSame('sex', $snapshot['stages'][2]['key'], 'Without photo vectors the look step is left out.');
        $this->assertStringContainsString('Descartamos 1 de otro sexo.', $snapshot['stages'][2]['caption']);
        $this->assertContains("found:{$found->id}", $result->postRefs);
        $this->assertContains("lost:{$lostPet->id}", $result->postRefs);
    }

    public function test_a_case_matched_only_by_sightings_builds(): void
    {
        $lostPet = $this->lostCase();
        $this->candidatePost(FoundPet::class, [], -31.4200, -64.1800);

        foreach ([0.93, 0.88] as $score) {
            $seen = $this->candidatePost(SeenPet::class);
            $this->compare($lostPet, $seen, 85);
            $this->photoScore($lostPet, $seen, $score);
        }

        $snapshot = app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot;

        $this->assertSame(2, $snapshot['counts']['photo']);
        $this->assertSame(['seen', 'seen'], array_column($snapshot['finalists'], 'kind'));
    }

    public function test_a_reunited_case_builds_from_the_scores_its_reunion_left_behind(): void
    {
        $lostPet = $this->lostCase();

        foreach ([0.94, 0.86] as $score) {
            $found = $this->candidatePost(FoundPet::class);
            $this->photoScore($lostPet, $found, $score);
        }

        $lostPet->update(['status' => PostStatus::REUNITED->value]);
        $this->travelTo(Carbon::parse('2020-06-01'));

        $this->assertTrue(MatchingShowcase::resolveLostPet($lostPet->petable->reference())?->is($lostPet));

        $result = app(ShowcaseBuilder::class)->build($lostPet->refresh(), spend: false);
        $expectedRadius = app(RadiusCalc::class)->determine($lostPet, 60, Carbon::parse('2019-04-24 23:59:59'));

        $this->assertSame($expectedRadius, $result->snapshot['radius_km']);
        $this->assertLessThan(RadiusCalc::MAX_RADUIS, $result->snapshot['radius_km']);
        $this->assertSame(2, $result->snapshot['counts']['radius']);
        $this->assertNotEmpty(array_filter($result->warnings, fn (string $warning): bool => str_contains($warning, 'no tenían puntaje guardado del motor')));
    }

    public function test_the_look_step_scores_same_species_posts_anywhere_before_any_other_filter(): void
    {
        $lostPet = $this->lostCase();
        $this->embed($lostPet->petable, [1, 0, 0, 0]);

        $farOtherSex = $this->candidatePost(FoundPet::class, ['gender' => Gender::FEMALE->value], -31.4200, -64.1800);
        $this->embed($farOtherSex->petable, [0.95, 0.31, 0, 0]);
        $unlike = $this->candidatePost(FoundPet::class);
        $this->embed($unlike->petable, [0, 1, 0, 0]);
        $cat = $this->candidatePost(FoundPet::class, ['species' => 'cat']);
        $this->embed($cat->petable, [1, 0, 0, 0]);
        $this->candidatePost(FoundPet::class);

        $snapshot = app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot;
        $look = collect($snapshot['stages'])->firstWhere('key', 'look');

        $this->assertSame(['universe', 'species', 'look', 'sex'], array_slice(array_column($snapshot['stages'], 'key'), 0, 4));
        $this->assertSame(0, $look['discarded']);
        $this->assertSame($snapshot['counts']['species'], $look['survivors']);
        $this->assertStringContainsString('una se parece a Luna', $look['caption']);
        $this->assertSame(70, $snapshot['look_threshold']);
        $this->assertEqualsCanonicalizing([95, 0, null, null], array_column($snapshot['tiles'], 'v'));
        $this->assertSame('sex', collect($snapshot['tiles'])->firstWhere('v', 95)['o']);
    }

    public function test_a_case_with_no_look_alike_yet_can_still_be_published(): void
    {
        $lostPet = $this->lostCase();
        $found = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $found, 90);
        $this->photoScore($lostPet, $found, 0.40);

        $result = app(ShowcaseBuilder::class)->build($lostPet, spend: false);

        $this->assertTrue($result->isPublishable());
        $this->assertSame([], $result->snapshot['finalists']);
        $this->assertSame('Todavía no apareció ninguna foto parecida.', collect($result->snapshot['stages'])->firstWhere('key', 'photo')['caption']);
        $this->assertNotEmpty(array_filter($result->warnings, fn (string $warning): bool => str_contains($warning, 'la página muestra la búsqueda en curso')));
    }

    public function test_the_page_only_claims_the_search_goes_on_while_the_case_is_open(): void
    {
        $lostPet = $this->lostCase();
        MatchingShowcase::factory()->published()->create([
            'lost_pet_id' => $lostPet->id,
            'post_refs' => ["lost:{$lostPet->id}"],
        ]);
        $presenter = app(ShowcasePresenter::class);

        $this->assertTrue($presenter->published()[0]['searching']);

        $lostPet->update(['status' => PostStatus::REUNITED->value]);

        $this->assertFalse($presenter->published()[0]['searching'], 'A status change must refresh the cached page data.');
    }

    public function test_the_timeline_offsets_and_daily_counts_follow_publication_dates(): void
    {
        $lostPet = $this->lostCase();

        $this->candidatePost(FoundPet::class, ['created_at' => '2019-03-08 10:00:00']);
        $this->candidatePost(FoundPet::class, ['created_at' => '2019-03-10 18:00:00']);
        $this->candidatePost(SeenPet::class, ['created_at' => '2019-03-15 09:00:00']);

        $snapshot = app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot;

        $this->assertSame(['start_day' => -7, 'end_day' => 10], $snapshot['window']);
        $this->assertSame('2019-03-10', $snapshot['lost']['date']);
        $this->assertEqualsCanonicalizing([-2, 0, 5], array_column($snapshot['tiles'], 'd'));
        $this->assertCount(18, $snapshot['per_day']);
        $this->assertSame(1, $snapshot['per_day'][12]);
        $this->assertSame(3, array_sum($snapshot['per_day']));
    }

    public function test_community_votes_on_a_tile_comparison_are_replayed_in_the_order_they_came(): void
    {
        $lostPet = $this->lostCase();
        $voted = $this->candidatePost(FoundPet::class, ['created_at' => '2019-03-10 18:00:00']);
        $silent = $this->candidatePost(SeenPet::class, ['created_at' => '2019-03-11 09:00:00']);
        $this->compare($lostPet, $voted, 90);
        $this->compare($lostPet, $silent, 90);
        $comparison = PetComparison::query()->where('found_pet_id', $voted->id)->sole();

        $this->travelTo(Carbon::parse('2019-03-12 06:00:00'));
        User::factory()->create()->upVote($comparison);
        $this->travelTo(Carbon::parse('2019-03-13 18:00:00'));
        User::factory()->create()->downVote($comparison);
        $this->travelTo(Carbon::parse('2019-03-20 12:00:00'));

        $tiles = collect(app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot['tiles']);

        $this->assertSame([[2.25, 1], [3.75, -1]], $tiles->firstWhere('k', 'found')['u']);
        $this->assertSame([], $tiles->firstWhere('k', 'seen')['u']);
    }

    public function test_a_tile_without_a_thumbnail_is_a_placeholder_never_the_original_upload(): void
    {
        $lostPet = $this->lostCase();
        $withThumb = $this->candidatePost(FoundPet::class, ['created_at' => '2019-03-10 18:00:00']);
        $withoutThumb = $this->candidatePost(SeenPet::class, ['created_at' => '2019-03-11 09:00:00']);
        $withThumb->petable->primaryPublicPhoto()->markAsConversionGenerated('thumb');
        $withoutThumb->petable->primaryPublicPhoto()->markAsConversionNotGenerated('thumb');

        $tiles = collect(app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot['tiles']);

        $this->assertStringContainsString('thumb', (string) $tiles->firstWhere('k', 'found')['p']);
        $this->assertNull($tiles->firstWhere('k', 'seen')['p']);
    }

    public function test_a_tile_replays_at_most_a_capped_number_of_votes(): void
    {
        $lostPet = $this->lostCase();
        $post = $this->candidatePost(FoundPet::class, ['created_at' => '2019-03-10 18:00:00']);
        $this->compare($lostPet, $post, 90);
        $comparison = PetComparison::query()->where('found_pet_id', $post->id)->sole();

        User::factory()->count(ShowcaseBuilder::MAX_VOTES_PER_TILE + 3)->create()->each(fn (User $user) => $user->upVote($comparison));

        $tile = app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot['tiles'][0];

        $this->assertCount(ShowcaseBuilder::MAX_VOTES_PER_TILE, $tile['u']);
    }

    public function test_an_owner_report_stretches_the_window_up_to_today(): void
    {
        config(['biz.matching_showcase.window_days_after' => 3]);
        $lostPet = $this->lostCase();
        $this->candidatePost(SeenPet::class, ['created_at' => '2019-03-18 09:00:00']);

        $showcase = app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot;
        $report = app(ShowcaseBuilder::class)->build($lostPet, spend: false, untilToday: true)->snapshot;

        $this->assertSame(3, $showcase['window']['end_day']);
        $this->assertSame(0, $showcase['counts']['universe']);
        $this->assertSame(10, $report['window']['end_day']);
        $this->assertSame(1, $report['counts']['universe']);
    }

    public function test_posts_are_split_by_whether_they_arrived_after_the_lost_post_went_up(): void
    {
        $lostPet = $this->lostCase();
        $lostPet->forceFill(['created_at' => '2019-03-10 12:00:00'])->saveQuietly();

        $this->candidatePost(FoundPet::class, ['created_at' => '2019-03-08 10:00:00']);
        $this->candidatePost(FoundPet::class, ['created_at' => '2019-03-10 18:00:00']);
        $this->candidatePost(SeenPet::class, ['created_at' => '2019-03-15 09:00:00']);

        $snapshot = app(ShowcaseBuilder::class)->build($lostPet->refresh(), spend: false)->snapshot;

        $this->assertSame(0.5, $snapshot['lost']['published_day']);
        $this->assertSame(2, $snapshot['counts_after']['universe']);
        $this->assertSame(2, array_sum($snapshot['per_day_after']));
        $this->assertSame(1, $snapshot['per_day_after'][7], 'The post from the evening of the loss arrived after the noon publication.');
        $this->assertEqualsCanonicalizing([-2 => false, 0 => true, 5 => true], array_column($snapshot['tiles'], 'a', 'd'));
        $this->assertStringContainsString('la única publicación que ya estaba', $snapshot['arrival_captions']['published']);
        $this->assertStringContainsString('una publicación ya estaba cuando se publicó Luna, y 2 llegaron después', $snapshot['arrival_captions']['summary']);

        foreach ($snapshot['finalists'] as $finalist) {
            $this->assertTrue($finalist['arrived_after']);
        }
    }

    public function test_a_case_published_after_every_post_says_nothing_new_arrived_yet(): void
    {
        $lostPet = $this->lostCase();
        $lostPet->forceFill(['created_at' => '2019-03-16 08:00:00'])->saveQuietly();

        $this->candidatePost(FoundPet::class, ['created_at' => '2019-03-12 10:00:00']);

        $snapshot = app(ShowcaseBuilder::class)->build($lostPet->refresh(), spend: false)->snapshot;

        $this->assertSame(0, $snapshot['counts_after']['universe']);
        $this->assertSame(0, array_sum($snapshot['per_day_after']));
        $this->assertFalse($snapshot['tiles'][0]['a']);
        $this->assertStringContainsString('Todavía no llegó ninguna nueva', $snapshot['arrival_captions']['summary']);
    }

    public function test_positions_are_snapped_to_the_grid_and_scaled_to_the_search_radius(): void
    {
        $lostPet = $this->lostCase();
        $this->candidatePost(FoundPet::class, [], self::LOST_LAT + 0.0901, self::LOST_LNG);

        $snapshot = app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot;
        $tile = $snapshot['tiles'][0];

        $this->assertEqualsWithDelta(0.0, $tile['x'], 0.0001);
        $this->assertEqualsWithDelta(round(-10.0 / $snapshot['radius_km'], 3), $tile['y'], 0.0001);
    }

    public function test_the_traits_stage_gates_on_the_engine_raw_score_like_the_engine_does(): void
    {
        $lostPet = $this->lostCase();
        $highPercentLowScore = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $highPercentLowScore, 95, 500);
        $lowPercentHighScore = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $lowPercentHighScore, 60, 800);
        $this->photoScore($lostPet, $lowPercentHighScore, 0.9);

        $snapshot = app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot;

        $this->assertSame(1, $snapshot['counts']['traits']);
        $this->assertSame([60], array_column($snapshot['finalists'], 'trait_score'));
    }

    public function test_pairs_the_engine_never_scored_are_scored_with_the_same_algorithm(): void
    {
        $lostPet = $this->lostCase();
        $this->candidatePost(FoundPet::class);

        $result = app(ShowcaseBuilder::class)->build($lostPet, spend: false);

        $this->assertSame(1, $result->snapshot['counts']['radius']);
        $this->assertNotEmpty(array_filter($result->warnings, fn (string $warning): bool => str_contains($warning, 'no tenían puntaje guardado del motor')));
    }

    public function test_engine_pairs_dropped_before_the_traits_stage_are_reported(): void
    {
        $lostPet = $this->lostCase();
        $this->compare($lostPet, $this->candidatePost(FoundPet::class, [], -31.4200, -64.1800), 95);

        $result = app(ShowcaseBuilder::class)->build($lostPet, spend: false);

        $this->assertNotEmpty(array_filter($result->warnings, fn (string $warning): bool => str_contains($warning, '1 pares que el motor guardó')));
    }

    public function test_a_case_with_fewer_than_two_photo_look_alikes_cannot_be_published(): void
    {
        config(['biz.matching_showcase.min_finalists' => 2]);
        $lostPet = $this->lostCase();
        $found = $this->candidatePost(FoundPet::class);
        $this->compare($lostPet, $found, 90);
        $this->photoScore($lostPet, $found, 0.92);

        $result = app(ShowcaseBuilder::class)->build($lostPet, spend: false);

        $this->assertFalse($result->isPublishable());
        $this->assertNotEmpty(array_filter($result->warnings, fn (string $warning): bool => str_contains($warning, 'Caso poco ilustrativo')));
    }

    public function test_missing_photo_scores_are_bought_once_within_the_cap(): void
    {
        config(['biz.matching_showcase.max_photo_pairs' => 2]);

        $lostPet = $this->lostCase();
        $posts = collect(range(1, 3))->map(function () use ($lostPet): FoundPet {
            $post = $this->candidatePost(FoundPet::class);
            $this->compare($lostPet, $post, 90);

            return $post;
        });

        $scorer = Mockery::mock(ScorePhotoSimilarity::class);
        $scorer->shouldReceive('execute')->twice()->andReturnUsing(
            fn (LostPet $lost, FoundPet $counterpart): PetPhotoSimilarity => $this->photoScore($lost, $counterpart, 0.9),
        );
        $this->app->instance(ScorePhotoSimilarity::class, $scorer);

        $this->assertSame(2, app(ShowcaseBuilder::class)->pendingPhotoPairs($lostPet));

        $result = app(ShowcaseBuilder::class)->build($lostPet);

        $this->assertSame(2, $result->photoPairsScored);
        $this->assertSame(2, $result->snapshot['counts']['photo']);
        $this->assertSame(3, $posts->count());
    }

    public function test_a_case_without_a_public_photo_is_refused(): void
    {
        $lostPet = $this->lostCase(withPhoto: false);

        $this->expectException(ShowcaseNotBuildable::class);

        app(ShowcaseBuilder::class)->build($lostPet, spend: false);
    }

    public function test_a_case_with_only_legacy_photos_uses_them(): void
    {
        $lostPet = $this->lostCase(withPhoto: false);
        $this->legacyThumb($lostPet->token);

        $result = app(ShowcaseBuilder::class)->build($lostPet, spend: false);

        $this->assertStringEndsWith("storage/uploads/{$lostPet->token}/thumb.jpg", $result->snapshot['lost']['photo']);
        $this->assertSame([], $result->mediaIds);
    }

    public function test_a_case_whose_photos_are_all_restricted_says_so(): void
    {
        $lostPet = $this->lostCase(withPhoto: false);
        $this->attachPhoto($lostPet->petable, visibility: 2);
        $this->legacyThumb($lostPet->token);

        $this->expectException(ShowcaseNotBuildable::class);
        $this->expectExceptionMessage('Todas las fotos de la mascota están reservadas o son internas.');

        app(ShowcaseBuilder::class)->build($lostPet->refresh(), spend: false);
    }

    public function test_a_case_with_a_photo_flagged_invalid_says_so(): void
    {
        $lostPet = $this->lostCase();
        $lostPet->petable->update(['photo_invalid_at' => now()]);

        $this->expectExceptionMessage('La foto de la mascota está marcada como inválida');

        app(ShowcaseBuilder::class)->build($lostPet->refresh(), spend: false);
    }

    public function test_restricted_candidates_are_never_drawn_from_their_legacy_copy(): void
    {
        $lostPet = $this->lostCase();
        $legacyOnly = $this->candidatePost(FoundPet::class);
        $legacyOnly->petable->clearMediaCollection('photos');
        $this->legacyThumb($legacyOnly->token);
        $restricted = $this->candidatePost(FoundPet::class);
        $restricted->petable->clearMediaCollection('photos');
        $this->attachPhoto($restricted->petable, visibility: 3);
        $this->legacyThumb($restricted->token);

        $tiles = app(ShowcaseBuilder::class)->build($lostPet, spend: false)->snapshot['tiles'];

        $this->assertCount(1, $tiles);
        $this->assertStringEndsWith("storage/uploads/{$legacyOnly->token}/thumb.jpg", $tiles[0]['p']);
    }

    public function test_the_cloud_is_a_proportional_sample_that_always_keeps_every_bucket(): void
    {
        $this->assertSame(['species' => 0], ShowcaseSampler::quotas(['species' => 5], 0));
        $this->assertSame(['a' => 3, 'b' => 1], ShowcaseSampler::quotas(['a' => 3, 'b' => 1], 10));

        $quotas = ShowcaseSampler::quotas(['species' => 900, 'dates' => 60, 'radius' => 38, 'traits' => 2], 100);

        $this->assertSame(100, array_sum($quotas));
        $this->assertSame(1, $quotas['traits']);
        $this->assertGreaterThan($quotas['dates'], $quotas['species']);
    }

    public function test_the_build_command_reports_spend_on_a_dry_run_and_publishes_on_request(): void
    {
        $lostPet = $this->lostCase();

        foreach ([0.9, 0.8] as $score) {
            $post = $this->candidatePost(FoundPet::class);
            $this->compare($lostPet, $post, 90);
            $this->photoScore($lostPet, $post, $score);
        }

        $this->artisan('app:build-matching-showcase', ['mmn' => (string) $lostPet->petable_id, '--dry-run' => true])
            ->expectsOutputToContain('Photo pairs a build would score (and may pay for): 0')
            ->assertSuccessful();
        $this->assertDatabaseMissing('matching_showcases', ['lost_pet_id' => $lostPet->id]);

        $this->artisan('app:build-matching-showcase', ['mmn' => $lostPet->petable->referenceCompact(), '--publish' => true])
            ->expectsOutputToContain('Published.')
            ->assertSuccessful();

        $showcase = MatchingShowcase::query()->where('lost_pet_id', $lostPet->id)->firstOrFail();
        $this->assertTrue($showcase->isPublished());
        $this->assertSame(2, $showcase->snapshot['counts']['photo']);
    }

    public function test_a_case_is_picked_by_its_mmn_and_a_bare_number_is_an_mmn_too(): void
    {
        Pet::factory()->count(3)->create();
        $lostPet = $this->lostCase();
        $this->assertNotSame($lostPet->id, $lostPet->petable_id);

        foreach ([$lostPet->petable->reference(), $lostPet->petable->referenceCompact(), 'mmn-'.$lostPet->petable_id, (string) $lostPet->petable_id] as $input) {
            $this->assertTrue(MatchingShowcase::resolveLostPet($input)?->is($lostPet), "Input '{$input}' should find the case.");
        }

        $this->assertFalse((bool) MatchingShowcase::resolveLostPet((string) $lostPet->id)?->is($lostPet));
        $this->assertNull(MatchingShowcase::resolveLostPet('MMC 12'));
        $this->assertNull(MatchingShowcase::resolveLostPet(FoundPet::factory()->create()->petable->reference()));
    }

    public function test_the_build_command_fails_for_an_unknown_case(): void
    {
        $this->artisan('app:build-matching-showcase', ['mmn' => '999999999'])
            ->expectsOutputToContain('No existe la mascota MMN 999999999.')
            ->assertFailed();

        $found = FoundPet::factory()->create();
        $this->artisan('app:build-matching-showcase', ['mmn' => $found->petable->reference()])
            ->expectsOutputToContain("MMN {$found->petable_id} es una mascota encontrada.")
            ->assertFailed();

        $this->artisan('app:build-matching-showcase', ['mmn' => 'MMC 12'])
            ->expectsOutputToContain('no es un código MMN')
            ->assertFailed();
    }

    public function test_a_rebuild_that_no_longer_passes_takes_the_showcase_off_the_page(): void
    {
        config(['biz.matching_showcase.min_finalists' => 2]);
        $lostPet = $this->lostCase();
        $showcase = MatchingShowcase::factory()->published()->create(['lost_pet_id' => $lostPet->id]);

        app(BuildMatchingShowcase::class)->execute($showcase, spend: false);

        $this->assertNull($showcase->refresh()->published_at);
        $this->assertFalse($showcase->snapshot['publishable']);
    }

    public function test_a_build_error_is_recorded_for_staff(): void
    {
        $showcase = MatchingShowcase::factory()->create(['lost_pet_id' => $this->lostCase(withPhoto: false)->id]);

        $this->assertNull(app(BuildMatchingShowcase::class)->execute($showcase, spend: false));
        $this->assertSame('La mascota no tiene ninguna foto, ni en la galería ni guardada con el formato anterior.', $showcase->refresh()->build_error);
    }

    public function test_a_photo_made_private_pulls_the_showcase_and_rings_staff(): void
    {
        Notification::fake();
        $admin = $this->staff();

        $pet = Pet::factory()->create();
        $media = $this->attachPhoto($pet);
        $showcase = MatchingShowcase::factory()->built([$media->id])->create(['published_at' => now()]);
        $untouched = MatchingShowcase::factory()->built([123456789])->create(['published_at' => now()]);

        $media->setCustomProperty(MediaClassification::KEY_VISIBILITY, 3)->save();

        $this->assertNotNull($showcase->refresh()->stale_at);
        $this->assertNull($showcase->published_at);
        $this->assertSame('Una foto de la vitrina dejó de ser pública.', $showcase->stale_reason);
        $this->assertTrue($untouched->refresh()->isPublished());
        Notification::assertSentTo($admin, InAppNotification::class);
    }

    public function test_deleting_a_shown_post_flags_the_showcase(): void
    {
        $found = FoundPet::factory()->create();
        $showcase = MatchingShowcase::factory()->built([], ["found:{$found->id}"])->create(['published_at' => now()]);

        $found->delete();

        $this->assertNotNull($showcase->refresh()->stale_at);
        $this->assertFalse($showcase->isPublished());
    }

    public function test_the_nightly_check_catches_what_the_events_missed(): void
    {
        $pet = Pet::factory()->create();
        $media = $this->attachPhoto($pet);
        $healthy = MatchingShowcase::factory()->built([$media->id])->create(['published_at' => now()]);
        $broken = MatchingShowcase::factory()->built([$media->id], ['seen:999999999'])->create(['published_at' => now()]);

        $this->artisan('app:validate-matching-showcases')
            ->expectsOutputToContain('Showcases flagged stale: 1')
            ->assertSuccessful();

        $this->assertTrue($healthy->refresh()->isPublished());
        $this->assertNotNull($broken->refresh()->stale_at);
    }

    public function test_links_are_only_handed_out_once_the_owner_was_consulted(): void
    {
        $snapshot = MatchingShowcase::factory()->built()->make()->snapshot;
        $snapshot['lost']['url'] = 'https://example.test/luna';
        $snapshot['finalists'] = [['kind' => 'found', 'url' => 'https://example.test/pair']];

        $showcase = MatchingShowcase::factory()->published()->create(['snapshot' => $snapshot]);
        $presenter = app(ShowcasePresenter::class);

        $this->assertNull($presenter->published()[0]['lost']['url']);
        $this->assertNull($presenter->published()[0]['finalists'][0]['url']);

        $showcase->update(['owner_consulted' => true]);

        $this->assertSame('https://example.test/luna', $presenter->published()[0]['lost']['url']);
        $this->assertSame('https://example.test/pair', $presenter->published()[0]['finalists'][0]['url']);
    }

    public function test_only_published_fresh_showcases_reach_the_page_in_order(): void
    {
        $second = MatchingShowcase::factory()->published()->create(['position' => 2]);
        $first = MatchingShowcase::factory()->published()->create(['position' => 1]);
        MatchingShowcase::factory()->built()->create();
        MatchingShowcase::factory()->published()->create(['stale_at' => now()]);

        $this->assertCount(2, app(ShowcasePresenter::class)->published());
        $this->assertSame([$first->id, $second->id], MatchingShowcase::query()->published()->orderBy('position')->pluck('id')->all());
    }

    private function lostCase(bool $withPhoto = true): LostPet
    {
        $pet = Pet::factory()->create(['name' => 'Luna', 'species' => Species::DOG->value]);

        if ($withPhoto) {
            $this->attachPhoto($pet);
        }

        return LostPet::factory()->create([
            'species' => 'dog',
            'gender' => Gender::MALE->value,
            'lost_at' => '2019-03-10',
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => Location::factory()->create(['lat' => self::LOST_LAT, 'lng' => self::LOST_LNG])->id,
            'user_id' => User::factory(),
        ])->refresh();
    }

    /**
     * @param  class-string<FoundPet|SeenPet>  $class
     * @param  array<string, mixed>  $attributes
     */
    private function candidatePost(string $class, array $attributes = [], float $lat = self::LOST_LAT + 0.01, float $lng = self::LOST_LNG + 0.01): FoundPet|SeenPet
    {
        $pet = Pet::factory()->create(['species' => ($attributes['species'] ?? 'dog') === 'cat' ? Species::CAT->value : Species::DOG->value]);
        $this->attachPhoto($pet);
        $dateColumn = $class === FoundPet::class ? 'found_at' : 'seen_at';

        $post = $class::factory()->create(array_merge([
            'species' => 'dog',
            'gender' => Gender::MALE->value,
            $dateColumn => '2019-03-12',
            'created_at' => '2019-03-12 10:00:00',
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => Location::factory()->create(['lat' => $lat, 'lng' => $lng])->id,
        ], $attributes));

        return $post->refresh();
    }

    private function compare(LostPet $lostPet, FoundPet|SeenPet $post, int $match, ?int $score = null): void
    {
        $attributes = ['lost_pet_id' => $lostPet->id, 'score' => $score ?? $match * 10, 'match' => $match, 'version' => 6, 'distance' => 1];

        $post instanceof FoundPet
            ? PetComparison::create([...$attributes, 'found_pet_id' => $post->id])
            : PetSightseeing::create([...$attributes, 'seen_pet_id' => $post->id]);
    }

    private function photoScore(LostPet $lostPet, FoundPet|SeenPet $post, float $score): PetPhotoSimilarity
    {
        return PetPhotoSimilarity::create([
            'lost_pet_id' => $lostPet->id,
            'counterpart_type' => $post->getMorphClass(),
            'counterpart_id' => $post->id,
            'model' => 'gemini-embedding-2',
            'score' => $score,
        ]);
    }

    /**
     * @param  array<int, float>  $vector
     */
    private function embed(Pet $pet, array $vector): void
    {
        PetPhotoEmbedding::create([
            'media_id' => $pet->allPhotos()->first()->id,
            'pet_id' => $pet->id,
            'model' => 'gemini-embedding-2',
            'dimensions' => count($vector),
            'vector' => VectorCodec::encode($vector),
        ]);
    }

    private function legacyThumb(string $token): void
    {
        Storage::put("public/uploads/{$token}/thumb.jpg", $this->createMinimalJpeg());
    }

    private function staff(): User
    {
        Permission::findOrCreate('system');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();
        $user->givePermissionTo('system');

        return $user;
    }

    private function attachPhoto(Pet $pet, int $visibility = 1): Media
    {
        $media = $pet->addMediaFromString($this->createMinimalJpeg())
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->withCustomProperties([
                MediaClassification::KEY_CATEGORY => MediaCategory::PetPhoto->value,
                MediaClassification::KEY_VISIBILITY => $visibility,
            ])
            ->toMediaCollection('photos');

        $pet->unsetRelation('media');

        return $media;
    }

    private function createMinimalJpeg(): string
    {
        $image = imagecreatetruecolor(20, 20);
        imagefill($image, 0, 0, imagecolorallocate($image, 120, 80, 40));

        ob_start();
        imagejpeg($image, null, 85);
        $content = ob_get_clean();

        imagedestroy($image);

        return $content;
    }
}
