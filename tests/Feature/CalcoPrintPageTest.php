<?php

namespace Tests\Feature;

use App\Actions\Calcos\StoreCalcoMasterVersion;
use App\Http\Controllers\Store\CalcoPrintController;
use App\Models\CalcoModel;
use App\Models\User;
use App\Services\Calcos\CalcoAccess;
use App\Services\Calcos\CalcoPreview;
use App\Settings\IntakeSettings;
use App\View\Components\Calcos\Blueprint;
use App\View\Components\Calcos\FinishSwatches;
use App\View\Components\Store\CalcosOffer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\BuildsCalcoFixtures;
use Tests\TestCase;

#[CoversClass(CalcoPrintController::class)]
#[CoversClass(CalcoAccess::class)]
#[CoversClass(CalcoPreview::class)]
#[CoversClass(Blueprint::class)]
#[CoversClass(FinishSwatches::class)]
#[CoversClass(CalcosOffer::class)]
class CalcoPrintPageTest extends TestCase
{
    use BuildsCalcoFixtures;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCalcos();
    }

    protected function tearDown(): void
    {
        $this->tearDownCalcos();

        parent::tearDown();
    }

    public function test_without_printable_models_the_page_says_files_are_coming(): void
    {
        CalcoModel::factory()->create(['name' => 'Calco borrador']);

        $this->get(route('store.calcos.print'))
            ->assertOk()
            ->assertSee('Estamos preparando los archivos')
            ->assertDontSee('Calco borrador');
    }

    public function test_a_printable_model_shows_its_drawing_ficha_finish_and_master_hash(): void
    {
        $model = $this->printableModel(['name' => 'Calco circular']);
        $version = $model->currentVersion;

        $this->get(route('store.calcos.print'))
            ->assertOk()
            ->assertSee('Calco circular')
            ->assertSee('Ø 101,6 mm')
            ->assertSee('107,6 mm con sangrado')
            ->assertSee('Sangrado 3 mm')
            ->assertSee('Zona segura 3 mm')
            ->assertSee('300 dpi (1271 × 1271 px)')
            ->assertSee('Laminado mate')
            ->assertSee('Medio corte sobre liner cuadrado')
            ->assertSee('Especificado')
            ->assertSee('369 dpi efectivos')
            ->assertSee($version->sha256)
            ->assertSee(e($model->previewUrl()), false)
            ->assertSee('rx="50.8" ry="50.8"', false)
            ->assertDontSee('R 0 mm');
    }

    public function test_guests_are_asked_to_log_in_and_members_see_the_request_step(): void
    {
        $this->printableModel();

        $this->get(route('store.calcos.print'))->assertSee('Iniciá sesión para solicitar los archivos');

        $this->actingAs(User::factory()->create())
            ->get(route('store.calcos.print'))
            ->assertSee('Solicitar acceso')
            ->assertDontSee('Iniciá sesión para solicitar los archivos');
    }

    public function test_accounts_without_posts_reach_the_page_past_the_intake_wall(): void
    {
        $settings = app(IntakeSettings::class);
        $settings->enabled = true;
        $settings->graceDays = 2;
        $settings->save();

        $this->actingAs(User::factory()->create(['created_at' => now()->subDays(10)]))
            ->get(route('store.calcos.print'))
            ->assertOk();
    }

    public function test_the_preview_is_a_small_webp_and_only_for_published_models(): void
    {
        $model = $this->printableModel();
        $draft = CalcoModel::factory()->create();
        app(StoreCalcoMasterVersion::class)->handle($draft, $this->calcoPng(1563, 1563));

        $response = $this->get(route('store.calcos.print.preview', $model))->assertOk();

        $this->assertSame('image/webp', $response->headers->get('Content-Type'));
        $bytes = (string) $response->streamedContent();
        $size = getimagesizefromstring($bytes);
        $this->assertSame(CalcoPreview::WIDTH_PX, $size[0]);
        $this->assertTrue($this->hasReddishPixel(imagecreatefromstring($bytes)), 'The sample carries the MUESTRA stamp.');
        $this->get(route('store.calcos.print.preview', $draft))->assertNotFound();
    }

    public function test_the_sample_url_changes_with_the_master_so_browsers_refetch_it(): void
    {
        $model = $this->printableModel();
        $before = $model->previewUrl();

        app(StoreCalcoMasterVersion::class)->handle($model, $this->calcoPng(1563, 1563, color: 0x222222));

        $this->assertNotSame($before, $model->load('currentVersion')->previewUrl());
        $this->assertStringContainsString('muestra-360', $before);
    }

    public function test_the_sample_is_built_once_and_reused(): void
    {
        $model = $this->printableModel();

        $first = app(CalcoPreview::class)->path($model->currentVersion);
        $this->assertSame($first, app(CalcoPreview::class)->path($model->currentVersion));
        $this->assertStringEndsWith('muestra-360-suave.webp', $first);
    }

    public function test_a_rounded_rectangle_is_drawn_with_both_dimensions_and_its_radius(): void
    {
        $blueprint = new Blueprint(CalcoModel::factory()->roundedRectangle(150, 50, 5)->make(['id' => 9]));

        $this->assertTrue($blueprint->hasHeightDimension);
        $this->assertSame('150 mm', $blueprint->widthDimension['label']);
        $this->assertSame('50 mm', $blueprint->heightDimension['label']);
        $this->assertSame('R 5 mm', $blueprint->radiusCallout['label'] ?? null);
        $this->assertSame(2.0, $blueprint->safe['rx']);
        $this->assertSame('0 0 208 108', $blueprint->viewBox);
    }

    public function test_a_circle_is_dimensioned_by_its_diameter_only(): void
    {
        $blueprint = new Blueprint(CalcoModel::factory()->make(['id' => 9]));

        $this->assertFalse($blueprint->hasHeightDimension);
        $this->assertSame('Ø 101,6 mm', $blueprint->widthDimension['label']);
        $this->assertNull($blueprint->radiusCallout);
        $this->assertCount(8, $blueprint->cropMarks);
    }

    public function test_the_packs_and_instructions_pages_point_to_the_print_files_once_there_are_some(): void
    {
        $this->get(route('store.calcos.index'))->assertDontSee('¿Preferís imprimirlas vos?');
        $this->get(route('store.calcos.instrucciones'))->assertDontSee('archivos para imprenta');

        $this->printableModel();

        $this->get(route('store.calcos.index'))->assertSee('¿Preferís imprimirlas vos?')->assertSee(route('store.calcos.print'), false);
        $this->get(route('store.calcos.instrucciones'))->assertSee('archivos para imprenta');
    }

    public function test_only_the_reunion_offer_mentions_printing_them_yourself(): void
    {
        $this->printableModel();

        $this->blade('<x-store.calcos-offer :context="$context" />', ['context' => CalcosOffer::REUNITED])->assertSee('Imprimirlas vos');
        $this->blade('<x-store.calcos-offer :context="$context" />', ['context' => CalcosOffer::LOST])->assertDontSee('Imprimirlas vos');
    }

    /**
     * The master is flat grey, so any clearly red pixel comes from the stamp.
     */
    private function hasReddishPixel(\GdImage $image): bool
    {
        for ($x = 0; $x < imagesx($image); $x += 3) {
            for ($y = 0; $y < imagesy($image); $y += 3) {
                $rgb = imagecolorat($image, $x, $y);
                if ((($rgb >> 16) & 0xFF) - (($rgb >> 8) & 0xFF) > 40) {
                    return true;
                }
            }
        }

        return false;
    }
}
