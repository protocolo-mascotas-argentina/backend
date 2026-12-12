<?php

namespace Tests\Feature;

use App\Enums\WebSearchFrequency;
use App\Enums\WebSearchIntent;
use App\Http\Controllers\Admin\WebSearchConsoleController;
use App\Jobs\SearchWebForPetJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Models\WebSearchRun;
use App\Models\WebSearchSchedule;
use App\Models\WebSighting;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(WebSearchConsoleController::class)]
class AdminWebSearchConsoleTest extends TestCase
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
        $this->get(route('admin.web-search-console.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('admin.web-search-console.index'))
            ->assertForbidden();
    }

    public function test_console_lists_active_lost_posts_by_default(): void
    {
        $admin = $this->admin();
        $lost = LostPet::factory()->create();
        $lost->petable->update(['name' => 'Firulais']);

        $this->actingAs($admin)
            ->get(route('admin.web-search-console.index'))
            ->assertOk()
            ->assertSee('Consola de búsqueda web')
            ->assertSee('Firulais')
            ->assertSee($lost->petable->name);
    }

    public function test_type_filter_switches_to_found_posts(): void
    {
        $admin = $this->admin();
        $lost = LostPet::factory()->create();
        $lost->petable->update(['name' => 'PerroPerdido']);
        $found = FoundPet::factory()->create();
        $found->petable->update(['name' => 'PerroEncontrado']);

        $this->actingAs($admin)
            ->get(route('admin.web-search-console.index', ['type' => 'found']))
            ->assertOk()
            ->assertSee('PerroEncontrado')
            ->assertDontSee('PerroPerdido');
    }

    public function test_search_filters_by_pet_name(): void
    {
        $admin = $this->admin();
        LostPet::factory()->create()->petable->update(['name' => 'Rex']);
        LostPet::factory()->create()->petable->update(['name' => 'Luna']);

        $this->actingAs($admin)
            ->get(route('admin.web-search-console.index', ['q' => 'Rex']))
            ->assertOk()
            ->assertSee('Rex')
            ->assertDontSee('Luna');
    }

    public function test_console_ignores_runs_with_null_intent(): void
    {
        $admin = $this->admin();
        $lost = LostPet::factory()->create();
        $lost->petable->update(['name' => 'Firulais']);

        WebSearchRun::factory()->create([
            'post_type' => $lost->getMorphClass(),
            'post_id' => $lost->getKey(),
            'pet_id' => $lost->petable_id,
            'intent' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.web-search-console.index'))
            ->assertOk()
            ->assertSee('Firulais');
    }

    public function test_console_renders_pending_candidate_counts(): void
    {
        $admin = $this->admin();
        $lost = LostPet::factory()->create();
        $lost->petable->update(['name' => 'Firulais']);

        WebSighting::factory()->count(2)->create([
            'pet_id' => $lost->petable_id,
            'intent' => WebSearchIntent::Origin,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.web-search-console.index'))
            ->assertOk()
            ->assertSee('Firulais');
    }

    public function test_run_dispatches_due_enabled_schedules_as_manual(): void
    {
        config(['biz.web_search.enabled' => true]);
        Queue::fake();
        $admin = $this->admin();

        $lost = LostPet::factory()->create();
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::Origin)->create([
            'enabled' => true,
            'last_run_at' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.web-search-console.run'))
            ->assertRedirect();

        Queue::assertPushed(SearchWebForPetJob::class, fn ($job): bool => $job->post->is($lost)
            && $job->intent === WebSearchIntent::Origin
            && $job->source === 'manual'
            && $job->triggeredBy === $admin->id);
    }

    public function test_run_skips_disabled_and_not_due_schedules(): void
    {
        config(['biz.web_search.enabled' => true]);
        Queue::fake();
        $admin = $this->admin();

        $disabledPost = LostPet::factory()->create();
        WebSearchSchedule::factory()->forPost($disabledPost, WebSearchIntent::Origin)->create([
            'enabled' => false,
        ]);

        $notDuePost = LostPet::factory()->create();
        WebSearchSchedule::factory()->forPost($notDuePost, WebSearchIntent::Origin)->create([
            'enabled' => true,
            'frequency' => WebSearchFrequency::Weekly,
            'last_run_at' => now()->subHour(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.web-search-console.run'))
            ->assertRedirect();

        Queue::assertNothingPushed();
    }

    public function test_run_returns_json_when_requested(): void
    {
        config(['biz.web_search.enabled' => true]);
        Queue::fake();
        $admin = $this->admin();

        $lost = LostPet::factory()->create();
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::Origin)->create([
            'enabled' => true,
            'last_run_at' => null,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.web-search-console.run'))
            ->assertOk()
            ->assertJson(['dispatched' => 1])
            ->assertJsonStructure(['message', 'dispatched']);

        Queue::assertPushed(SearchWebForPetJob::class);
    }

    public function test_run_json_is_blocked_when_web_search_is_disabled(): void
    {
        config(['biz.web_search.enabled' => false]);
        Queue::fake();

        $this->actingAs($this->admin())
            ->postJson(route('admin.web-search-console.run'))
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        Queue::assertNothingPushed();
    }

    public function test_run_is_blocked_when_web_search_is_disabled(): void
    {
        config(['biz.web_search.enabled' => false]);
        Queue::fake();
        $admin = $this->admin();

        $lost = LostPet::factory()->create();
        WebSearchSchedule::factory()->forPost($lost, WebSearchIntent::Origin)->create(['enabled' => true]);

        $this->actingAs($admin)
            ->post(route('admin.web-search-console.run'))
            ->assertSessionHasErrors('error');

        Queue::assertNothingPushed();
    }

    public function test_each_intent_card_carries_the_config_its_controls_need(): void
    {
        $admin = $this->admin();
        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);

        $response = $this->actingAs($admin)->get(route('admin.web-search-console.index'));

        $response->assertOk();
        $row = collect($response->viewData('rows'))->firstWhere(
            fn (array $row): bool => $row['post']->is($lost)
        );

        $this->assertNotNull($row);
        $this->assertNotEmpty($row['intents']);

        $entry = $row['intents'][0];
        $this->assertSame(0, $entry['pending']);
        $this->assertArrayHasKey('toggle', $entry['config']['urls']);
        $this->assertArrayHasKey('trigger', $entry['config']['urls']);
        $this->assertArrayHasKey('frequency', $entry['config']['urls']);
    }

    public function test_a_post_without_a_pet_gets_no_manual_controls(): void
    {
        $admin = $this->admin();
        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $lost->petable()->delete();

        $response = $this->actingAs($admin)->get(route('admin.web-search-console.index'));

        $response->assertOk();
        $row = collect($response->viewData('rows'))->firstWhere(
            fn (array $row): bool => $row['post']->is($lost)
        );

        $this->assertNull($row['pet']);
        $this->assertNull($row['profileUrl']);
        $this->assertStringContainsString('sin mascota', $row['title']);
        $this->assertNull($row['intents'][0]['config']);
    }
}
