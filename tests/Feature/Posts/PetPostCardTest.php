<?php

namespace Tests\Feature\Posts;

use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Posts\PetPostCard;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetPostCard::class)]
class PetPostCardTest extends TestCase
{
    use DatabaseTransactions;

    private function cards(): PetPostCard
    {
        return app(PetPostCard::class);
    }

    private function lostPet(): LostPet
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'collar' => 'Y',
            'collar_color' => '#FF0000',
            'collar_description' => 'Collar rojo con chapita',
        ]);

        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'pet_name' => 'Bobby',
            'species' => Species::DOG->value,
            'lost_at' => now()->subDays(4),
            'location_id' => Location::factory()->create(['lat' => -34.60, 'lng' => -58.38])->id,
        ]);
    }

    public function test_it_describes_a_case_the_way_the_browser_expects(): void
    {
        $post = $this->lostPet()->load(['petable', 'location']);

        $card = $this->cards()->for($post);

        $this->assertSame($post->id, $card['id']);
        $this->assertSame($post->petable_id, $card['petId']);
        $this->assertSame('Bobby', $card['name']);
        $this->assertSame('lost', $card['status']);
        $this->assertSame('dog', $card['species']);
        $this->assertSame(-34.60, $card['latitude']);
        $this->assertSame(-58.38, $card['longitude']);
        $this->assertSame(4, $card['daysAgo']);
        $this->assertSame(now()->subDays(4)->format('Y-m-d'), $card['eventDate']);
        $this->assertStringContainsString('macho', $card['details']);
        $this->assertStringContainsString('Bobby', $card['story']);
        $this->assertSame(route('pet.profile', $post->petable_id), $card['link']);
        $this->assertNull($card['distance']);
    }

    public function test_it_only_hands_over_collar_details_when_the_pet_wears_one(): void
    {
        $withCollar = $this->cards()->for($this->lostPet()->load(['petable', 'location']));

        $pet = Pet::factory()->create(['collar' => 'N', 'collar_description' => 'no debería verse']);
        $without = $this->cards()->for(
            LostPet::factory()->create([
                'status' => PostStatus::ACTIVE->value,
                'petable_id' => $pet->id,
            ])->load(['petable', 'location'])
        );

        $this->assertSame('Y', $withCollar['collar']);
        $this->assertSame('', $withCollar['collarDescription'], 'A lost post keeps its collar details for verifying the owner.');
        $this->assertNull($withCollar['collarColor']);

        $this->assertSame('N', $without['collar']);
        $this->assertSame('', $without['collarDescription']);
        $this->assertNull($without['collarColor']);
    }

    public function test_a_sighting_hands_over_its_collar_details(): void
    {
        $pet = Pet::factory()->create(['collar' => 'Y', 'collar_color' => '#FF0000', 'collar_description' => 'Collar rojo con chapita']);
        $post = SeenPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ])->load(['petable', 'location']);

        $card = $this->cards()->for($post);

        $this->assertSame('Collar rojo con chapita', $card['collarDescription']);
        $this->assertSame('#FF0000', $card['collarColor']);
    }

    public function test_it_measures_the_distance_from_where_the_search_was_centred(): void
    {
        $post = $this->lostPet()->load(['petable', 'location']);

        $card = $this->cards()->for($post, -34.60, -58.50);

        $this->assertNotNull($card['distance']);
        $this->assertEqualsWithDelta(11.0, $card['distance'], 1.0);
    }

    public function test_a_sighting_is_labelled_as_one(): void
    {
        $post = SeenPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'species' => Species::CAT->value,
        ])->load(['petable', 'location']);

        $card = $this->cards()->for($post);

        $this->assertSame('seen', $card['status']);
        $this->assertSame('cat', $card['species']);
    }

    public function test_a_species_it_does_not_know_gets_a_neutral_pin(): void
    {
        $post = $this->lostPet();
        $post->species = 'ferret';
        $post->save();

        $card = $this->cards()->for($post->fresh()->load(['petable', 'location']));

        $this->assertSame('unknown', $card['species']);
    }

    public function test_it_shapes_a_whole_list_at_once(): void
    {
        $posts = collect([
            $this->lostPet()->load(['petable', 'location']),
            $this->lostPet()->load(['petable', 'location']),
        ]);

        $cards = $this->cards()->forAll($posts);

        $this->assertCount(2, $cards);
        $this->assertSame([0, 1], array_keys($cards));
        $this->assertSame($posts->first()->id, $cards[0]['id']);
    }
}
