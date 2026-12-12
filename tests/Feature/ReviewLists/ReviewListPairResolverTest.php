<?php

namespace Tests\Feature\ReviewLists;

use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Services\ReviewList\ReviewListPairResolver;
use App\View\Components\ReviewLists\AddToList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\ReviewLists\Concerns\BuildsReviewLists;
use Tests\TestCase;

#[CoversClass(ReviewListPairResolver::class)]
#[CoversClass(AddToList::class)]
class ReviewListPairResolverTest extends TestCase
{
    use BuildsReviewLists;
    use RefreshDatabase;

    public function test_pair_codes_point_at_existing_pairs(): void
    {
        $comparison = $this->comparison();
        $sighting = $this->sighting();
        $resolver = app(ReviewListPairResolver::class);

        $this->assertTrue($resolver->resolve('mms-'.$comparison->id)->is($comparison));
        $this->assertTrue($resolver->resolve($sighting->reference())->is($sighting));
    }

    public function test_two_pet_codes_reuse_the_pair_the_engine_already_scored(): void
    {
        $lost = $this->lostPost();
        $seen = $this->seenPost();
        $sighting = $this->sighting($lost, $seen);

        $pair = app(ReviewListPairResolver::class)->resolve("{$lost->petable->reference()} y {$seen->petable->reference()}");

        $this->assertInstanceOf(PetSightseeing::class, $pair);
        $this->assertTrue($pair->is($sighting));
        $this->assertSame(1, PetSightseeing::query()->count());
    }

    public function test_two_lost_pets_are_not_a_pair(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ReviewListPairResolver::class)->resolve(
            "{$this->lostPost()->petable->reference()} + {$this->lostPost()->petable->reference()}"
        );
    }

    public function test_bad_lines_are_reported_without_dropping_the_good_ones(): void
    {
        $comparison = $this->comparison();

        $resolved = app(ReviewListPairResolver::class)->resolveMany("{$comparison->reference()}\nhola\nMMA 0, MMN 999999 + MMN 999998");

        $this->assertCount(1, $resolved['pairs']);
        $this->assertCount(3, $resolved['errors']);
        $this->assertSame(0, PetComparison::query()->where('id', '!=', $comparison->id)->count());
    }

    public function test_the_add_to_list_button_is_only_for_the_team(): void
    {
        Storage::fake('public');
        Permission::findOrCreate('manage posts');
        $comparison = $this->comparison();

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertDontSee('Agregar a lista');

        $this->actingAs($this->curator())
            ->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('Agregar a lista');
    }
}
