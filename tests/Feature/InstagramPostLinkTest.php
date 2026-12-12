<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminPetsController;
use App\Http\Controllers\PetController;
use App\Models\InstagramPost;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetController::class)]
#[CoversClass(AdminPetsController::class)]
class InstagramPostLinkTest extends TestCase
{
    use DatabaseTransactions;

    public function test_case_page_links_to_the_published_instagram_post(): void
    {
        config(['services.instagram_publishing.username' => 'misionmascota.argentina']);
        $pet = $this->lostPet();
        InstagramPost::factory()->create(['pet_id' => $pet->id, 'permalink' => 'https://www.instagram.com/p/abc123/']);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('En nuestro Instagram')
            ->assertSee('href="https://www.instagram.com/p/abc123/"', false)
            ->assertSee('@misionmascota.argentina');
    }

    public function test_the_latest_published_post_wins(): void
    {
        $pet = $this->lostPet();
        InstagramPost::factory()->create(['pet_id' => $pet->id, 'permalink' => 'https://www.instagram.com/p/old/', 'published_at' => now()->subDays(5)]);
        InstagramPost::factory()->create(['pet_id' => $pet->id, 'permalink' => 'https://www.instagram.com/p/new/', 'published_at' => now()]);

        $this->get(route('pet.profile', $pet))
            ->assertSee('https://www.instagram.com/p/new/', false)
            ->assertDontSee('https://www.instagram.com/p/old/', false);
    }

    public function test_no_card_without_a_published_link(): void
    {
        $pet = $this->lostPet();
        InstagramPost::factory()->pending()->create(['pet_id' => $pet->id]);
        InstagramPost::factory()->failed()->create(['pet_id' => $pet->id]);
        InstagramPost::factory()->create(['pet_id' => $pet->id, 'permalink' => null, 'media_id' => 'dry-run-1']);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('data-instagram-post', false);
    }

    public function test_admin_pet_screen_lists_attempts_for_system_staff(): void
    {
        $pet = $this->lostPet();
        InstagramPost::factory()->create(['pet_id' => $pet->id, 'permalink' => 'https://www.instagram.com/p/abc123/']);
        InstagramPost::factory()->failed()->create(['pet_id' => $pet->id]);

        $this->actingAs($this->staff(['edit pet', 'system']))
            ->get(route('admin.pets.edit', $pet))
            ->assertOk()
            ->assertSee('data-admin-instagram', false)
            ->assertSee('https://www.instagram.com/p/abc123/', false)
            ->assertSee('Falló')
            ->assertSee(route('admin.instagram.index', ['referencia' => $pet->reference()]), false);
    }

    public function test_admin_pet_screen_offers_to_publish_a_case_never_sent(): void
    {
        $pet = $this->lostPet();

        $this->actingAs($this->staff(['edit pet', 'system']))
            ->get(route('admin.pets.edit', $pet))
            ->assertSee('Todavía no se publicó en nuestra cuenta.')
            ->assertSee('Publicar en Instagram');
    }

    public function test_staff_without_system_do_not_see_the_instagram_block(): void
    {
        $pet = $this->lostPet();

        $this->actingAs($this->staff(['edit pet']))
            ->get(route('admin.pets.edit', $pet))
            ->assertOk()
            ->assertDontSee('data-admin-instagram', false);
    }

    private function lostPet(): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function staff(array $permissions): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
            $user->givePermissionTo($permission);
        }

        return $user;
    }
}
