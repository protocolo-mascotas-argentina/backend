<?php

namespace Tests\Feature;

use App\Http\Controllers\FoundDogsController;
use App\Http\Controllers\LostDogsController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Only the found form asks about rewards, for how the finder would like to be
 * thanked. A family offers one later, from their live post.
 */
#[CoversClass(LostDogsController::class)]
#[CoversClass(FoundDogsController::class)]
class PetFormRewardTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * The offer is made later, from the live post: the first report stays focused on the pet.
     */
    public function test_the_lost_form_does_not_ask_about_a_reward(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('lost-dogs.create'))
            ->assertOk()
            ->assertDontSee('name="reward_optin"', false)
            ->assertDontSee('name="reward_amount"', false)
            ->assertDontSee('name="reward_type"', false);
    }

    public function test_the_found_form_asks_the_finder_for_a_preference(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('found-dogs.create'))
            ->assertOk()
            ->assertSee('name="reward_type"', false);
    }
}
