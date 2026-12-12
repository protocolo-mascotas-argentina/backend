<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SocialGroup;
use App\Services\SocialGroups\FindGroupsForPost;
use App\Utils\Enums\Species;
use App\View\Components\Pet\V2\SocialGroups;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(FindGroupsForPost::class)]
#[CoversClass(SocialGroups::class)]
class PetSocialGroupsWidgetTest extends TestCase
{
    use DatabaseTransactions;

    private const OBELISCO_LAT = -34.6037;

    private const OBELISCO_LNG = -58.3816;

    private function postAtObelisco(Species $species = Species::DOG): LostPet
    {
        return LostPet::factory()->create([
            'location_id' => Location::factory()->create([
                'lat' => self::OBELISCO_LAT,
                'lng' => self::OBELISCO_LNG,
            ])->id,
            'petable_id' => Pet::factory()->create(['species' => $species->value])->id,
            'petable_type' => Pet::class,
        ]);
    }

    public function test_it_suggests_groups_whose_coverage_reaches_the_post(): void
    {
        $near = SocialGroup::factory()
            ->at(self::OBELISCO_LAT, self::OBELISCO_LNG, 10)
            ->create(['name' => 'Perdidos CABA centro']);

        // Rosario: ~280 km away, so its 20 km circle does not reach the post.
        SocialGroup::factory()
            ->at(-32.9442, -60.6505, 20)
            ->create(['name' => 'Perdidos Rosario']);

        $groups = app(FindGroupsForPost::class)->handle($this->postAtObelisco());

        $this->assertSame([$near->id], $groups->pluck('id')->all());
    }

    public function test_a_wide_enough_radius_reaches_a_far_away_post(): void
    {
        $provincial = SocialGroup::factory()
            ->at(-32.9442, -60.6505, 400)
            ->create(['name' => 'Mascotas perdidas Argentina']);

        $groups = app(FindGroupsForPost::class)->handle($this->postAtObelisco());

        $this->assertSame([$provincial->id], $groups->pluck('id')->all());
    }

    public function test_groups_of_another_species_are_not_suggested(): void
    {
        $dogs = SocialGroup::factory()
            ->at(self::OBELISCO_LAT, self::OBELISCO_LNG, 10)
            ->forSpecies(Species::DOG)
            ->create(['name' => 'Perros perdidos CABA']);

        $both = SocialGroup::factory()
            ->at(self::OBELISCO_LAT, self::OBELISCO_LNG, 10)
            ->forSpecies(Species::ANY)
            ->create(['name' => 'Mascotas perdidas CABA']);

        SocialGroup::factory()
            ->at(self::OBELISCO_LAT, self::OBELISCO_LNG, 10)
            ->forSpecies(Species::CAT)
            ->create(['name' => 'Gatos perdidos CABA']);

        $groups = app(FindGroupsForPost::class)->handle($this->postAtObelisco(Species::DOG));

        $this->assertEqualsCanonicalizing([$dogs->id, $both->id], $groups->pluck('id')->all());
    }

    public function test_hidden_low_rated_and_uncoordinated_groups_are_not_suggested(): void
    {
        SocialGroup::factory()->at(self::OBELISCO_LAT, self::OBELISCO_LNG, 10)->hidden()->create();
        SocialGroup::factory()->at(self::OBELISCO_LAT, self::OBELISCO_LNG, 10)->create(['rating' => 1]);
        SocialGroup::factory()->create(['center_lat' => null, 'center_lng' => null]);

        $groups = app(FindGroupsForPost::class)->handle($this->postAtObelisco());

        $this->assertTrue($groups->isEmpty());
    }

    public function test_the_card_renders_the_suggested_groups(): void
    {
        $group = SocialGroup::factory()
            ->at(self::OBELISCO_LAT, self::OBELISCO_LNG, 10)
            ->create(['name' => 'Perdidos CABA centro']);

        $this->blade('<x-pet.v2.social-groups :post="$post" />', ['post' => $this->postAtObelisco()])
            ->assertSee('Grupos de la zona')
            ->assertSee($group->name)
            ->assertSee($group->url);
    }

    public function test_the_card_renders_nothing_without_matching_groups(): void
    {
        $this->blade('<x-pet.v2.social-groups :post="$post" />', ['post' => $this->postAtObelisco()])
            ->assertDontSee('Grupos de la zona');
    }
}
