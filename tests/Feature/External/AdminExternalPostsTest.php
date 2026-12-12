<?php

namespace Tests\Feature\External;

use App\Http\Controllers\Admin\ExternalPostsController;
use App\Jobs\External\DownloadExternalPostImagesJob;
use App\Jobs\External\EnrichExternalPetHuellarJob;
use App\Models\ExternalPost;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ExternalPostsController::class)]
class AdminExternalPostsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::create(['name' => 'manage posts']);
        Permission::create(['name' => 'view form submissions']);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('manage posts', 'view form submissions');

        return $admin;
    }

    public function test_guest_cannot_view_imports(): void
    {
        $this->get(route('admin.external-posts.index'))->assertRedirect(route('login'));
    }

    public function test_admin_sees_imports(): void
    {
        $post = ExternalPost::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.external-posts.index'))
            ->assertOk()
            ->assertViewHas('posts', fn ($posts): bool => $posts->contains($post));
    }

    public function test_it_filters_by_status(): void
    {
        $failed = ExternalPost::factory()->create(['status' => ExternalPostStatus::Failed->value]);
        $enriched = ExternalPost::factory()->create(['status' => ExternalPostStatus::Enriched->value]);

        $this->actingAs($this->admin())
            ->get(route('admin.external-posts.index', ['status' => 'failed']))
            ->assertOk()
            ->assertViewHas('posts', fn ($posts): bool => $posts->contains($failed) && ! $posts->contains($enriched));
    }

    public function test_retry_requeues_the_pipeline(): void
    {
        Bus::fake();

        $post = ExternalPost::factory()->create(['status' => ExternalPostStatus::Failed->value]);

        $this->actingAs($this->admin())
            ->post(route('admin.external-posts.retry', $post))
            ->assertRedirect();

        $this->assertSame(ExternalPostStatus::Pending, $post->fresh()->status);
        Bus::assertDispatched(DownloadExternalPostImagesJob::class, fn ($job): bool => $job->externalPostId === $post->id);
    }

    public function test_refine_requeues_huellar_enrichment_when_pet_exists(): void
    {
        Bus::fake();

        $pet = Pet::factory()->create();
        $post = ExternalPost::factory()->create([
            'status' => ExternalPostStatus::Processed->value,
            'pet_id' => $pet->id,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.external-posts.refine', $post))
            ->assertRedirect();

        Bus::assertDispatched(EnrichExternalPetHuellarJob::class, fn ($job): bool => $job->externalPostId === $post->id);
    }

    public function test_refine_does_nothing_without_a_pet(): void
    {
        Bus::fake();

        $post = ExternalPost::factory()->create(['pet_id' => null]);

        $this->actingAs($this->admin())
            ->post(route('admin.external-posts.refine', $post))
            ->assertRedirect();

        Bus::assertNotDispatched(EnrichExternalPetHuellarJob::class);
    }

    public function test_a_user_without_the_permission_cannot_view_imports(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.external-posts.index'))
            ->assertForbidden();
    }

    public function test_the_stage_counters_cover_every_status(): void
    {
        ExternalPost::factory()->create(['status' => ExternalPostStatus::Failed->value]);
        ExternalPost::factory()->count(2)->create(['status' => ExternalPostStatus::Enriched->value]);

        $stats = $this->actingAs($this->admin())
            ->get(route('admin.external-posts.index'))
            ->assertOk()
            ->viewData('stats');

        $this->assertSame(3, $stats['all']);
        $this->assertSame(1, $stats[ExternalPostStatus::Failed->value]);
        $this->assertSame(2, $stats[ExternalPostStatus::Enriched->value]);
        $this->assertSame(0, $stats[ExternalPostStatus::Skipped->value]);
    }

    public function test_the_detail_encodes_the_raw_payload_for_the_view(): void
    {
        $post = ExternalPost::factory()->create([
            'raw' => [
                'images' => ['https://cdn.example.com/a.jpg'],
                'classification' => ['type' => 'lost'],
            ],
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.external-posts.show', $post));

        $response->assertOk();
        $this->assertSame(['https://cdn.example.com/a.jpg'], $response->viewData('images'));
        $this->assertStringContainsString('lost', $response->viewData('classificationJson'));
        $this->assertStringContainsString('images', $response->viewData('rawJson'));
    }

    public function test_the_detail_hides_the_classification_panel_when_absent(): void
    {
        $post = ExternalPost::factory()->create(['raw' => ['caption' => 'hola']]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.external-posts.show', $post));

        $response->assertOk();
        $this->assertSame([], $response->viewData('images'));
        $this->assertNull($response->viewData('classificationJson'));
        $response->assertDontSee('Clasificación (IA)');
    }
}
