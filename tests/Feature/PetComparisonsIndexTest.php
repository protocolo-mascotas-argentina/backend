<?php

namespace Tests\Feature;

use App\Http\Controllers\ComparisonsController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ComparisonsController::class)]
class PetComparisonsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_a_lost_pets_comparisons_without_lazy_loading(): void
    {
        $lostPet = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $this->comparison($lostPet, FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]));
        $this->comparison($lostPet, FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]));

        $response = $this->get(route('pet.comparisons.index', $lostPet->petable));

        $response->assertOk();
        $this->assertCount(2, $response->viewData('petComparisons'));
    }

    public function test_lists_a_found_pets_comparisons_without_lazy_loading(): void
    {
        $foundPet = FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $this->comparison(LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]), $foundPet);

        $response = $this->get(route('pet.comparisons.index', $foundPet->petable));

        $response->assertOk();
        $this->assertCount(1, $response->viewData('petComparisons'));
    }

    public function test_a_pet_without_lost_or_found_post_lists_nothing(): void
    {
        $this->comparison(
            LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]),
            FoundPet::factory()->create(['status' => PostStatus::ACTIVE->value]),
        );

        $response = $this->get(route('pet.comparisons.index', Pet::factory()->create()));

        $response->assertOk();
        $this->assertCount(0, $response->viewData('petComparisons'));
    }

    public function test_the_page_is_not_indexed(): void
    {
        $lostPet = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $this->get(route('pet.comparisons.index', $lostPet->petable))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false);
    }

    private function comparison(LostPet $lostPet, FoundPet $foundPet): PetComparison
    {
        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }
}
