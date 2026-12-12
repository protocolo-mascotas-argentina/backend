<?php

namespace Tests\Feature\API\V1;

use App\Http\Controllers\Admin\AiUsageController;
use App\Http\Middleware\RecordAiApiUsage;
use App\Mcp\Servers\PublicPetServer;
use App\Mcp\Tools\ListVocabularyTool;
use App\Mcp\Tools\SearchPetsTool;
use App\Models\AiUsageEvent;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\PublicApi\AiUsageRecorder;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(RecordAiApiUsage::class)]
#[CoversClass(AiUsageRecorder::class)]
#[CoversClass(AiUsageController::class)]
class AiUsageTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function publicLostPet(): LostPet
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $location = Location::factory()->create(['state' => 'Buenos Aires', 'city' => 'La Plata']);

        return LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
        ]);
    }

    public function test_api_request_is_recorded(): void
    {
        $this->getJson('/api/v1/meta')->assertOk();

        $this->assertDatabaseHas('ai_usage_events', [
            'channel' => 'api',
            'action' => 'meta',
        ]);
    }

    public function test_api_records_tracked_filters(): void
    {
        $this->getJson('/api/v1/pets?species=dog&province=Buenos%20Aires')->assertOk();

        $event = AiUsageEvent::where('action', 'pets.index')->firstOrFail();

        $this->assertSame('dog', $event->filters['species']);
        $this->assertSame('Buenos Aires', $event->filters['province']);
    }

    public function test_mcp_tool_call_is_recorded(): void
    {
        PublicPetServer::tool(ListVocabularyTool::class, [])->assertOk();

        $this->assertDatabaseHas('ai_usage_events', [
            'channel' => 'mcp',
            'action' => 'list_vocabulary',
        ]);
    }

    public function test_mcp_search_records_filters(): void
    {
        PublicPetServer::tool(SearchPetsTool::class, ['type' => 'lost'])->assertOk();

        $event = AiUsageEvent::where('action', 'search_pets')->firstOrFail();

        $this->assertSame('mcp', $event->channel);
        $this->assertSame('lost', $event->filters['type']);
    }

    public function test_recorder_swallows_failures(): void
    {
        // A too-long action must not bubble an exception to the caller.
        app(AiUsageRecorder::class)->record('api', str_repeat('x', 500), '127.0.0.1');

        $this->assertTrue(true);
    }

    public function test_admin_page_requires_permission(): void
    {
        $this->get(route('admin.ai-usage.index'))->assertRedirect(route('login'));

        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->get(route('admin.ai-usage.index'))->assertForbidden();
    }

    public function test_admin_can_view_usage_stats(): void
    {
        Permission::findOrCreate('system');
        Role::findOrCreate('admin')->givePermissionTo('system');

        AiUsageEvent::factory()->api()->count(3)->create(['action' => 'pets.index']);
        AiUsageEvent::factory()->mcp()->count(2)->create(['action' => 'search_pets']);

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.ai-usage.index'))
            ->assertOk()
            ->assertViewIs('admin.ai-usage.index')
            ->assertSee('Uso de la API')
            ->assertSee('pets.index')
            ->assertSee('search_pets');
    }

    public function test_admin_sees_recent_agent_match_searches(): void
    {
        Permission::findOrCreate('system');
        Role::findOrCreate('admin')->givePermissionTo('system');
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');

        AiUsageEvent::create([
            'channel' => AiUsageEvent::CHANNEL_MCP,
            'action' => AiUsageEvent::ACTION_MATCH,
            'user_agent' => 'Claude-User/1.0',
            'filters' => ['kind' => 'lost', 'species' => 'dog', 'coat_colors' => ['black', 'white']],
            'result_count' => 3,
            'top_score' => 82,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.ai-usage.index'))
            ->assertOk()
            ->assertSee('Búsquedas por coincidencia de agentes')
            ->assertSee('kind: lost · species: dog · coat_colors: black+white')
            ->assertSee('Claude-User/1.0')
            ->assertSee('82');
    }
}
