<?php

namespace Tests\Feature;

use App\Enums\ReputationLevel;
use App\Http\Controllers\PublicProfileController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Profile;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PublicProfileController::class)]
class PublicProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_profile_lists_its_posts_and_paw_without_lazy_loading(): void
    {
        $user = User::factory()->create(['username' => 'ana', 'reputation_level' => ReputationLevel::Bronze]);
        Profile::query()->create(['user_id' => $user->id, 'name' => 'Ana', 'lastname' => 'Pérez', 'is_public' => true]);
        [$lost] = LostPet::factory()->count(2)->create(['user_id' => $user->id]);
        [$found] = FoundPet::factory()->count(2)->create(['user_id' => $user->id]);
        [$seen] = SeenPet::factory()->count(2)->create(['user_id' => $user->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('user.profile.public', 'ana'))
            ->assertOk()
            ->assertSee(route('pet.profile', $lost->petable_id))
            ->assertSee(route('pet.profile', $found->petable_id))
            ->assertSee(route('pet.profile', $seen->petable_id))
            ->assertSee('data-reputation="bronze"', false);
    }
}
