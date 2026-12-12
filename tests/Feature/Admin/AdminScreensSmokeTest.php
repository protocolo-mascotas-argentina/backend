<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\CoversNothing;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Renders every admin screen that takes no route parameters, so a blade or view
 * data mistake made while restyling a panel fails here instead of in production.
 *
 * The assertion is deliberately weak: anything below 500 counts as "the view
 * compiled". Behaviour belongs in each feature's own controller test.
 */
#[CoversNothing]
class AdminScreensSmokeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Routes this harness cannot render, and why.
     *
     * @var array<string, string>
     */
    private const SKIPPED = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesPermissionsSeeder::class);

        Role::findByName('root')->givePermissionTo(Permission::all());
    }

    public function test_every_admin_screen_renders_for_a_root_user(): void
    {
        $root = User::factory()->create();
        $root->assignRole('root');

        $screens = $this->adminScreens();

        $this->assertNotEmpty($screens, 'No se encontró ninguna pantalla de administración.');

        $failures = [];

        foreach ($screens as $name) {
            $status = $this->actingAs($root)->get(route($name))->getStatusCode();

            if ($status >= 500) {
                $failures[] = "{$name} => {$status}";
            }
        }

        $this->assertSame([], $failures, 'Pantallas de administración rotas: '.implode(', ', $failures));
    }

    /**
     * Named admin GET routes that need no parameters to render.
     *
     * @return array<int, string>
     */
    private function adminScreens(): array
    {
        $screens = [];

        /** @var RoutingRoute $route */
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();

            if ($name === null || ! in_array('GET', $route->methods(), true)) {
                continue;
            }

            if (! str_starts_with($route->uri(), 'admin/') || str_contains($route->uri(), '{')) {
                continue;
            }

            if (array_key_exists($name, self::SKIPPED)) {
                continue;
            }

            $screens[$name] = $name;
        }

        ksort($screens);

        return array_values($screens);
    }
}
