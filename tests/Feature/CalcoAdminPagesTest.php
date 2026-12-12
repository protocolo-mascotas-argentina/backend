<?php

namespace Tests\Feature;

use App\Actions\Calcos\GenerateCalcoPackage;
use App\Actions\Calcos\RevokeCalcoPackage;
use App\Enums\DashboardPersona;
use App\Http\Controllers\Admin\CalcoModelsAdminController;
use App\Http\Controllers\Admin\CalcoPackagesAdminController;
use App\Http\Controllers\Admin\CalcoSummaryAdminController;
use App\Http\Requests\Admin\SaveCalcoModelRequest;
use App\Models\CalcoAccessRequest;
use App\Models\CalcoModel;
use App\Models\CalcoPackage;
use App\Models\User;
use App\Services\Dashboard\DashboardMenu;
use App\Settings\CalcoSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\BuildsCalcoFixtures;
use Tests\TestCase;

#[CoversClass(CalcoModelsAdminController::class)]
#[CoversClass(CalcoPackagesAdminController::class)]
#[CoversClass(CalcoSummaryAdminController::class)]
#[CoversClass(SaveCalcoModelRequest::class)]
class CalcoAdminPagesTest extends TestCase
{
    use BuildsCalcoFixtures;
    use DatabaseTransactions;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCalcos();
        Storage::fake(CalcoPackage::DISK);
        Permission::findOrCreate('manage calco downloads');
        Permission::findOrCreate('system');
        $this->staff = User::factory()->create();
        $this->staff->givePermissionTo('manage calco downloads');
    }

    protected function tearDown(): void
    {
        $this->tearDownCalcos();

        parent::tearDown();
    }

    public function test_every_tab_needs_the_permission(): void
    {
        $model = CalcoModel::factory()->create();
        $outsider = User::factory()->create();

        foreach ([route('admin.calcos.summary'), route('admin.calcos.packages.index'), route('admin.calcos.models.index'), route('admin.calcos.models.edit', $model)] as $url) {
            $this->actingAs($outsider)->get($url)->assertForbidden();
            $this->actingAs($this->staff)->get($url)->assertOk()->assertSee('Solicitudes')->assertSee('Paquetes');
        }

        $this->actingAs($this->staff)->get(route('admin.calcos.index'))->assertRedirect('/admin/calcos/solicitudes');
    }

    public function test_packages_are_filtered_by_state_and_found_by_code_or_email(): void
    {
        $model = $this->printableModel();
        $holder = $this->approvedUser([$model], ['email' => 'imprenta@example.com']);
        $live = app(GenerateCalcoPackage::class)->handle($holder, [$model->id], null);
        $revoked = app(GenerateCalcoPackage::class)->handle($holder, [$model->id], null);
        app(RevokeCalcoPackage::class)->handle($revoked, $this->staff, 'Reventa');
        $live->hits()->create(['user_id' => $holder->id, 'ip' => '10.0.0.7', 'user_agent' => 'Firefox']);

        $this->actingAs($this->staff)->get(route('admin.calcos.packages.index'))
            ->assertSee($live->code())->assertDontSee($revoked->code())
            ->assertSee('10.0.0.7')
            ->assertSee(route('admin.calcos.packages.revoke', $live), false);
        $this->actingAs($this->staff)->get(route('admin.calcos.packages.index', ['estado' => 'revocados']))
            ->assertSee($revoked->code())->assertSee('Reventa')->assertDontSee($live->code());
        $this->actingAs($this->staff)->get(route('admin.calcos.packages.index', ['estado' => 'todos', 'q' => $live->code()]))
            ->assertSee($live->code())->assertDontSee($revoked->code());
        $this->actingAs($this->staff)->get(route('admin.calcos.packages.index', ['estado' => 'todos', 'q' => 'imprenta@']))
            ->assertSee($live->code())->assertSee($revoked->code());
    }

    public function test_staff_create_a_model_and_a_rounded_rectangle_needs_its_radius(): void
    {
        $this->actingAs($this->staff)->post(route('admin.calcos.models.store'), $this->modelPayload(['shape' => 'rounded_rectangle', 'corner_radius_mm' => '']))
            ->assertSessionHasErrors(['corner_radius_mm' => 'Indicá el radio de las esquinas.']);

        $this->actingAs($this->staff)->post(route('admin.calcos.models.store'), $this->modelPayload(['corner_radius_mm' => '4']))
            ->assertRedirect();

        $model = CalcoModel::query()->where('slug', 'rect-150')->sole();
        $this->assertSame(150.0, $model->width_mm);
        $this->assertNull($model->corner_radius_mm, 'A plain rectangle drops the radius.');
        $this->assertFalse($model->isPublished());
    }

    public function test_uploading_a_master_adds_a_version_and_says_whether_it_can_be_published(): void
    {
        $model = CalcoModel::factory()->create();

        $this->actingAs($this->staff)->post(route('admin.calcos.models.upload', $model), ['master' => $this->upload(1000, 1000)])
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'hacen falta al menos 1271 × 1271 px'));
        $this->actingAs($this->staff)->post(route('admin.calcos.models.publish', $model))->assertSessionHas('error');
        $this->assertFalse($model->refresh()->isPublished());

        $good = $this->upload(1563, 1563);
        $this->actingAs($this->staff)->post(route('admin.calcos.models.upload', $model), ['master' => $good])
            ->assertSessionHas('success', 'Maestro v2 guardado. Los paquetes nuevos usan esta versión.');
        $this->assertSame($this->staff->id, $model->currentVersion()->first()->uploaded_by);

        $this->actingAs($this->staff)->post(route('admin.calcos.models.upload', $model), ['master' => new UploadedFile($good->getRealPath(), 'calco.png', 'image/png', null, true)])
            ->assertSessionHas('status', 'Ese archivo ya es la versión vigente (v2).');

        $this->actingAs($this->staff)->post(route('admin.calcos.models.upload', $model), ['master' => UploadedFile::fake()->image('calco.jpg', 1600, 1600)])
            ->assertSessionHasErrors(['master' => 'El maestro tiene que ser un PNG.']);

        $this->actingAs($this->staff)->post(route('admin.calcos.models.publish', $model))->assertSessionHas('success');
        $this->assertTrue($model->refresh()->isPublished());
        $this->assertSame(2, $model->versions()->count());
    }

    public function test_new_measures_the_master_no_longer_meets_take_the_model_off_the_page(): void
    {
        $model = $this->printableModel(['slug' => 'circular-101']);

        $this->actingAs($this->staff)->put(route('admin.calcos.models.update', $model), $this->modelPayload([
            'slug' => 'circular-101', 'shape' => 'circle', 'width_mm' => '200', 'height_mm' => '200',
        ]))->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'lo sacamos de la página pública'));

        $this->assertFalse($model->refresh()->isPublished());

        $this->actingAs($this->staff)->delete(route('admin.calcos.models.unpublish', $model))->assertSessionHas('success');
    }

    public function test_the_summary_counts_and_only_system_staff_change_the_limits(): void
    {
        $model = $this->printableModel();
        CalcoAccessRequest::factory()->approved()->forModels([$model])->create(['province' => 'Córdoba', 'quantity' => 40]);
        CalcoAccessRequest::factory()->approved()->forModels([$model])->create(['province' => 'Córdoba', 'quantity' => 10]);
        CalcoAccessRequest::factory()->forModels([$model])->create();

        $this->actingAs($this->staff)->get(route('admin.calcos.summary'))
            ->assertOk()
            ->assertSee('Córdoba')
            ->assertSee('50')
            ->assertDontSee('Guardar límites');
        $this->actingAs($this->staff)->put(route('admin.calcos.summary.settings'), ['approval_days' => 30, 'package_days' => 3, 'monthly_packages' => 5])
            ->assertForbidden();

        $this->staff->givePermissionTo('system');
        $this->actingAs($this->staff)->get(route('admin.calcos.summary'))->assertSee('Guardar límites');
        $this->actingAs($this->staff)->put(route('admin.calcos.summary.settings'), ['approval_days' => 30, 'package_days' => 3, 'monthly_packages' => 5])
            ->assertSessionHas('success');

        $settings = app(CalcoSettings::class)->refresh();
        $this->assertSame([30, 3, 5], [$settings->approvalDays, $settings->packageDays, $settings->monthlyPackages]);
    }

    public function test_the_dashboard_menu_links_the_section_only_for_permission_holders(): void
    {
        $menu = app(DashboardMenu::class);
        $urlsFor = fn (User $user): array => collect($menu->for(DashboardPersona::Root, $user))->flatMap(fn (array $section): array => array_column($section['items'], 'url'))->all();

        $this->assertContains(route('admin.calcos.requests.index'), $urlsFor($this->staff));
        $this->assertNotContains(route('admin.calcos.requests.index'), $urlsFor(User::factory()->create()));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function modelPayload(array $overrides = []): array
    {
        return [
            'slug' => 'rect-150',
            'name' => 'Calco rectangular',
            'description' => 'Para autos.',
            'shape' => 'rectangle',
            'width_mm' => '150',
            'height_mm' => '50',
            'corner_radius_mm' => '',
            'bleed_mm' => '3',
            'safe_zone_mm' => '3',
            'material' => 'white_vinyl',
            'adhesive' => 'removable',
            'lamination' => 'gloss',
            'cut' => 'through_cut',
            'orientation' => 'normal',
            'color_profile' => 'sRGB',
            'min_dpi' => '300',
            'notes' => '',
            'sort_order' => '2',
            ...$overrides,
        ];
    }

    private function upload(int $width, int $height): UploadedFile
    {
        return new UploadedFile($this->calcoPng($width, $height, color: random_int(0, 0xFFFFFF)), 'calco.png', 'image/png', null, true);
    }
}
