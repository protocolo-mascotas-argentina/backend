<?php

namespace Tests\Feature\Admin;

use App\Enums\PosterTemplate;
use App\Http\Controllers\Admin\AdminPosterImagesController;
use App\Models\PosterImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(AdminPosterImagesController::class)]
class AdminPosterImagesControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::findOrCreate('manage orders');
        Role::findOrCreate('admin')->givePermissionTo('manage orders');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.poster-images.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.poster-images.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_generated_posters_index(): void
    {
        $namedPoster = PosterImage::factory()->create([
            'payload' => ['name' => 'Luna', 'zone' => 'Palermo'],
        ]);
        PosterImage::factory()->create([
            'payload' => ['name' => 'Toby', 'zone' => 'Belgrano'],
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.poster-images.index'))
            ->assertOk()
            ->assertViewIs('admin.poster-images.index')
            ->assertSee('Luna', false)
            ->assertSee((string) $namedPoster->id, false);
    }

    public function test_index_can_filter_by_search_term(): void
    {
        PosterImage::factory()->create([
            'payload' => ['name' => 'Luna', 'zone' => 'Caballito'],
        ]);
        PosterImage::factory()->create([
            'payload' => ['name' => 'Firulais', 'zone' => 'Recoleta'],
        ]);

        $this->actingAsAdmin()
            ->get(route('admin.poster-images.index', ['search' => 'Luna']))
            ->assertOk()
            ->assertSee('Luna', false)
            ->assertDontSee('Firulais', false);
    }

    public function test_admin_can_view_generated_poster_detail(): void
    {
        $poster = PosterImage::factory()->create([
            'payload' => [
                'name' => 'Mora',
                'zone' => 'Lanus',
                'description' => 'Tiene mancha blanca en el pecho.',
            ],
        ]);

        $response = $this->actingAsAdmin()
            ->get(route('admin.poster-images.show', $poster));

        $response->assertOk()
            ->assertViewIs('admin.poster-images.show')
            ->assertSee('Mora', false)
            ->assertSee('Lanus', false)
            ->assertSee('Tiene mancha blanca en el pecho.', false);
    }

    private function actingAsAdmin(): self
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');

        return $this->actingAs($admin);
    }

    public function test_the_index_filters_by_template(): void
    {
        $lost = PosterImage::factory()->create(['template' => PosterTemplate::Lost->value]);
        $found = PosterImage::factory()->create(['template' => PosterTemplate::Found->value]);

        $ids = $this->actingAsAdmin()
            ->get(route('admin.poster-images.index', ['template' => 'encontrado']))
            ->assertOk()
            ->viewData('posters')
            ->pluck('id')
            ->all();

        $this->assertContains($found->id, $ids);
        $this->assertNotContains($lost->id, $ids);
    }

    public function test_an_unknown_template_or_page_size_falls_back(): void
    {
        PosterImage::factory()->create();

        $response = $this->actingAsAdmin()
            ->get(route('admin.poster-images.index', ['template' => 'inexistente', 'per_page' => 7]));

        $response->assertOk();
        $this->assertNull($response->viewData('currentTemplate'));
        $this->assertSame(24, $response->viewData('perPage'));
        $this->assertSame(1, $response->viewData('posters')->total());
    }

    public function test_the_detail_resolves_the_original_photo_url(): void
    {
        $withPhoto = PosterImage::factory()->create([
            'disk' => 'public',
            'original_photo_path' => 'posters/original.jpg',
        ]);
        $withoutPhoto = PosterImage::factory()->create(['original_photo_path' => null]);

        $this->assertStringContainsString(
            'posters/original.jpg',
            $this->actingAsAdmin()
                ->get(route('admin.poster-images.show', $withPhoto))
                ->assertOk()
                ->viewData('originalUrl')
        );

        $this->assertNull(
            $this->actingAsAdmin()
                ->get(route('admin.poster-images.show', $withoutPhoto))
                ->assertOk()
                ->viewData('originalUrl')
        );
    }
}
