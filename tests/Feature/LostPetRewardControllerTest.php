<?php

namespace Tests\Feature;

use App\Http\Controllers\LostPetRewardController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(LostPetRewardController::class)]
class LostPetRewardControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_family_offers_a_reward_from_their_live_post(): void
    {
        [$owner, $pet] = $this->ownedLostPet();

        $this->actingAs($owner)
            ->postJson(route('pet.reward.update', $pet), [
                'offers_reward' => true,
                'reward_amount' => 75000,
                'reward_text' => '  Sin preguntas.  ',
            ])
            ->assertOk()
            ->assertJson(['status' => 'success', 'offers_reward' => true]);

        $post = $pet->lostPet->refresh();

        $this->assertTrue($post->offersReward());
        $this->assertSame(75000, $post->reward_amount);
        $this->assertSame('Sin preguntas.', $post->reward_text);
        $this->assertNull($post->reward_type);
    }

    public function test_the_amount_and_note_are_optional(): void
    {
        [$owner, $pet] = $this->ownedLostPet();

        $this->actingAs($owner)
            ->postJson(route('pet.reward.update', $pet), ['offers_reward' => true, 'reward_amount' => null, 'reward_text' => ''])
            ->assertOk();

        $post = $pet->lostPet->refresh();

        $this->assertTrue($post->offersReward());
        $this->assertNull($post->reward_amount);
        $this->assertNull($post->reward_text);
    }

    public function test_withdrawing_the_reward_clears_its_details(): void
    {
        [$owner, $pet] = $this->ownedLostPet(['reward_optin' => true, 'reward_amount' => 75000, 'reward_text' => 'Algo']);

        $this->actingAs($owner)
            ->postJson(route('pet.reward.update', $pet), ['offers_reward' => false, 'reward_amount' => 75000, 'reward_text' => 'Algo'])
            ->assertOk()
            ->assertJson(['offers_reward' => false]);

        $post = $pet->lostPet->refresh();

        $this->assertFalse($post->offersReward());
        $this->assertNull($post->reward_amount);
        $this->assertNull($post->reward_text);
    }

    public function test_a_moderator_can_set_anyones_reward(): void
    {
        [, $pet] = $this->ownedLostPet();

        Permission::findOrCreate('manage posts');
        $moderator = User::factory()->create();
        $moderator->givePermissionTo('manage posts');

        $this->actingAs($moderator)
            ->postJson(route('pet.reward.update', $pet), ['offers_reward' => true])
            ->assertOk();

        $this->assertTrue($pet->lostPet->refresh()->offersReward());
    }

    public function test_a_stranger_cannot_set_the_reward(): void
    {
        [, $pet] = $this->ownedLostPet();

        $this->actingAs(User::factory()->create())
            ->postJson(route('pet.reward.update', $pet), ['offers_reward' => true])
            ->assertForbidden();

        $this->assertFalse($pet->lostPet->refresh()->offersReward());
    }

    public function test_a_guest_cannot_set_the_reward(): void
    {
        [, $pet] = $this->ownedLostPet();

        $this->postJson(route('pet.reward.update', $pet), ['offers_reward' => true])
            ->assertForbidden();
    }

    public function test_a_found_post_cannot_offer_a_reward(): void
    {
        $owner = User::factory()->create();
        $pet = Pet::factory()->create();
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->postJson(route('pet.reward.update', $pet), ['offers_reward' => true])
            ->assertForbidden();
    }

    public function test_a_closed_post_cannot_offer_a_reward(): void
    {
        [$owner, $pet] = $this->ownedLostPet(['status' => PostStatus::REUNITED->value]);

        $this->actingAs($owner)
            ->postJson(route('pet.reward.update', $pet), ['offers_reward' => true])
            ->assertStatus(400);

        $this->assertFalse($pet->lostPet->refresh()->offersReward());
    }

    public function test_the_amount_must_be_a_positive_whole_number(): void
    {
        [$owner, $pet] = $this->ownedLostPet();

        foreach ([0, -5, 'mucho', 1.5, 100000001] as $amount) {
            $this->actingAs($owner)
                ->postJson(route('pet.reward.update', $pet), ['offers_reward' => true, 'reward_amount' => $amount])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('reward_amount');
        }

        $this->assertFalse($pet->lostPet->refresh()->offersReward());
    }

    public function test_the_owner_sees_the_reward_section_and_a_stranger_does_not(): void
    {
        [$owner, $pet] = $this->ownedLostPet(['reward_optin' => true, 'reward_amount' => 75000]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Ofrecer una recompensa')
            ->assertSee(route('pet.reward.update', $pet), false);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Ofrecer una recompensa')
            ->assertDontSee('75000');
    }

    public function test_the_reward_section_is_not_offered_on_a_closed_post(): void
    {
        [$owner, $pet] = $this->ownedLostPet(['status' => PostStatus::REUNITED->value]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Ofrecer una recompensa');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{0: User, 1: Pet}
     */
    private function ownedLostPet(array $attributes = []): array
    {
        $owner = User::factory()->create();
        $pet = Pet::factory()->create(['name' => 'Toby']);

        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
            'user_id' => $owner->id,
            ...$attributes,
        ]);

        return [$owner, $pet];
    }
}
