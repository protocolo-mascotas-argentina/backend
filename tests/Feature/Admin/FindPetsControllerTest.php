<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\FindPetsController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(FindPetsController::class)]
class FindPetsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::findOrCreate('manage posts');
        Role::findOrCreate('admin')->givePermissionTo('manage posts');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('find-pets.index'))->assertRedirect(route('login'));
    }

    public function test_the_search_form_renders(): void
    {
        $this->actingAs($this->admin())
            ->get(route('find-pets.index'))
            ->assertOk()
            ->assertViewIs('admin.pets.find');
    }

    public function test_a_search_without_a_condition_is_sent_back_with_an_error(): void
    {
        $this->actingAs($this->admin())
            ->from(route('find-pets.index'))
            ->get(route('find-pets.execute'))
            ->assertRedirect(route('find-pets.index'))
            ->assertSessionHasErrors('condition');
    }

    public function test_an_unknown_condition_is_rejected_by_validation(): void
    {
        $this->actingAs($this->admin())
            ->from(route('find-pets.index'))
            ->get(route('find-pets.execute', ['condition' => 'volando']))
            ->assertRedirect(route('find-pets.index'))
            ->assertSessionHasErrors('condition');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }
}
