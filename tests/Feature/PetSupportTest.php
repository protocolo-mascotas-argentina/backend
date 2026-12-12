<?php

namespace Tests\Feature;

use App\Http\Controllers\PetSupportController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetSupportController::class)]
class PetSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_support_pet_post(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create([
            'user_id' => User::factory()->create()->id,
        ]);

        $this->actingAs($user)
            ->postJson(route('pet.support.toggle'), [
                'post_type' => 'lost',
                'post_id' => $lostPet->id,
            ])
            ->assertJson([
                'success' => true,
                'is_supporting' => true,
                'supports_count' => 1,
            ]);

        $this->assertDatabaseHas('pet_supports', [
            'user_id' => $user->id,
            'supportable_id' => $lostPet->id,
            'supportable_type' => LostPet::class,
        ]);

        $this->assertEquals(1, $lostPet->fresh()->supports_count);
    }

    public function test_user_can_toggle_support_off(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create([
            'user_id' => User::factory()->create()->id,
        ]);

        $user->support($lostPet);
        $lostPet->increment('supports_count');

        $this->actingAs($user)
            ->postJson(route('pet.support.toggle'), [
                'post_type' => 'lost',
                'post_id' => $lostPet->id,
            ])
            ->assertJson([
                'success' => true,
                'is_supporting' => false,
                'supports_count' => 0,
            ]);

        $this->assertDatabaseMissing('pet_supports', [
            'user_id' => $user->id,
            'supportable_id' => $lostPet->id,
        ]);
    }

    public function test_user_cannot_support_own_post(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->postJson(route('pet.support.toggle'), [
                'post_type' => 'lost',
                'post_id' => $lostPet->id,
            ])
            ->assertStatus(403);
    }

    public function test_guest_cannot_support_post(): void
    {
        $lostPet = LostPet::factory()->create();

        $this->postJson(route('pet.support.toggle'), [
            'post_type' => 'lost',
            'post_id' => $lostPet->id,
        ])
            ->assertStatus(401);
    }

    public function test_support_with_message(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create([
            'user_id' => User::factory()->create()->id,
        ]);

        $this->actingAs($user)
            ->postJson(route('pet.support.toggle'), [
                'post_type' => 'lost',
                'post_id' => $lostPet->id,
                'message' => 'Espero que lo encuentren pronto',
            ])
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('pet_supports', [
            'user_id' => $user->id,
            'supportable_id' => $lostPet->id,
            'message' => 'Espero que lo encuentren pronto',
        ]);
    }

    public function test_can_load_supporters_list(): void
    {
        $lostPet = LostPet::factory()->create();
        $supporters = User::factory()->count(3)->create();

        foreach ($supporters as $supporter) {
            $supporter->support($lostPet, "Mensaje de apoyo {$supporter->id}");
            $lostPet->increment('supports_count');
        }

        $response = $this->getJson(route('pet.support.list', [
            'post_type' => 'lost',
            'post_id' => $lostPet->id,
        ]));

        $response->assertJson([
            'success' => true,
            'total_count' => 3,
        ]);

        $response->assertJsonCount(3, 'supporters');
    }

    public function test_supports_count_updates_correctly(): void
    {
        $lostPet = LostPet::factory()->create();
        $users = User::factory()->count(5)->create();

        foreach ($users as $user) {
            $user->support($lostPet);
            $lostPet->increment('supports_count');
        }

        $this->assertEquals(5, $lostPet->fresh()->supports_count);

        $users[0]->unsupport($lostPet);
        $lostPet->decrement('supports_count');
        $users[1]->unsupport($lostPet);
        $lostPet->decrement('supports_count');

        $this->assertEquals(3, $lostPet->fresh()->supports_count);
    }

    public function test_supportable_trait_methods(): void
    {
        $user = User::factory()->create();
        $lostPet = LostPet::factory()->create();

        $this->assertFalse($lostPet->isSupportedBy($user));

        $user->support($lostPet);

        $this->assertTrue($lostPet->isSupportedBy($user));
        $this->assertCount(1, $lostPet->supporters);
    }

    public function test_support_works_for_found_pets(): void
    {
        $user = User::factory()->create();
        $foundPet = FoundPet::factory()->create([
            'user_id' => User::factory()->create()->id,
        ]);

        $this->actingAs($user)
            ->postJson(route('pet.support.toggle'), [
                'post_type' => 'found',
                'post_id' => $foundPet->id,
            ])
            ->assertJson([
                'success' => true,
                'is_supporting' => true,
            ]);

        $this->assertDatabaseHas('pet_supports', [
            'user_id' => $user->id,
            'supportable_id' => $foundPet->id,
            'supportable_type' => FoundPet::class,
        ]);
    }
}
