<?php

namespace Tests\Feature;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Traits\HasPrivateAccessories;
use App\Utils\Enums\Collar;
use App\Utils\Enums\IdTag;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversTrait;
use Spatie\Permission\Models\Permission;
use Spatie\Tags\Tag;
use Tests\TestCase;

#[CoversTrait(HasPrivateAccessories::class)]
class AccessoryPrivacyTest extends TestCase
{
    use DatabaseTransactions;

    private const ACCESSORIES = [
        'collar' => Collar::YES->value,
        'collar_color' => '#dc2626',
        'collar_description' => 'Cuero trenzado con tachas',
        'idtag' => IdTag::YES->value,
        'idtag_description' => 'Dice Firulais',
    ];

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     */
    private function casePet(string $model = LostPet::class, ?User $owner = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby', ...self::ACCESSORIES]);

        $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
            'user_id' => ($owner ?? User::factory()->create())->id,
            ...($model === SeenPet::class ? [] : ['expires_at' => now()->addDays(30)]),
        ]);

        return $pet->refresh();
    }

    private function moderator(): User
    {
        Permission::findOrCreate(Pet::PRIVATE_DETAILS_PERMISSION);

        return User::factory()->create()->givePermissionTo(Pet::PRIVATE_DETAILS_PERMISSION);
    }

    public function test_strangers_see_that_there_is_a_collar_but_not_its_details(): void
    {
        $pet = $this->casePet();

        foreach ([null, User::factory()->create()] as $viewer) {
            $response = $viewer ? $this->actingAs($viewer)->get(route('pet.profile', $pet)) : $this->get(route('pet.profile', $pet));

            $response->assertOk()
                ->assertSee('Lleva collar')
                ->assertSee('detalles reservados para verificar al dueño')
                ->assertDontSee('Cuero trenzado con tachas')
                ->assertDontSee('Dice Firulais')
                ->assertDontSee('background-color: #dc2626', false);
        }
    }

    public function test_the_family_sees_its_details_marked_as_private(): void
    {
        $owner = User::factory()->create();
        $pet = $this->casePet(LostPet::class, $owner);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Cuero trenzado con tachas')
            ->assertSee('Chapita: Dice Firulais')
            ->assertSee('background-color: #dc2626', false)
            ->assertSee('solo los ven vos y moderación')
            ->assertDontSee('detalles reservados para verificar al dueño')
            ->assertDontSee('Antes de entregar');
    }

    public function test_moderators_see_the_details(): void
    {
        $pet = $this->casePet();

        $this->actingAs($this->moderator())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Cuero trenzado con tachas')
            ->assertSee('Chapita: Dice Firulais');
    }

    public function test_whoever_holds_a_found_pet_is_told_to_check_claimants_against_the_details(): void
    {
        $finder = User::factory()->create();
        $pet = $this->casePet(FoundPet::class, $finder);

        $this->actingAs($finder)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Cuero trenzado con tachas')
            ->assertSee('Antes de entregar, pedile a quien reclama');

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Cuero trenzado con tachas')
            ->assertDontSee('Antes de entregar');
    }

    public function test_sightings_keep_their_collar_public(): void
    {
        $pet = $this->casePet(SeenPet::class);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Cuero trenzado con tachas')
            ->assertDontSee('detalles reservados para verificar al dueño')
            ->assertDontSee('solo los ven vos y moderación');
    }

    public function test_accessory_tags_are_hidden_from_strangers_but_not_from_the_family(): void
    {
        $owner = User::factory()->create();
        $pet = $this->casePet(LostPet::class, $owner);
        $pet->attachTag(Tag::findOrCreate('pañuelo-violeta', 'accesorio'));
        $pet->attachTag(Tag::findOrCreate('oreja-caida', 'marca'));

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('oreja-caida')
            ->assertDontSee('pañuelo-violeta');

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('pañuelo-violeta');
    }

    public function test_the_printable_flyer_never_carries_the_details_even_for_the_family(): void
    {
        $owner = User::factory()->create();
        $pet = $this->casePet(LostPet::class, $owner);

        $this->actingAs($owner)
            ->get(route('pet.pdf.preview', $pet))
            ->assertOk()
            ->assertSee('Lleva collar')
            ->assertDontSee('Cuero trenzado con tachas');
    }

    public function test_the_public_api_leaves_accessory_tags_out(): void
    {
        $pet = $this->casePet(FoundPet::class);
        $pet->attachTag(Tag::findOrCreate('pañuelo-violeta', 'accesorio'));
        $pet->attachTag(Tag::findOrCreate('oreja-caida', 'marca'));

        $this->getJson(route('api.v1.pets.show', $pet))
            ->assertOk()
            ->assertJsonPath('data.tags', ['oreja-caida']);
    }

    public function test_search_does_not_offer_or_honour_accessory_tag_filters(): void
    {
        $accessory = Tag::findOrCreate('pañuelo-violeta', 'accesorio');
        $mark = Tag::findOrCreate('oreja-caida', 'marca');

        $this->get(route('search-pets.index'))
            ->assertOk()
            ->assertViewHas('tags', fn ($tags): bool => $tags->contains('id', $mark->id) && ! $tags->contains('id', $accessory->id));
    }
}
