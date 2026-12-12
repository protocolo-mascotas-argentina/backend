<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SocialGroupController;
use App\Models\SocialGroup;
use App\Models\User;
use App\Utils\Enums\SocialGroupStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(SocialGroupController::class)]
class AdminSocialGroupsTest extends TestCase
{
    use DatabaseTransactions;

    private function moderator(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage social groups');
        $user->givePermissionTo('manage social groups');

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Mascotas perdidas Rosario',
            'url' => 'https://www.facebook.com/groups/mascotas-rosario',
            'platform' => SocialPlatform::FACEBOOK->value,
            'description' => 'Grupo activo de la ciudad.',
            'species' => Species::ANY->value,
            'rating' => 4,
            'area_label' => 'Rosario, Santa Fe',
            'center_lat' => -32.9442,
            'center_lng' => -60.6505,
            'radius_km' => 20,
            'status' => SocialGroupStatus::ACTIVE->value,
        ], $overrides);
    }

    public function test_moderator_can_add_a_group_to_the_directory(): void
    {
        $moderator = $this->moderator();

        $response = $this->actingAs($moderator)->post(route('admin.social-groups.store'), $this->payload());

        $response->assertRedirect(route('admin.social-groups.index'));

        $group = SocialGroup::query()->where('name', 'Mascotas perdidas Rosario')->first();

        $this->assertNotNull($group);
        $this->assertSame(4, $group->rating);
        $this->assertSame($moderator->id, $group->rated_by);
        $this->assertNotNull($group->rated_at);
        $this->assertSame($moderator->id, $group->created_by);
        $this->assertSame(Species::ANY, $group->species);
    }

    public function test_a_duplicated_url_is_rejected_even_when_written_differently(): void
    {
        $moderator = $this->moderator();

        SocialGroup::factory()->create(['url' => 'https://www.facebook.com/groups/mascotas-rosario/']);

        $response = $this->actingAs($moderator)
            ->from(route('admin.social-groups.create'))
            ->post(route('admin.social-groups.store'), $this->payload([
                'url' => 'http://facebook.com/groups/mascotas-rosario?ref=share',
            ]));

        $response->assertSessionHasErrors('url');
        $this->assertSame(1, SocialGroup::query()->count());
    }

    public function test_a_user_without_the_permission_cannot_manage_the_directory(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.social-groups.index'))
            ->assertForbidden();
    }

    public function test_the_index_filters_by_species(): void
    {
        $moderator = $this->moderator();

        $dogs = SocialGroup::factory()->forSpecies(Species::DOG)->create(['name' => 'Solo perros Palermo']);
        $cats = SocialGroup::factory()->forSpecies(Species::CAT)->create(['name' => 'Solo gatos Palermo']);

        $this->actingAs($moderator)
            ->get(route('admin.social-groups.index', ['species' => Species::DOG->value]))
            ->assertOk()
            ->assertSee($dogs->name)
            ->assertDontSee($cats->name);
    }

    public function test_updating_the_rating_stamps_the_moderator(): void
    {
        $moderator = $this->moderator();
        $group = SocialGroup::factory()->create(['rating' => null]);

        $this->actingAs($moderator)
            ->put(route('admin.social-groups.update', $group), $this->payload([
                'name' => $group->name,
                'url' => $group->url,
                'rating' => 5,
            ]))
            ->assertRedirect(route('admin.social-groups.index'));

        $group->refresh();

        $this->assertSame(5, $group->rating);
        $this->assertSame($moderator->id, $group->rated_by);
    }

    public function test_a_group_can_be_removed_from_the_directory(): void
    {
        $moderator = $this->moderator();
        $group = SocialGroup::factory()->create();

        $this->actingAs($moderator)
            ->delete(route('admin.social-groups.destroy', $group))
            ->assertRedirect(route('admin.social-groups.index'));

        $this->assertSoftDeleted('social_groups', ['id' => $group->id]);
    }

    public function test_the_coverage_map_carries_each_group_center_and_radius(): void
    {
        $group = SocialGroup::factory()
            ->at(-32.9442, -60.6505, 30)
            ->create(['name' => 'Perdidos Rosario']);

        $response = $this->actingAs($this->moderator())->get(route('admin.social-groups.map'));

        $response->assertOk()
            ->assertSee('Mapa de cobertura')
            ->assertSee('Perdidos Rosario')
            ->assertSee('"radius_km":30', false)
            ->assertSee('"lat":-32.9442', false)
            ->assertSee(str_replace('/', '\/', route('admin.social-groups.edit', $group)), false);
    }

    public function test_the_coverage_map_honours_the_directory_filters(): void
    {
        SocialGroup::factory()->create([
            'name' => 'Grupo de Facebook',
            'platform' => SocialPlatform::FACEBOOK,
        ]);
        SocialGroup::factory()->create([
            'name' => 'Grupo de WhatsApp',
            'platform' => SocialPlatform::WHATSAPP,
        ]);

        $this->actingAs($this->moderator())
            ->get(route('admin.social-groups.map', ['platform' => SocialPlatform::WHATSAPP->value]))
            ->assertOk()
            ->assertSee('Grupo de WhatsApp')
            ->assertDontSee('Grupo de Facebook');
    }

    public function test_groups_without_coordinates_are_listed_apart_from_the_map(): void
    {
        SocialGroup::factory()->create([
            'name' => 'Grupo sin ubicar',
            'center_lat' => null,
            'center_lng' => null,
        ]);

        $this->actingAs($this->moderator())
            ->get(route('admin.social-groups.map'))
            ->assertOk()
            ->assertSee('1 grupo sin coordenadas')
            ->assertSee('Grupo sin ubicar');
    }

    public function test_the_coverage_map_is_closed_to_users_without_the_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.social-groups.map'))
            ->assertForbidden();
    }

    public function test_coordinates_must_come_in_pairs(): void
    {
        $this->actingAs($this->moderator())
            ->from(route('admin.social-groups.create'))
            ->post(route('admin.social-groups.store'), $this->payload([
                'center_lat' => -32.9442,
                'center_lng' => null,
            ]))
            ->assertSessionHasErrors('center_lng');
    }
}
