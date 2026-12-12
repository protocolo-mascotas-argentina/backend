<?php

namespace Tests\Feature;

use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Services\Comparison\FoundPetScanner;
use App\Services\Exchange\ExchangeProtocol;
use App\Services\Process\Geo\DistanceCalc;
use App\Services\Process\Geo\RadiusCalc;
use App\Services\Process\PetCompare\PetCompare;
use App\Services\Standards\MeidamDocumentValidator;
use App\Services\Standards\MeidamExchange;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * The comparison annex of MEIDAM-AR Intercambio describes one engine version
 * exactly. Bumping the engine fails here until a new protocol version
 * describes it, and every reference vector must still come out the same.
 */
#[CoversClass(PetCompare::class)]
#[CoversClass(FoundPetScanner::class)]
class MeidamComparisonAnnexTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Pet columns a vector sets, null when the document leaves them out, so no
     * factory default sneaks into the score.
     */
    private const array PET_COLUMNS = [
        'species', 'gender', 'size', 'coat_length', 'coat_color_1', 'coat_color_2', 'coat_color_3', 'eyes_color',
        'tail_length', 'is_neutered', 'collar', 'collar_color', 'idtag', 'date_of_birth',
    ];

    private const float TOLERANCE = 0.0001;

    protected function setUp(): void
    {
        parent::setUp();

        app(MatchingSettings::class)->matchThreshold = 80;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_annex_describes_the_running_engine(): void
    {
        $this->assertSame(app(PetCompare::class)->engine(), $this->annex()['engine']);
    }

    public function test_the_annex_lists_every_weight_the_engine_uses(): void
    {
        $engine = app(PetCompare::class);
        $criteria = collect($this->annex()['criteria']);

        $this->assertSame($engine->getMaxScore(), $criteria->sum('weight'));
        $this->assertCount(13, $criteria);
    }

    public function test_search_results_name_the_engine(): void
    {
        $search = collect(app(MeidamExchange::class)->read(ExchangeProtocol::VERSION)['endpoints'])->firstWhere('key', 'search');

        $this->assertSame(app(PetCompare::class)->engine(), $search['response']['example']['engine']);
    }

    public function test_every_reference_vector_reproduces(): void
    {
        $vectors = $this->annex()['vectors'];

        $this->assertNotEmpty($vectors);

        foreach ($vectors as $vector) {
            $this->assertVectorReproduces($vector);
        }
    }

    /**
     * @param  array<string, mixed>  $vector
     */
    private function assertVectorReproduces(array $vector): void
    {
        $key = $vector['key'];
        $validator = app(MeidamDocumentValidator::class);
        $this->assertSame([], $validator->validate($vector['left'], ExchangeProtocol::DATA_VERSION));
        $this->assertSame([], $validator->validate($vector['right'], ExchangeProtocol::DATA_VERSION));

        Carbon::setTestNow(Carbon::parse($vector['at']));

        $lost = $this->livePost(LostPet::class, $vector['left'], 'lost_pet');
        $found = $this->livePost(FoundPet::class, $vector['right'], 'found_pet');

        app(FoundPetScanner::class)->scanLostPet($lost);
        $stored = PetComparison::query()->where('lost_pet_id', $lost->id)->where('found_pet_id', $found->id)->first();

        $engine = app(PetCompare::class);
        $radius = app(RadiusCalc::class)->determine($lost, FoundPetScanner::DEFAULT_RADIUS);
        $distance = app(DistanceCalc::class)->calculate($lost->location->lat, $lost->location->lng, $found->location->lat, $found->location->lng);

        $physical = $engine->getMatchPercentage($engine->getScore($lost->petable, $found->petable));
        $score = $engine->getScore($lost->petable, $found->petable, $distance, $radius);

        $actual = [
            'preselected' => $stored !== null,
            'criteria' => array_map(fn (?float $value): ?float => $value === null ? null : round($value, 4), $engine->getCriteria()),
            'score' => round($score, 4),
            'applicable_weight' => round($engine->getApplicableWeight(), 4),
            'percentage' => (int) $engine->getMatchPercentage($score),
            'physical' => (int) $physical,
            'distance_km' => round($distance, 1),
            'radius_km' => $radius,
        ];

        $expected = $vector['expected'];

        $this->assertSame($expected['preselected'], $actual['preselected'], "{$key}: preselected");
        $this->assertSame($expected['percentage'], $actual['percentage'], "{$key}: percentage");
        $this->assertSame($expected['physical'], $actual['physical'], "{$key}: physical");
        $this->assertSame($expected['radius_km'], $actual['radius_km'], "{$key}: radius_km");
        $this->assertEqualsWithDelta($expected['distance_km'], $actual['distance_km'], 0.05, "{$key}: distance_km");
        $this->assertEqualsWithDelta($expected['score'], $actual['score'], self::TOLERANCE, "{$key}: score");
        $this->assertEqualsWithDelta($expected['applicable_weight'], $actual['applicable_weight'], self::TOLERANCE, "{$key}: applicable_weight");
        $this->assertSame(array_keys($expected['criteria']), array_keys($actual['criteria']), "{$key}: criteria");

        foreach ($expected['criteria'] as $criterion => $value) {
            $value === null
                ? $this->assertNull($actual['criteria'][$criterion], "{$key}: {$criterion}")
                : $this->assertEqualsWithDelta($value, $actual['criteria'][$criterion], self::TOLERANCE, "{$key}: {$criterion}");
        }

        if ($stored !== null) {
            $this->assertSame($actual['percentage'], (int) $stored->match, "{$key}: stored match");
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function annex(): array
    {
        return app(MeidamExchange::class)->read(ExchangeProtocol::VERSION)['comparison'];
    }

    /**
     * One side of a vector as a live post of ours.
     *
     * @template T of LostPet|FoundPet
     *
     * @param  class-string<T>  $model
     * @param  array<string, mixed>  $document
     * @return T
     */
    private function livePost(string $model, array $document, string $caseKey): LostPet|FoundPet
    {
        $traits = array_merge(array_fill_keys(self::PET_COLUMNS, null), array_intersect_key($document['pet'], array_flip(self::PET_COLUMNS)));
        /** @var Pet $pet */
        $pet = Pet::factory()->create([...$traits, 'breed_id' => null]);
        $case = $document[$caseKey];
        /** @var Location $location */
        $location = Location::factory()->create([
            'lat' => $case['location']['lat'],
            'lng' => $case['location']['lng'],
            'state' => $case['location']['state'],
        ]);
        $dateColumn = (new $model)->kind()->dateColumn();

        return $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'species' => $pet->species,
            'gender' => $pet->gender,
            'status' => PostStatus::ACTIVE->value,
            $dateColumn => $case[$dateColumn],
        ])->refresh();
    }
}
