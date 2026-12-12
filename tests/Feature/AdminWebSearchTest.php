<?php

namespace Tests\Feature;

use App\Enums\WebSearchFrequency;
use App\Enums\WebSearchIntent;
use App\Http\Controllers\Admin\WebSearchController;
use App\Jobs\SearchWebForPetJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(WebSearchController::class)]
class AdminWebSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::create(['name' => 'manage posts']);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('manage posts');

        return $admin;
    }

    public function test_guest_is_redirected(): void
    {
        $pet = LostPet::factory()->create()->petable;

        $this->post(route('admin.pets.web-search.toggle', [$pet, WebSearchIntent::Origin->value]))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_toggle(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $post = LostPet::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.pets.web-search.toggle', [$post->petable, WebSearchIntent::Origin->value]))
            ->assertForbidden();

        $this->assertFalse($post->scheduleFor(WebSearchIntent::Origin)->enabled);
    }

    public function test_admin_can_enable_and_disable_web_search_per_intent(): void
    {
        $admin = $this->admin();
        $post = LostPet::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.pets.web-search.toggle', [$post->petable, WebSearchIntent::SeenMatch->value]))
            ->assertRedirect();
        $this->assertTrue($post->scheduleFor(WebSearchIntent::SeenMatch)->fresh()->enabled);
        $this->assertFalse($post->scheduleFor(WebSearchIntent::Origin)->fresh()->enabled);

        $this->actingAs($admin)
            ->post(route('admin.pets.web-search.toggle', [$post->petable, WebSearchIntent::SeenMatch->value]))
            ->assertRedirect();
        $this->assertFalse($post->scheduleFor(WebSearchIntent::SeenMatch)->fresh()->enabled);
    }

    public function test_intent_not_applicable_to_post_is_rejected(): void
    {
        $admin = $this->admin();
        $post = LostPet::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.pets.web-search.toggle', [$post->petable, WebSearchIntent::LostMatch->value]))
            ->assertSessionHasErrors('error');

        $this->assertSame(0, $post->webSearchSchedules()->where('intent', WebSearchIntent::LostMatch->value)->count());
    }

    public function test_admin_can_force_trigger_a_search_for_an_intent(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $post = FoundPet::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.pets.web-search.trigger', [$post->petable, WebSearchIntent::LostMatch->value]))
            ->assertRedirect();

        Queue::assertPushed(SearchWebForPetJob::class, fn ($job): bool => $job->post->is($post)
            && $job->intent === WebSearchIntent::LostMatch
            && $job->source === 'manual'
            && $job->triggeredBy === $admin->id);
    }

    public function test_admin_can_change_web_search_frequency_per_intent(): void
    {
        $admin = $this->admin();
        $post = LostPet::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.pets.web-search.frequency', [$post->petable, WebSearchIntent::Origin->value]), [
                'web_search_frequency' => WebSearchFrequency::Weekly->value,
            ])
            ->assertRedirect();

        $this->assertSame(WebSearchFrequency::Weekly, $post->scheduleFor(WebSearchIntent::Origin)->fresh()->frequency);
    }

    public function test_frequency_rejects_invalid_value(): void
    {
        $admin = $this->admin();
        $post = LostPet::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.pets.web-search.frequency', [$post->petable, WebSearchIntent::Origin->value]), [
                'web_search_frequency' => 'yearly',
            ])
            ->assertSessionHasErrors('web_search_frequency');
    }

    public function test_toggle_returns_json_when_requested(): void
    {
        $admin = $this->admin();
        $post = LostPet::factory()->create();

        $this->actingAs($admin)
            ->postJson(route('admin.pets.web-search.toggle', [$post->petable, WebSearchIntent::Origin->value]))
            ->assertOk()
            ->assertJson(['enabled' => true])
            ->assertJsonStructure(['message', 'enabled']);

        $this->assertTrue($post->scheduleFor(WebSearchIntent::Origin)->fresh()->enabled);
    }

    public function test_trigger_returns_json_when_requested(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $post = FoundPet::factory()->create();

        $this->actingAs($admin)
            ->postJson(route('admin.pets.web-search.trigger', [$post->petable, WebSearchIntent::LostMatch->value]))
            ->assertOk()
            ->assertJsonStructure(['message']);

        Queue::assertPushed(SearchWebForPetJob::class);
    }

    public function test_frequency_returns_json_when_requested(): void
    {
        $admin = $this->admin();
        $post = LostPet::factory()->create();

        $this->actingAs($admin)
            ->postJson(route('admin.pets.web-search.frequency', [$post->petable, WebSearchIntent::Origin->value]), [
                'web_search_frequency' => WebSearchFrequency::Weekly->value,
            ])
            ->assertOk()
            ->assertJson(['frequency' => WebSearchFrequency::Weekly->value])
            ->assertJsonStructure(['message', 'frequency', 'frequency_label']);

        $this->assertSame(WebSearchFrequency::Weekly, $post->scheduleFor(WebSearchIntent::Origin)->fresh()->frequency);
    }

    public function test_json_error_when_intent_not_applicable(): void
    {
        $admin = $this->admin();
        $post = LostPet::factory()->create();

        $this->actingAs($admin)
            ->postJson(route('admin.pets.web-search.toggle', [$post->petable, WebSearchIntent::LostMatch->value]))
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_trigger_without_a_post_fails_gracefully(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $pet = Pet::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.pets.web-search.trigger', [$pet, WebSearchIntent::Origin->value]))
            ->assertRedirect();

        Queue::assertNothingPushed();
    }
}
