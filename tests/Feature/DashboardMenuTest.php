<?php

namespace Tests\Feature;

use App\Enums\DashboardPersona;
use App\Models\User;
use App\Services\Dashboard\DashboardMenu;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(DashboardMenu::class)]
class DashboardMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_staff_personas_reach_the_pending_reunions_screen(): void
    {
        $menu = app(DashboardMenu::class);

        foreach ([DashboardPersona::Root, DashboardPersona::Moderator] as $persona) {
            $this->assertContains(
                route('admin.reunited.index'),
                $this->urlsOf($menu->for($persona)),
                "La persona {$persona->value} no tiene acceso a los reencuentros."
            );
        }
    }

    public function test_the_community_personas_reach_the_reunions_wall(): void
    {
        $menu = app(DashboardMenu::class);

        foreach ([DashboardPersona::Newcomer, DashboardPersona::Family, DashboardPersona::Transit] as $persona) {
            $this->assertContains(route('reunions.index'), $this->urlsOf($menu->for($persona)));
        }
    }

    public function test_the_staff_personas_reach_the_rewards_board(): void
    {
        $menu = app(DashboardMenu::class);

        foreach ([DashboardPersona::Root, DashboardPersona::Moderator] as $persona) {
            $this->assertContains(route('admin.rewards.index'), $this->urlsOf($menu->for($persona)));
        }

        $this->assertNotContains(route('admin.rewards.index'), $this->urlsOf($menu->for(DashboardPersona::Newcomer)));
    }

    public function test_the_staff_personas_reach_the_families_panel(): void
    {
        $menu = app(DashboardMenu::class);

        foreach ([DashboardPersona::Root, DashboardPersona::Moderator] as $persona) {
            $this->assertContains(route('admin.families.index'), $this->urlsOf($menu->for($persona)));
        }

        $this->assertNotContains(route('admin.families.index'), $this->urlsOf($menu->for(DashboardPersona::Newcomer)));
    }

    public function test_a_newcomer_does_not_see_staff_links(): void
    {
        $urls = $this->urlsOf(app(DashboardMenu::class)->for(DashboardPersona::Newcomer));

        $this->assertNotContains(route('admin.reunited.index'), $urls);
    }

    public function test_the_root_menu_covers_every_destination_of_the_legacy_admin_nav(): void
    {
        $urls = $this->urlsOf(app(DashboardMenu::class)->for(DashboardPersona::Root));

        foreach ($this->legacyAdminNavRoutes() as $name) {
            $this->assertContains(
                route($name),
                $urls,
                "La ruta {$name} sigue existiendo sólo en admin/_nav.blade.php."
            );
        }
    }

    public function test_items_are_hidden_when_the_user_lacks_the_permission(): void
    {
        $this->seed(RolesPermissionsSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('support');

        $urls = $this->urlsOf(app(DashboardMenu::class)->for(DashboardPersona::Root, $user));

        $this->assertContains(route('admin.reunited.index'), $urls, 'El soporte ve los reencuentros.');
        $this->assertNotContains(route('admin.matching.index'), $urls, 'El soporte no tiene permiso "system".');
        $this->assertNotContains(route('admin.orphaned-uploads.index'), $urls, 'El soporte no tiene el rol root.');
    }

    public function test_a_root_user_keeps_every_item_and_section(): void
    {
        $this->seed(RolesPermissionsSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('root');
        Role::findByName('root')->givePermissionTo('view pet', 'manage orders');
        $user->forgetCachedPermissions();

        $menu = app(DashboardMenu::class);
        $filtered = $this->urlsOf($menu->for(DashboardPersona::Root, $user));

        foreach ($this->legacyAdminNavRoutes() as $name) {
            $this->assertContains(route($name), $filtered, "root perdió el acceso a {$name}.");
        }
    }

    public function test_an_empty_section_is_dropped_entirely(): void
    {
        $this->seed(RolesPermissionsSeeder::class);

        $user = User::factory()->create();

        $sections = app(DashboardMenu::class)->for(DashboardPersona::Root, $user);
        $labels = array_column($sections, 'label');

        $this->assertNotContains('Negocio', $labels);
        $this->assertNotContains('Búsqueda web', $labels);
        $this->assertContains('Plataforma', $labels, 'El Panel no está condicionado a ningún permiso.');
    }

    /**
     * Every admin destination the legacy top nav still links to.
     *
     * @return array<int, string>
     */
    protected function legacyAdminNavRoutes(): array
    {
        $nav = file_get_contents(resource_path('views/admin/_nav.blade.php'));

        preg_match_all("/route\('((?:admin|system)\.[a-z0-9.-]+)'\)/", (string) $nav, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * @param  array<int, array{label: string, items: array<int, array<string, string>>}>  $sections
     * @return array<int, string>
     */
    protected function urlsOf(array $sections): array
    {
        return collect($sections)
            ->flatMap(fn (array $section): array => $section['items'])
            ->pluck('url')
            ->all();
    }
}
