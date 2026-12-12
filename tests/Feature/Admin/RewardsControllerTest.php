<?php

namespace Tests\Feature\Admin;

use App\Enums\FinderRewardPreference;
use App\Http\Controllers\Admin\RewardsController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(RewardsController::class)]
class RewardsControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('admin.rewards.index'))->assertRedirect(route('login'));
    }

    public function test_users_without_manage_posts_are_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.rewards.index'))
            ->assertForbidden();
    }

    public function test_the_lost_tab_lists_only_lost_posts_offering_a_reward(): void
    {
        $offering = $this->lostPost('Toby', ['reward_optin' => true, 'reward_amount' => 75000, 'reward_text' => 'Sin preguntas']);
        $this->lostPost('Rocco', ['reward_optin' => false, 'reward_amount' => 99000]);
        $this->lostPost('Luna');
        $this->foundPost('Manchas', ['reward_optin' => true, 'reward_type' => 'C']);

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index'))
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->pluck('id')->all() === [$offering->id])
            ->assertViewHas('counts', ['lost' => 1, 'found' => 1])
            ->assertSee('Toby')
            ->assertSee('$75.000')
            ->assertSee('Sin preguntas')
            ->assertSee($offering->petable->reference())
            ->assertDontSee('Rocco')
            ->assertDontSee('Luna')
            ->assertDontSee('Manchas');
    }

    public function test_the_found_tab_lists_the_finders_preference(): void
    {
        $this->foundPost('Manchas', ['reward_optin' => true, 'reward_type' => FinderRewardPreference::OnReunion->value, 'reward_amount' => 30000]);
        $this->foundPost('Pelusa', ['reward_optin' => false, 'reward_type' => FinderRewardPreference::Mention->value]);
        $this->lostPost('Toby', ['reward_optin' => true]);

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['tab' => 'found']))
            ->assertOk()
            ->assertSee('Manchas')
            ->assertSee(FinderRewardPreference::OnReunion->label())
            ->assertSee('$30.000')
            ->assertDontSee('Pelusa')
            ->assertDontSee('Toby');
    }

    public function test_the_found_tab_filters_by_preference(): void
    {
        $this->foundPost('Manchas', ['reward_optin' => true, 'reward_type' => FinderRewardPreference::OnReunion->value]);
        $this->foundPost('Pelusa', ['reward_optin' => true, 'reward_type' => FinderRewardPreference::Mention->value]);

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['tab' => 'found', 'tipo' => 'A']))
            ->assertOk()
            ->assertSee('Pelusa')
            ->assertDontSee('Manchas');
    }

    public function test_the_lost_tab_ignores_the_preference_filter_and_never_shows_a_type(): void
    {
        $this->lostPost('Toby', ['reward_optin' => true, 'reward_type' => 'C']);

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['tipo' => 'A']))
            ->assertOk()
            ->assertSee('Toby')
            ->assertDontSee(FinderRewardPreference::OnReunion->label());
    }

    public function test_only_active_posts_are_listed_by_default(): void
    {
        $this->lostPost('Toby', ['reward_optin' => true]);
        $this->lostPost('Rocco', ['reward_optin' => true, 'status' => PostStatus::REUNITED->value]);

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index'))
            ->assertSee('Toby')
            ->assertDontSee('Rocco');

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['estado' => PostStatus::REUNITED->value]))
            ->assertSee('Rocco')
            ->assertDontSee('Toby');

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['estado' => 'todos']))
            ->assertSee('Rocco')
            ->assertSee('Toby');
    }

    public function test_an_unknown_status_falls_back_to_active(): void
    {
        $this->lostPost('Rocco', ['reward_optin' => true, 'status' => PostStatus::REUNITED->value]);

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['estado' => 'nope']))
            ->assertOk()
            ->assertViewHas('currentStatus', PostStatus::ACTIVE->value)
            ->assertDontSee('Rocco');
    }

    public function test_searching_by_reference_or_name(): void
    {
        $toby = $this->lostPost('Toby', ['reward_optin' => true]);
        $this->lostPost('Rocco', ['reward_optin' => true]);

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['q' => $toby->petable->reference()]))
            ->assertSee('Toby')
            ->assertDontSee('Rocco');

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['q' => 'roc']))
            ->assertSee('Rocco')
            ->assertDontSee('Toby');
    }

    public function test_newest_first_by_default_and_highest_amount_on_request(): void
    {
        $older = $this->lostPost('Toby', ['reward_optin' => true, 'reward_amount' => 90000, 'created_at' => now()->subDays(3)]);
        $newer = $this->lostPost('Rocco', ['reward_optin' => true, 'reward_amount' => 10000, 'created_at' => now()->subDay()]);
        $noAmount = $this->lostPost('Luna', ['reward_optin' => true, 'reward_amount' => null, 'created_at' => now()]);

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index'))
            ->assertViewHas('posts', fn ($posts) => $posts->pluck('id')->all() === [$noAmount->id, $newer->id, $older->id]);

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['orden' => 'monto']))
            ->assertViewHas('posts', fn ($posts) => $posts->pluck('id')->all() === [$older->id, $newer->id, $noAmount->id]);
    }

    public function test_the_enabled_date_comes_from_the_activity_log_or_the_post_date(): void
    {
        $logged = $this->lostPost('Toby', ['reward_optin' => true, 'created_at' => now()->subDays(10)]);
        $legacy = $this->lostPost('Rocco', ['reward_optin' => true, 'created_at' => now()->subDays(20)]);

        activity()->performedOn($logged->petable)->log('Ofreció una recompensa');

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index'))
            ->assertViewHas('enabledAt', fn ($enabledAt) => $enabledAt[$logged->id]->isToday()
                && $enabledAt[$legacy->id]->isSameDay(now()->subDays(20)));
    }

    public function test_the_page_paginates_25_posts(): void
    {
        foreach (range(1, 26) as $index) {
            $this->lostPost('Mascota '.$index, ['reward_optin' => true]);
        }

        $this->actingAs($this->moderator())
            ->get(route('admin.rewards.index', ['q' => 'Mascota']))
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 25 && $posts->total() === 26)
            ->assertSee('q=Mascota', false);
    }

    public function test_the_migration_clears_reward_type_on_lost_posts_only(): void
    {
        $lost = $this->lostPost('Toby', ['reward_optin' => true, 'reward_type' => 'C']);
        $found = $this->foundPost('Manchas', ['reward_optin' => true, 'reward_type' => 'C']);

        (require database_path('migrations/2026_11_15_124911_clear_reward_type_on_lost_pets.php'))->up();

        $this->assertNull(DB::table('lost_pets')->where('id', $lost->id)->value('reward_type'));
        $this->assertSame('C', DB::table('found_pets')->where('id', $found->id)->value('reward_type'));
    }

    private function moderator(): User
    {
        Permission::findOrCreate('manage posts');
        $moderator = User::factory()->create();
        $moderator->givePermissionTo('manage posts');

        return $moderator;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function lostPost(string $name, array $attributes = []): LostPet
    {
        $pet = Pet::factory()->create(['name' => $name]);

        return LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'pet_name' => $name,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function foundPost(string $name, array $attributes = []): FoundPet
    {
        $pet = Pet::factory()->create(['name' => $name]);

        return FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'pet_name' => $name,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ]);
    }
}
