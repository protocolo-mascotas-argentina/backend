<?php

namespace Tests\Feature;

use App\Ai\Agents\SocialGroupSearchAgent;
use App\Http\Controllers\Admin\SocialGroupCandidateController;
use App\Jobs\DiscoverSocialGroupsJob;
use App\Models\SocialGroup;
use App\Models\SocialGroupCandidate;
use App\Models\SocialGroupSearch;
use App\Models\User;
use App\Services\SocialGroups\DiscoverSocialGroups;
use App\Services\SocialGroups\SocialGroupSearchScope;
use App\Utils\Enums\SocialGroupCandidateStatus;
use App\Utils\Enums\SocialGroupSearchStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(SocialGroupCandidateController::class)]
#[CoversClass(DiscoverSocialGroups::class)]
#[CoversClass(DiscoverSocialGroupsJob::class)]
class SocialGroupDiscoveryTest extends TestCase
{
    use DatabaseTransactions;

    private function moderator(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage social groups');
        $user->givePermissionTo('manage social groups');

        return $user;
    }

    private function discoverer(): User
    {
        $user = $this->moderator();
        Permission::findOrCreate('discover social groups');
        $user->givePermissionTo('discover social groups');

        return $user;
    }

    private function scope(?Species $species = null): SocialGroupSearchScope
    {
        return new SocialGroupSearchScope('Santa Fe', 'Rosario', 'Pichincha', $species);
    }

    /**
     * @param  array<int, array<string, mixed>>  $groups
     */
    private function fakeAgent(array $groups): void
    {
        SocialGroupSearchAgent::fake([['groups' => $groups]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function group(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Mascotas perdidas Rosario',
            'url' => 'https://www.facebook.com/groups/mascotas-rosario',
            'platform' => 'facebook',
            'description' => 'Grupo de la ciudad',
            'species' => 'any',
            'area_label' => 'Rosario, Santa Fe',
            'center_lat' => -32.9442,
            'center_lng' => -60.6505,
            'radius_km' => 20,
            'confidence' => 85,
        ], $overrides);
    }

    public function test_an_admin_request_queues_a_search_run_instead_of_waiting_for_the_ai(): void
    {
        Queue::fake();
        $admin = $this->discoverer();

        $this->actingAs($admin)
            ->from(route('admin.social-groups.candidates.index'))
            ->post(route('admin.social-groups.candidates.discover'), [
                'state' => 'Santa Fe',
                'city' => 'Rosario',
                'neighborhood' => 'Pichincha',
                'species' => Species::DOG->value,
            ])
            ->assertRedirect(route('admin.social-groups.candidates.index'))
            ->assertSessionHas('success');

        $search = SocialGroupSearch::query()->latest('id')->first();

        $this->assertNotNull($search);
        $this->assertSame(SocialGroupSearchStatus::QUEUED, $search->status);
        $this->assertSame('Pichincha, Rosario, Santa Fe', $search->label());
        $this->assertSame(Species::DOG, $search->species);
        $this->assertSame($admin->id, $search->triggered_by);
        $this->assertSame(0, SocialGroupCandidate::query()->count());

        Queue::assertPushed(
            DiscoverSocialGroupsJob::class,
            fn (DiscoverSocialGroupsJob $job): bool => $job->search->is($search),
        );
    }

    public function test_the_queued_job_stores_the_candidates_and_completes_the_run(): void
    {
        $this->fakeAgent([$this->group(['area_label' => null])]);

        $search = SocialGroupSearch::factory()->create();

        (new DiscoverSocialGroupsJob($search))->handle(app(DiscoverSocialGroups::class));

        $search->refresh();
        $candidate = SocialGroupCandidate::query()->firstWhere('name', 'Mascotas perdidas Rosario');

        $this->assertSame(SocialGroupSearchStatus::COMPLETED, $search->status);
        $this->assertSame(1, $search->candidates_found);
        $this->assertNotNull($search->started_at);
        $this->assertNotNull($search->finished_at);

        $this->assertNotNull($candidate);
        $this->assertSame(SocialGroupCandidateStatus::PENDING, $candidate->status);
        $this->assertSame(SocialPlatform::FACEBOOK, $candidate->platform);
        $this->assertSame(20, $candidate->radius_km);
        $this->assertSame(85, $candidate->confidence);
        $this->assertSame($search->id, $candidate->social_group_search_id);
        $this->assertSame('Pichincha, Rosario, Santa Fe', $candidate->query);
        $this->assertSame('Pichincha, Rosario, Santa Fe', $candidate->area_label);
    }

    public function test_a_failing_run_is_recorded_instead_of_bubbling_up(): void
    {
        $search = SocialGroupSearch::factory()->create();

        $discoverer = $this->createStub(DiscoverSocialGroups::class);
        $discoverer->method('handle')->willThrowException(new \RuntimeException('agent boom'));

        (new DiscoverSocialGroupsJob($search))->handle($discoverer);

        $search->refresh();

        $this->assertSame(SocialGroupSearchStatus::FAILED, $search->status);
        $this->assertSame('agent boom', $search->error);
    }

    public function test_the_queue_page_lists_recent_runs(): void
    {
        SocialGroupSearch::factory()
            ->status(SocialGroupSearchStatus::FAILED)
            ->create(['city' => 'Venado Tuerto', 'neighborhood' => null, 'error' => 'sin credenciales']);

        $this->actingAs($this->discoverer())
            ->get(route('admin.social-groups.candidates.index'))
            ->assertOk()
            ->assertSee('Venado Tuerto, Santa Fe')
            ->assertSee('Fallida')
            ->assertSee('sin credenciales');
    }

    public function test_the_search_rejects_an_unknown_province(): void
    {
        $this->fakeAgent([$this->group()]);

        $this->actingAs($this->discoverer())
            ->from(route('admin.social-groups.candidates.index'))
            ->post(route('admin.social-groups.candidates.discover'), ['state' => 'Montevideo'])
            ->assertSessionHasErrors('state');

        $this->assertSame(0, SocialGroupCandidate::query()->count());
    }

    public function test_a_moderator_without_the_discovery_permission_cannot_run_the_ai_search(): void
    {
        $this->fakeAgent([$this->group()]);

        $this->actingAs($this->moderator())
            ->post(route('admin.social-groups.candidates.discover'), [
                'state' => 'Santa Fe',
                'city' => 'Rosario',
            ])
            ->assertForbidden();

        $this->assertSame(0, SocialGroupCandidate::query()->count());
    }

    public function test_the_search_skips_urls_already_in_the_directory_or_already_reviewed(): void
    {
        SocialGroup::factory()->create(['url' => 'https://www.facebook.com/groups/ya-cargado']);
        SocialGroupCandidate::factory()
            ->status(SocialGroupCandidateStatus::REJECTED)
            ->create(['url' => 'https://www.facebook.com/groups/rechazado']);

        $this->fakeAgent([
            $this->group(['url' => 'https://facebook.com/groups/ya-cargado/', 'name' => 'Duplicado']),
            $this->group(['url' => 'https://www.facebook.com/groups/rechazado?ref=x', 'name' => 'Rechazado antes']),
            $this->group(['url' => 'https://www.facebook.com/groups/nuevo', 'name' => 'Nuevo grupo']),
        ]);

        $found = app(DiscoverSocialGroups::class)->handle($this->scope(), $this->discoverer());

        $this->assertSame(1, $found->count());
        $this->assertSame('Nuevo grupo', $found->first()->name);
        $this->assertSame(2, SocialGroupCandidate::query()->count());
    }

    public function test_low_confidence_results_are_dropped(): void
    {
        config()->set('biz.social_groups.min_confidence', 70);

        $this->fakeAgent([
            $this->group(['url' => 'https://www.facebook.com/groups/dudoso', 'confidence' => 40]),
            $this->group(['url' => 'https://www.facebook.com/groups/solido', 'confidence' => 90, 'name' => 'Sólido']),
        ]);

        $found = app(DiscoverSocialGroups::class)->handle($this->scope(), $this->discoverer());

        $this->assertSame(1, $found->count());
        $this->assertSame('Sólido', $found->first()->name);
    }

    public function test_approving_a_candidate_creates_the_group_with_the_moderator_corrections(): void
    {
        $moderator = $this->moderator();
        $candidate = SocialGroupCandidate::factory()->create();

        $this->actingAs($moderator)
            ->from(route('admin.social-groups.candidates.index'))
            ->post(route('admin.social-groups.candidates.approve', $candidate), [
                'name' => 'Nombre corregido',
                'species' => Species::CAT->value,
                'rating' => 5,
                'radius_km' => 40,
            ])
            ->assertRedirect(route('admin.social-groups.candidates.index'));

        $candidate->refresh();
        $group = $candidate->socialGroup;

        $this->assertSame(SocialGroupCandidateStatus::APPROVED, $candidate->status);
        $this->assertSame($moderator->id, $candidate->reviewed_by);
        $this->assertNotNull($group);
        $this->assertSame('Nombre corregido', $group->name);
        $this->assertSame(Species::CAT, $group->species);
        $this->assertSame(5, $group->rating);
        $this->assertSame(40, $group->radius_km);
        $this->assertSame($moderator->id, $group->rated_by);
    }

    public function test_rejecting_and_skipping_resolve_a_candidate_only_once(): void
    {
        $moderator = $this->moderator();
        $candidate = SocialGroupCandidate::factory()->create();

        $this->actingAs($moderator)
            ->post(route('admin.social-groups.candidates.reject', $candidate))
            ->assertSessionHas('success');

        $this->assertSame(SocialGroupCandidateStatus::REJECTED, $candidate->fresh()->status);

        $this->actingAs($moderator)
            ->post(route('admin.social-groups.candidates.skip', $candidate))
            ->assertSessionHas('error');

        $this->assertSame(SocialGroupCandidateStatus::REJECTED, $candidate->fresh()->status);
    }

    public function test_approving_over_ajax_answers_with_the_updated_counters(): void
    {
        $moderator = $this->moderator();
        $candidate = SocialGroupCandidate::factory()->create();
        SocialGroupCandidate::factory()->create();

        $response = $this->actingAs($moderator)
            ->postJson(route('admin.social-groups.candidates.approve', $candidate), [
                'name' => 'Nombre corregido',
            ])
            ->assertOk()
            ->assertJsonPath('candidate_id', $candidate->id)
            ->assertJsonPath('status', SocialGroupCandidateStatus::APPROVED->value);

        $this->assertSame(1, $response->json('counts.'.SocialGroupCandidateStatus::APPROVED->value));
        $this->assertSame(1, $response->json('counts.'.SocialGroupCandidateStatus::PENDING->value));
        $this->assertSame('Nombre corregido', $candidate->fresh()->socialGroup->name);
    }

    public function test_rejecting_and_skipping_over_ajax_answer_with_json(): void
    {
        $moderator = $this->moderator();
        $rejected = SocialGroupCandidate::factory()->create();
        $skipped = SocialGroupCandidate::factory()->create();

        $this->actingAs($moderator)
            ->postJson(route('admin.social-groups.candidates.reject', $rejected))
            ->assertOk()
            ->assertJsonPath('status', SocialGroupCandidateStatus::REJECTED->value);

        $this->actingAs($moderator)
            ->postJson(route('admin.social-groups.candidates.skip', $skipped))
            ->assertOk()
            ->assertJsonPath('status', SocialGroupCandidateStatus::SKIPPED->value);

        $this->assertSame(SocialGroupCandidateStatus::REJECTED, $rejected->fresh()->status);
        $this->assertSame(SocialGroupCandidateStatus::SKIPPED, $skipped->fresh()->status);
    }

    public function test_reviewing_an_already_resolved_candidate_over_ajax_conflicts(): void
    {
        $moderator = $this->moderator();
        $candidate = SocialGroupCandidate::factory()
            ->status(SocialGroupCandidateStatus::REJECTED)
            ->create();

        $this->actingAs($moderator)
            ->postJson(route('admin.social-groups.candidates.skip', $candidate))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Ese candidato ya fue revisado.');

        $this->actingAs($moderator)
            ->postJson(route('admin.social-groups.candidates.approve', $candidate))
            ->assertStatus(409);

        $this->assertSame(SocialGroupCandidateStatus::REJECTED, $candidate->fresh()->status);
    }

    public function test_the_queue_lists_pending_candidates(): void
    {
        $pending = SocialGroupCandidate::factory()->create(['name' => 'Pendiente de revisión']);
        $rejected = SocialGroupCandidate::factory()
            ->status(SocialGroupCandidateStatus::REJECTED)
            ->create(['name' => 'Ya rechazado']);

        $this->actingAs($this->moderator())
            ->get(route('admin.social-groups.candidates.index'))
            ->assertOk()
            ->assertSee($pending->name)
            ->assertDontSee($rejected->name);
    }
}
