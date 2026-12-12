<?php

namespace Tests\Feature;

use App\Enums\AiUsageContext;
use App\Http\Controllers\Admin\WebSearchRunsController;
use App\Models\AiUsage;
use App\Models\User;
use App\Models\WebSearchHit;
use App\Models\WebSearchImage;
use App\Models\WebSearchRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(WebSearchRunsController::class)]
class AdminWebSearchRunsTest extends TestCase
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

    public function test_guest_cannot_view_runs(): void
    {
        $this->get(route('admin.web-search-runs.index'))->assertRedirect(route('login'));
    }

    public function test_admin_sees_runs(): void
    {
        $completed = WebSearchRun::factory()->create();
        $failed = WebSearchRun::factory()->failed()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.web-search-runs.index'))
            ->assertOk()
            ->assertViewHas('runs', fn ($runs): bool => $runs->contains($completed) && $runs->contains($failed));
    }

    public function test_it_filters_by_status(): void
    {
        $completed = WebSearchRun::factory()->create();
        $failed = WebSearchRun::factory()->failed()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.web-search-runs.index', ['status' => 'failed']))
            ->assertOk()
            ->assertViewHas('runs', fn ($runs): bool => $runs->contains($failed) && ! $runs->contains($completed));
    }

    public function test_guest_cannot_view_run_detail(): void
    {
        $run = WebSearchRun::factory()->create();

        $this->get(route('admin.web-search-runs.show', $run))->assertRedirect(route('login'));
    }

    public function test_admin_sees_run_detail_with_insights_and_gallery(): void
    {
        $run = WebSearchRun::factory()->create();

        WebSearchHit::create([
            'web_search_run_id' => $run->id,
            'pet_id' => $run->pet_id,
            'query' => 'caniche palermo',
            'title' => 'Perro perdido en Palermo',
            'url' => 'https://www.instagram.com/perdidos_caba/',
            'domain' => 'instagram.com',
            'platform' => 'instagram',
            'account' => '@perdidos_caba',
            'score' => 0.91,
            'promoted' => true,
        ]);
        $image = WebSearchImage::create([
            'web_search_run_id' => $run->id,
            'pet_id' => $run->pet_id,
            'image_url' => 'https://cdn.example.com/photo.jpg',
            'description' => 'perro marrón',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.web-search-runs.show', $run))
            ->assertOk()
            ->assertSee('@perdidos_caba')
            ->assertSee(route('admin.web-search-image.proxy', $image))
            ->assertSee('candidato')
            ->assertViewHas('summary', fn (array $summary): bool => $summary[0]['platform'] === 'instagram');
    }

    public function test_it_exposes_per_run_and_platform_cost_totals(): void
    {
        $run = WebSearchRun::factory()->create();
        AiUsage::factory()->create([
            'context' => AiUsageContext::WebSearch,
            'subject_type' => $run->getMorphClass(),
            'subject_id' => $run->id,
            'cost' => 1.5,
            'web_search_cost' => 0.5,
            'web_search_credits' => 4,
        ]);
        AiUsage::factory()->create([
            'context' => AiUsageContext::Assistant,
            'subject_type' => null,
            'subject_id' => null,
            'cost' => 2.5,
            'web_search_cost' => 0,
            'web_search_credits' => 0,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.web-search-runs.index'))
            ->assertOk()
            ->assertViewHas('costs', function (array $costs): bool {
                return abs($costs['total_cost'] - 4.0) < 0.0001
                    && abs($costs['web_search_cost'] - 0.5) < 0.0001
                    && $costs['total_credits'] === 4;
            })
            ->assertViewHas('runs', fn ($runs): bool => (float) $runs->firstWhere('id', $run->id)->usage_cost === 1.5);
    }

    public function test_a_user_without_the_permission_cannot_list_runs(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.web-search-runs.index'))
            ->assertForbidden();
    }

    public function test_the_summary_carries_the_platform_display_name(): void
    {
        $run = WebSearchRun::factory()->create();

        WebSearchHit::create([
            'web_search_run_id' => $run->id,
            'pet_id' => $run->pet_id,
            'query' => 'perro',
            'title' => 'Hilo',
            'url' => 'https://x.com/perdidos/status/1',
            'domain' => 'x.com',
            'platform' => 'twitter',
            'account' => '@perdidos',
            'score' => 0.5,
            'promoted' => false,
        ]);

        $response = $this->actingAs($this->admin())->get(route('admin.web-search-runs.show', $run));

        $response->assertOk();
        $this->assertSame('X / Twitter', $response->viewData('summary')[0]['label']);
        $response->assertSee('X / Twitter');
    }

    public function test_an_unknown_page_size_falls_back_to_the_default(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.web-search-runs.index', ['per_page' => 7]));

        $response->assertOk();
        $this->assertSame(30, $response->viewData('perPage'));
    }
}
