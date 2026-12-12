<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminTagsController;
use App\Http\Controllers\Admin\AdminTagStatsController;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\TagFacet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Tags\Tag;
use Tests\TestCase;

#[CoversClass(AdminTagsController::class)]
#[CoversClass(AdminTagStatsController::class)]
class AdminTagsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('system');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.tags.index'))->assertRedirect(route('login'));
    }

    public function test_a_user_without_the_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.tags.index'))
            ->assertForbidden();
    }

    public function test_the_index_lists_tags_alphabetically(): void
    {
        Tag::findOrCreate('zorro');
        Tag::findOrCreate('anaranjado');

        $response = $this->actingAs($this->admin())->get(route('admin.tags.index'));

        $response->assertOk();
        $this->assertSame(
            ['anaranjado', 'zorro'],
            $response->viewData('tags')->pluck('name')->all()
        );
        $this->assertSame(2, $response->viewData('count'));
    }

    public function test_a_tag_is_created_with_a_slug(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.tags.store'), [
                'name' => 'Perro Grande',
                'type' => TagFacet::Marca->value,
            ])
            ->assertRedirect(route('admin.tags.index'))
            ->assertSessionHas('success');

        $tag = Tag::query()->get()->firstWhere('name', 'Perro Grande');

        $this->assertNotNull($tag);
        $this->assertSame('perro-grande', $tag->slug);
        $this->assertSame(TagFacet::Marca->value, $tag->type);
    }

    public function test_a_tag_is_filed_under_the_chosen_facet(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.tags.store'), [
                'name' => 'Miedosa',
                'type' => TagFacet::Conducta->value,
            ])
            ->assertRedirect(route('admin.tags.index'));

        $this->assertSame(
            TagFacet::Conducta->value,
            Tag::query()->get()->firstWhere('name', 'Miedosa')->type
        );
    }

    public function test_creating_without_a_facet_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.tags.store'), ['name' => 'Sin faceta'])
            ->assertSessionHasErrors('type');

        $this->assertSame(0, Tag::query()->count());
    }

    public function test_creating_with_an_unknown_facet_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.tags.store'), ['name' => 'Rara', 'type' => 'inventada'])
            ->assertSessionHasErrors('type');

        $this->assertSame(0, Tag::query()->count());
    }

    public function test_creating_without_a_name_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.tags.store'), ['name' => '', 'type' => TagFacet::Marca->value])
            ->assertSessionHasErrors('name');

        $this->assertSame(0, Tag::query()->count());
    }

    public function test_a_tag_is_renamed_and_reslugged(): void
    {
        $tag = Tag::findOrCreate('viejo nombre');

        $this->actingAs($this->admin())
            ->put(route('admin.tags.update', $tag->id), [
                'name' => 'Nombre Nuevo',
                'type' => TagFacet::Accesorio->value,
            ])
            ->assertRedirect(route('admin.tags.index'))
            ->assertSessionHas('success');

        $tag->refresh();

        $this->assertSame('Nombre Nuevo', $tag->name);
        $this->assertSame('nombre-nuevo', $tag->slug);
        $this->assertSame(TagFacet::Accesorio->value, $tag->type);
    }

    public function test_the_index_shows_the_facet_of_every_tag(): void
    {
        $mark = Tag::findOrCreate('barbilla-blanca', TagFacet::Marca->value);
        $legacy = Tag::findOrCreate('sin-tipo');

        $facets = $this->actingAs($this->admin())
            ->get(route('admin.tags.index'))
            ->assertOk()
            ->viewData('facets');

        $this->assertSame(TagFacet::Marca->label(), $facets[$mark->id]);
        $this->assertSame(TagFacet::Marca->label(), $facets[$legacy->id]);
    }

    public function test_a_tag_is_deleted(): void
    {
        $tag = Tag::findOrCreate('descartable');

        $this->actingAs($this->admin())
            ->delete(route('admin.tags.destroy', $tag->id))
            ->assertRedirect(route('admin.tags.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, Tag::query()->count());
    }

    public function test_the_stats_screen_orders_by_usage_and_counts_the_unused(): void
    {
        $popular = Tag::findOrCreate('popular');
        $quiet = Tag::findOrCreate('tranquila');
        Tag::findOrCreate('sin uso');

        Pet::factory()->count(2)->create()->each(
            fn (Pet $pet) => $pet->attachTags([$popular])
        );
        Pet::factory()->create()->attachTags([$quiet]);

        $response = $this->actingAs($this->admin())->get(route('admin.tags.stats'));

        $response->assertOk();
        $tags = $response->viewData('tags');

        $this->assertSame('popular', $tags->first()->name);
        $this->assertSame(2, (int) $tags->first()->usage_count);
        $this->assertSame(3, $response->viewData('stats')['total']);
        $this->assertSame(2, $response->viewData('stats')['used']);
        $this->assertSame(1, $response->viewData('stats')['unused']);
        $this->assertSame(3, $response->viewData('stats')['taggings']);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo('system');

        return $user;
    }
}
