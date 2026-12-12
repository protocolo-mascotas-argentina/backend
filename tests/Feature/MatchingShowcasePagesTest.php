<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MatchingShowcasesController;
use App\Http\Controllers\HowItWorksController;
use App\Jobs\BuildMatchingShowcaseJob;
use App\Models\LostPet;
use App\Models\MatchingShowcase;
use App\Models\User;
use App\View\Components\MatchingShowcaseLink;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(MatchingShowcasesController::class)]
#[CoversClass(HowItWorksController::class)]
#[CoversClass(MatchingShowcaseLink::class)]
class MatchingShowcasePagesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('system');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Cache::forget(MatchingShowcase::PUBLIC_CACHE_KEY);
    }

    public function test_the_page_replays_published_showcases_without_querying_them_again(): void
    {
        $showcase = MatchingShowcase::factory()->published()->create();
        $snapshot = $showcase->snapshot;
        $snapshot['stages'] = [['key' => 'universe', 'label' => 'Todos los casos', 'survivors' => 120, 'discarded' => 0, 'caption' => 'Mientras Luna estaba perdida…']];
        $showcase->update(['snapshot' => $snapshot]);

        $this->get(route('how-it-works'))
            ->assertOk()
            ->assertSee('id="asi-buscamos"', false)
            ->assertSee('matchingShowcase(', false)
            ->assertSee('Mientras Luna estaba perdida', false)
            ->assertSee('ref=como-funciona', false)
            ->assertSee('@click="playAnyway()"', false);

        DB::enableQueryLog();
        $this->get(route('how-it-works'))->assertOk();

        $this->assertEmpty(array_filter(
            DB::getQueryLog(),
            fn (array $query): bool => str_contains($query['query'], 'matching_showcases'),
        ));
    }

    public function test_the_page_hides_the_section_when_nothing_is_published(): void
    {
        MatchingShowcase::factory()->built()->create();

        $this->get(route('how-it-works'))
            ->assertOk()
            ->assertDontSee('id="asi-buscamos"', false);
    }

    public function test_entry_links_only_show_while_a_showcase_is_published(): void
    {
        $this->blade('<x-matching-showcase-link>Mirá un caso real</x-matching-showcase-link>')
            ->assertDontSee('Mirá un caso real');

        MatchingShowcase::factory()->published()->create();

        $this->blade('<x-matching-showcase-link>Mirá un caso real</x-matching-showcase-link>')
            ->assertSee('Mirá un caso real')
            ->assertSee('#asi-buscamos', false);
    }

    public function test_staff_without_the_system_permission_are_kept_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.matching-showcases.index'))
            ->assertForbidden();
    }

    public function test_staff_pick_a_case_by_its_mmn_code_and_the_build_is_queued(): void
    {
        Queue::fake();
        $lostPet = LostPet::factory()->create();

        $this->actingAs($this->staff())
            ->post(route('admin.matching-showcases.store'), ['case' => $lostPet->petable->reference()])
            ->assertRedirect(route('admin.matching-showcases.index'));

        $showcase = MatchingShowcase::query()->where('lost_pet_id', $lostPet->id)->firstOrFail();
        $this->assertTrue($showcase->isBuilding());
        Queue::assertPushed(BuildMatchingShowcaseJob::class, fn (BuildMatchingShowcaseJob $job): bool => $job->showcase->is($showcase));
    }

    public function test_an_unknown_case_is_reported_back(): void
    {
        Queue::fake();

        $this->actingAs($this->staff())
            ->from(route('admin.matching-showcases.index'))
            ->post(route('admin.matching-showcases.store'), ['case' => 'MMN 999999999'])
            ->assertRedirect(route('admin.matching-showcases.index'))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    public function test_the_list_shows_each_showcase_with_its_funnel(): void
    {
        $showcase = MatchingShowcase::factory()->built()->create(['warnings' => ['Dos pares sin puntaje de foto.']]);
        $snapshot = $showcase->snapshot;
        $snapshot['stages'] = [['key' => 'photo', 'label' => 'Fotos', 'survivors' => 3, 'discarded' => 3, 'caption' => '']];
        $showcase->update(['snapshot' => $snapshot]);

        $this->actingAs($this->staff())
            ->get(route('admin.matching-showcases.index'))
            ->assertOk()
            ->assertSee('Vitrinas de coincidencias')
            ->assertSee('Lista, sin publicar')
            ->assertSee('Fotos: <strong>3</strong>', false)
            ->assertSee('Dos pares sin puntaje de foto.');
    }

    public function test_an_unpublishable_showcase_cannot_go_live(): void
    {
        $showcase = MatchingShowcase::factory()->built()->create();
        $snapshot = $showcase->snapshot;
        $snapshot['publishable'] = false;
        $showcase->update(['snapshot' => $snapshot]);

        $this->actingAs($this->staff())
            ->patch(route('admin.matching-showcases.update', $showcase), ['published' => 1])
            ->assertSessionHas('error');

        $this->assertNull($showcase->refresh()->published_at);
    }

    public function test_staff_publish_reorder_and_mark_the_owner_consulted(): void
    {
        $showcase = MatchingShowcase::factory()->built()->create();
        $staff = $this->staff();

        $this->actingAs($staff)->patch(route('admin.matching-showcases.update', $showcase), ['published' => 1])->assertSessionHas('success');
        $this->actingAs($staff)->patch(route('admin.matching-showcases.update', $showcase), ['position' => 4]);
        $this->actingAs($staff)->patch(route('admin.matching-showcases.update', $showcase), ['owner_consulted' => 1]);

        $showcase->refresh();
        $this->assertTrue($showcase->isPublished());
        $this->assertSame(4, $showcase->position);
        $this->assertTrue($showcase->owner_consulted);

        $this->actingAs($staff)->patch(route('admin.matching-showcases.update', $showcase), ['published' => 0]);
        $this->assertFalse($showcase->refresh()->isPublished());
    }

    public function test_staff_rebuild_and_delete_a_showcase(): void
    {
        Queue::fake();
        $showcase = MatchingShowcase::factory()->built()->create(['stale_at' => now(), 'build_error' => 'viejo']);
        $staff = $this->staff();

        $this->actingAs($staff)->post(route('admin.matching-showcases.rebuild', $showcase))->assertSessionHas('success');
        Queue::assertPushed(BuildMatchingShowcaseJob::class);
        $this->assertNull($showcase->refresh()->build_error);

        $this->actingAs($staff)->delete(route('admin.matching-showcases.destroy', $showcase))->assertRedirect(route('admin.matching-showcases.index'));
        $this->assertModelMissing($showcase);
    }

    private function staff(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo('system');

        return $user;
    }
}
