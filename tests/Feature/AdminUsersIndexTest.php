<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminUsersController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminUsersController::class)]
class AdminUsersIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::create(['name' => 'view dashboard']);
    }

    public function test_index_renders_when_user_has_null_created_at(): void
    {
        $admin = User::factory()->create(['username' => 'admin-user']);
        $admin->givePermissionTo('view dashboard');

        $orphan = User::factory()->create(['username' => 'orphan-user']);
        User::withoutTimestamps(fn () => $orphan->forceFill(['created_at' => null])->save());

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk();
    }
}
