<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\ProvinceSummaryController;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Reporting\ProvinceSummaryService;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ProvinceSummaryController::class)]
#[CoversClass(ProvinceSummaryService::class)]
class ProvinceSummaryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('system');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.province-summary.index'))->assertRedirect(route('login'));
    }

    public function test_a_user_without_the_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.province-summary.index'))
            ->assertForbidden();
    }

    public function test_it_summarises_counts_dates_and_statuses_per_province(): void
    {
        $this->lost('Córdoba', PostStatus::ACTIVE, '2026-01-10');
        $this->lost('Córdoba', PostStatus::REUNITED, '2026-03-05');
        $this->found('Córdoba', PostStatus::EXPIRED, '2026-02-01');
        $this->seen('Mendoza', PostStatus::DECEASED, '2026-04-20');

        $response = $this->actingAs($this->admin())->get(route('admin.province-summary.index'));

        $response->assertOk()->assertSee('Córdoba')->assertSee('Mendoza');

        $cordoba = $response->viewData('summary')->firstWhere('province', 'Córdoba');
        $this->assertSame(3, $cordoba['total']);
        $this->assertSame(1, $cordoba['active']);
        $this->assertSame(1, $cordoba['reunited']);
        $this->assertSame(1, $cordoba['other']);
        $this->assertSame('2026-01-10', $cordoba['first_reported_at']->toDateString());
        $this->assertSame('2026-03-05', $cordoba['latest_reported_at']->toDateString());

        $totals = $response->viewData('totals');
        $this->assertSame(4, $totals['total']);
        $this->assertSame(2, $totals['provinces']);
        $this->assertSame(2, $totals['other']);
        $this->assertSame('Córdoba', $response->viewData('summary')->first()['province']);
    }

    public function test_each_province_is_broken_down_by_post_type(): void
    {
        $this->lost('Córdoba', PostStatus::ACTIVE, '2026-01-10');
        $this->lost('Córdoba', PostStatus::REUNITED, '2026-03-05');
        $this->seen('Córdoba', PostStatus::ACTIVE, '2026-02-15');
        $this->found('Córdoba', PostStatus::EXPIRED, '2026-02-01');

        $cordoba = $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index'))
            ->viewData('summary')
            ->firstWhere('province', 'Córdoba');

        $this->assertSame(['lost', 'found', 'seen'], array_keys($cordoba['by_type']));
        $this->assertSame(4, $cordoba['total']);

        $lost = $cordoba['by_type']['lost'];
        $this->assertSame([2, 1, 1, 0], [$lost['total'], $lost['active'], $lost['reunited'], $lost['other']]);
        $this->assertSame('2026-01-10', $lost['first_reported_at']->toDateString());
        $this->assertSame('2026-03-05', $lost['latest_reported_at']->toDateString());

        $this->assertSame(1, $cordoba['by_type']['found']['other']);
        $this->assertSame(1, $cordoba['by_type']['seen']['active']);
    }

    public function test_totals_add_up_each_post_type_across_provinces(): void
    {
        $this->lost('Córdoba', PostStatus::ACTIVE, '2026-01-10');
        $this->lost('Mendoza', PostStatus::REUNITED, '2026-02-10');
        $this->found('Mendoza', PostStatus::ACTIVE, '2026-03-10');

        $response = $this->actingAs($this->admin())->get(route('admin.province-summary.index'));

        $totals = $response->viewData('totals');
        $this->assertSame(['lost', 'found'], array_keys($totals['by_type']));
        $this->assertSame(2, $totals['by_type']['lost']['total']);
        $this->assertSame(1, $totals['by_type']['lost']['reunited']);
        $this->assertSame('2026-01-10', $totals['by_type']['lost']['first_reported_at']->toDateString());
        $this->assertSame(1, $totals['by_type']['found']['total']);
        $this->assertSame(3, $totals['total']);

        $response->assertSeeInOrder(['Mendoza', 'Perdidos', 'Encontrados', 'Córdoba', 'Perdidos', 'Total perdidos', 'Total encontrados', 'Total']);
    }

    public function test_a_single_type_shows_no_breakdown_rows(): void
    {
        $this->found('Mendoza', PostStatus::ACTIVE, '2026-03-10');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index', ['tipo' => 'found']));

        $this->assertSame(['found'], array_keys($response->viewData('totals')['by_type']));
        $response->assertSee('Total encontrados')
            ->assertDontSee('class="province-summary-type', false)
            ->assertDontSee('Cada mascota cuenta una sola vez');
    }

    public function test_a_pet_with_several_posts_counts_once_by_its_lost_post(): void
    {
        $lost = $this->lost('Córdoba', PostStatus::REUNITED, '2026-01-10');
        FoundPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $lost->petable_id,
            'location_id' => Location::factory()->create(['state' => 'Santa Fe'])->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $summary = $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index'))
            ->viewData('summary');

        $this->assertSame(['Córdoba'], $summary->pluck('province')->all());
        $this->assertSame(1, $summary->first()['reunited']);
    }

    public function test_it_filters_by_post_type(): void
    {
        $this->lost('Córdoba', PostStatus::ACTIVE, '2026-01-10');
        $this->found('Mendoza', PostStatus::ACTIVE, '2026-01-11');

        $summary = $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index', ['tipo' => 'found']))
            ->viewData('summary');

        $this->assertSame(['Mendoza'], $summary->pluck('province')->all());
    }

    public function test_posts_without_province_are_grouped_and_listable(): void
    {
        $lost = $this->lost('  ', PostStatus::ACTIVE, '2026-01-10');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index', ['provincia' => ProvinceSummaryService::UNKNOWN_PROVINCE]));

        $row = $response->viewData('summary')->first();
        $this->assertNull($row['province']);
        $this->assertSame(ProvinceSummaryService::UNKNOWN_PROVINCE, $row['key']);
        $this->assertSame([$lost->petable_id], $response->viewData('pets')->pluck('pet_id')->map(fn ($id): int => (int) $id)->all());
        $response->assertSee('Sin provincia');
    }

    public function test_it_lists_the_mmns_of_the_selected_province_newest_first(): void
    {
        $older = $this->lost('Córdoba', PostStatus::ACTIVE, '2026-01-10');
        $newer = $this->found('Córdoba', PostStatus::REUNITED, '2026-02-10');
        $this->lost('Mendoza', PostStatus::ACTIVE, '2026-03-10');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index', ['provincia' => 'Córdoba']));

        $pets = $response->viewData('pets');
        $this->assertSame(
            ['MMN '.$newer->petable_id, 'MMN '.$older->petable_id],
            $pets->pluck('reference')->all()
        );
        $this->assertSame('Reunido', $pets->first()->status_label);
        $response->assertSee('MMN '.$older->petable_id);
    }

    public function test_no_listing_is_built_without_a_selected_province(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index'))
            ->assertOk()
            ->assertViewHas('pets', null);
    }

    public function test_the_printed_page_is_headed_by_the_chosen_type_and_province(): void
    {
        $this->found('Córdoba', PostStatus::ACTIVE, '2026-01-10');

        $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index', ['tipo' => 'found', 'provincia' => 'Córdoba']))
            ->assertOk()
            ->assertSeeInOrder(['province-summary-print-header', 'Encontrados · Córdoba', 'Generado el'], false);
    }

    public function test_the_printed_page_omits_the_province_when_none_is_selected(): void
    {
        $this->lost('Córdoba', PostStatus::ACTIVE, '2026-01-10');

        $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index'))
            ->assertOk()
            ->assertSeeInOrder(['province-summary-print-header', 'Todos', 'Generado el'], false)
            ->assertDontSee('Todos ·', false);
    }

    public function test_an_unknown_type_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.province-summary.index', ['tipo' => 'adopted']))
            ->assertSessionHasErrors('tipo');
    }

    private function admin(): User
    {
        return User::factory()->create()->givePermissionTo('system');
    }

    private function lost(string $province, PostStatus $status, string $reportedAt): LostPet
    {
        return LostPet::factory()->create($this->postAttributes($province, $status, $reportedAt));
    }

    private function found(string $province, PostStatus $status, string $reportedAt): FoundPet
    {
        return FoundPet::factory()->create($this->postAttributes($province, $status, $reportedAt));
    }

    private function seen(string $province, PostStatus $status, string $reportedAt): SeenPet
    {
        return SeenPet::factory()->create($this->postAttributes($province, $status, $reportedAt));
    }

    /**
     * @return array<string, mixed>
     */
    private function postAttributes(string $province, PostStatus $status, string $reportedAt): array
    {
        return [
            'location_id' => Location::factory()->create(['state' => $province])->id,
            'status' => $status->value,
            'reported_at' => $reportedAt,
        ];
    }
}
