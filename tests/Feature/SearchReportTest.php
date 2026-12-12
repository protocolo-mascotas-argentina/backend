<?php

namespace Tests\Feature;

use App\Http\Controllers\SearchReportController;
use App\Jobs\BuildSearchReportJob;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SearchReport;
use App\Models\User;
use App\Services\MatchingShowcase\ShowcaseBuilder;
use App\Services\MatchingShowcase\ShowcaseNotBuildable;
use App\Services\MatchingShowcase\ShowcaseResult;
use App\Utils\Enums\PostStatus;
use App\View\Components\Pet\V2\OwnerTools;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(SearchReportController::class)]
#[CoversClass(BuildSearchReportJob::class)]
#[CoversClass(SearchReport::class)]
class SearchReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_owner_of_a_paid_post_asks_for_a_report_and_a_job_builds_it(): void
    {
        Queue::fake();
        [$owner, $lostPet] = $this->paidCase();

        $this->actingAs($owner)
            ->post(route('pet.search-report.store', $lostPet->petable))
            ->assertRedirect(route('pet.search-report.show', $lostPet->petable));

        $report = $lostPet->searchReport()->firstOrFail();
        $this->assertTrue($report->isBuilding());
        $this->assertSame($owner->id, $report->requested_by_user_id);
        Queue::assertPushed(BuildSearchReportJob::class, fn (BuildSearchReportJob $job): bool => $job->report->is($report));

        $this->actingAs($owner)
            ->get(route('pet.search-report.show', $lostPet->petable))
            ->assertOk()
            ->assertSee('Estamos armando el informe');
    }

    public function test_a_second_request_within_the_week_is_refused_and_builds_nothing(): void
    {
        Queue::fake();
        [$owner, $lostPet] = $this->paidCase();
        SearchReport::factory()->built(daysAgo: 3)->create(['lost_pet_id' => $lostPet->id]);

        $this->actingAs($owner)
            ->post(route('pet.search-report.store', $lostPet->petable))
            ->assertRedirect(route('pet.search-report.show', $lostPet->petable))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();

        $this->actingAs($owner)
            ->get(route('pet.search-report.show', $lostPet->petable))
            ->assertOk()
            ->assertSee('Próxima actualización')
            ->assertDontSee('Actualizar con los datos de hoy');
    }

    public function test_a_week_later_the_owner_may_ask_again(): void
    {
        Queue::fake();
        [$owner, $lostPet] = $this->paidCase();
        SearchReport::factory()->built(daysAgo: 7)->create(['lost_pet_id' => $lostPet->id]);

        $this->actingAs($owner)
            ->get(route('pet.search-report.show', $lostPet->petable))
            ->assertOk()
            ->assertSee('Actualizar con los datos de hoy');

        $this->actingAs($owner)->post(route('pet.search-report.store', $lostPet->petable));

        Queue::assertPushed(BuildSearchReportJob::class);
    }

    public function test_free_posts_cannot_see_or_ask_for_a_report(): void
    {
        Queue::fake();
        [$owner, $lostPet] = $this->paidCase();
        $lostPet->update([]);

        $this->actingAs($owner)->get(route('pet.search-report.show', $lostPet->petable))->assertForbidden();
        $this->actingAs($owner)->post(route('pet.search-report.store', $lostPet->petable))->assertForbidden();

        $lostPet->update([]);

        $this->actingAs($owner)->post(route('pet.search-report.store', $lostPet->petable))->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_only_the_owner_or_staff_may_follow_a_report_that_is_not_built_yet(): void
    {
        [, $lostPet] = $this->paidCase();
        SearchReport::factory()->create(['lost_pet_id' => $lostPet->id, 'requested_at' => now()]);

        $this->get(route('pet.search-report.show', $lostPet->petable))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('pet.search-report.show', $lostPet->petable))->assertForbidden();

        $staff = User::factory()->create();
        Permission::findOrCreate('system');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $staff->givePermissionTo('system');

        $this->actingAs($staff)->get(route('pet.search-report.show', $lostPet->petable))->assertOk();
    }

    public function test_members_replay_a_built_report_read_only_and_without_comparison_links(): void
    {
        Queue::fake();
        [, $lostPet] = $this->paidCase();
        $report = SearchReport::factory()->built()->create(['lost_pet_id' => $lostPet->id]);
        $report->update(['snapshot' => [...$report->snapshot, 'finalists' => [['kind' => 'found', 'photo' => null, 'photo_score' => 80, 'trait_score' => 70, 'distance_km' => 2, 'days_after' => 1, 'url' => 'https://example.test/comparacion']]]]);
        $member = User::factory()->create();

        $this->assertNull($report->refresh()->forPage(forOwner: false)['finalists'][0]['url']);

        $this->actingAs($member)
            ->get(route('pet.search-report.show', $lostPet->petable))
            ->assertOk()
            ->assertSee('matchingShowcase(', false)
            ->assertSee('Es un caso real')
            ->assertDontSee('Actualizar con los datos de hoy')
            ->assertDontSee('example.test/comparacion');

        $this->actingAs($member)->post(route('pet.search-report.store', $lostPet->petable))->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_the_landing_no_longer_offers_built_reports(): void
    {
        [, $lostPet] = $this->paidCase();
        $report = SearchReport::factory()->built(daysAgo: 1)->create(['lost_pet_id' => $lostPet->id]);

        $this->actingAs(User::factory()->create())->get(route('home'))->assertOk()
            ->assertDontSee('data-search-report-chips', false)
            ->assertDontSee('Así buscamos en casos reales')
            ->assertDontSee(route('pet.search-report.show', $report->lostPet->petable_id), false);
    }

    public function test_a_built_report_replays_the_case_with_links_kept_for_the_owner(): void
    {
        [$owner, $lostPet] = $this->paidCase();
        $report = SearchReport::factory()->built()->create(['lost_pet_id' => $lostPet->id]);
        $report->update(['snapshot' => [...$report->snapshot, 'lost' => [...$report->snapshot['lost'], 'url' => 'https://example.test/ficha']]]);

        $page = $report->refresh()->forPage();
        $this->assertSame('https://example.test/ficha', $page['lost']['url']);
        $this->assertTrue($page['searching']);

        $this->actingAs($owner)
            ->get(route('pet.search-report.show', $lostPet->petable))
            ->assertOk()
            ->assertSee('matchingShowcase(', false)
            ->assertSee('este informe')
            ->assertDontSee('Perdí a mi mascota');
    }

    public function test_the_job_builds_the_snapshot_up_to_today(): void
    {
        [, $lostPet] = $this->paidCase();
        $report = SearchReport::factory()->create(['lost_pet_id' => $lostPet->id, 'requested_at' => now()]);

        $builder = Mockery::mock(ShowcaseBuilder::class);
        $builder->shouldReceive('build')
            ->once()
            ->with(Mockery::on(fn (LostPet $pet): bool => $pet->is($lostPet)), true, true)
            ->andReturn(new ShowcaseResult(['version' => 3, 'counts' => ['universe' => 4]], [], [], [], 2));
        $this->app->instance(ShowcaseBuilder::class, $builder);

        BuildSearchReportJob::dispatchSync($report);

        $report->refresh();
        $this->assertFalse($report->isBuilding());
        $this->assertSame(4, $report->snapshot['counts']['universe']);
        $this->assertNull($report->build_error);
    }

    public function test_a_case_the_builder_cannot_use_records_why(): void
    {
        [$owner, $lostPet] = $this->paidCase();
        $report = SearchReport::factory()->create(['lost_pet_id' => $lostPet->id, 'requested_at' => now()]);

        $builder = Mockery::mock(ShowcaseBuilder::class);
        $builder->shouldReceive('build')->andThrow(new ShowcaseNotBuildable('La publicación no tiene ubicación geolocalizada.'));
        $this->app->instance(ShowcaseBuilder::class, $builder);

        BuildSearchReportJob::dispatchSync($report);

        $this->assertSame('La publicación no tiene ubicación geolocalizada.', $report->refresh()->build_error);
        $this->assertFalse($report->isBuilding());

        $this->actingAs($owner)
            ->get(route('pet.search-report.show', $lostPet->petable))
            ->assertSee('No pudimos armar el último informe');
    }

    public function test_the_profile_tile_is_enabled_only_for_paid_posts(): void
    {
        [$owner, $lostPet] = $this->paidCase();
        $this->actingAs($owner);

        $this->component(OwnerTools::class, ['pet' => $lostPet->petable, 'isOwner' => true, 'postStatus' => PostStatus::ACTIVE->value])
            ->assertSee(route('pet.search-report.show', $lostPet->petable), false);

        $lostPet->update([]);

        $this->component(OwnerTools::class, ['pet' => $lostPet->petable->refresh(), 'isOwner' => true, 'postStatus' => PostStatus::ACTIVE->value])
            ->assertSee('Estado de la búsqueda')
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee(route('pet.search-report.show', $lostPet->petable), false);
    }

    public function test_strangers_do_not_get_the_tile(): void
    {
        [, $lostPet] = $this->paidCase();
        $this->actingAs(User::factory()->create());

        $this->component(OwnerTools::class, ['pet' => $lostPet->petable, 'isOwner' => false, 'postStatus' => PostStatus::ACTIVE->value])
            ->assertDontSee('Estado de la búsqueda');
    }

    /**
     * @return array{0: User, 1: LostPet}
     */
    private function paidCase(): array
    {
        $owner = User::factory()->create();
        $lostPet = LostPet::factory()->create([
            'user_id' => $owner->id,
            'petable_id' => Pet::factory(),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ])->refresh();

        return [$owner, $lostPet];
    }
}
