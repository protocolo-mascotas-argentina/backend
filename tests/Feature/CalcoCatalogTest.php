<?php

namespace Tests\Feature;

use App\Actions\Calcos\StoreCalcoMasterVersion;
use App\Console\Commands\ImportCalcoMaster;
use App\Enums\CalcoShape;
use App\Models\CalcoModel;
use App\Models\CalcoModelVersion;
use App\Services\Calcos\DieCutSvg;
use Database\Seeders\CalcoModelsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CalcoModel::class)]
#[CoversClass(StoreCalcoMasterVersion::class)]
#[CoversClass(ImportCalcoMaster::class)]
#[CoversClass(DieCutSvg::class)]
class CalcoCatalogTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(CalcoModelVersion::DISK);
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function test_importing_a_master_stores_it_byte_for_byte_with_its_hash_and_cut_line(): void
    {
        $model = CalcoModel::factory()->create(['slug' => 'circular-101']);
        $png = $this->png(1563, 1563);

        $this->artisan('app:import-calco-master', ['path' => $png, '--model' => 'circular-101'])
            ->expectsOutputToContain('369 dpi efectivos')
            ->assertSuccessful();

        $version = $model->versions()->sole();
        $disk = Storage::disk(CalcoModelVersion::DISK);

        $this->assertSame(1, $version->number);
        $this->assertSame(1563, $version->width_px);
        $this->assertSame(1563, $version->height_px);
        $this->assertSame(hash_file('sha256', $png), $version->sha256);
        $this->assertSame(file_get_contents($png), $disk->get($version->path));
        $this->assertSame('calcos/'.$model->id.'/v1/circular-101-v1.png', $version->path);
        $this->assertNotNull($version->die_cut_path);
        $this->assertSame(hash('sha256', (string) $disk->get($version->die_cut_path)), $version->die_cut_sha256);
    }

    public function test_the_same_file_twice_keeps_one_version_and_a_new_file_becomes_the_next(): void
    {
        $model = CalcoModel::factory()->create();
        $first = $this->png(1563, 1563, color: 0x555555);
        $second = $this->png(1563, 1563, color: 0x333333);
        $store = app(StoreCalcoMasterVersion::class);

        $v1 = $store->handle($model, $first);
        $again = $store->handle($model, $first);
        $v2 = $store->handle($model, $second);

        $this->assertTrue($again->is($v1));
        $this->assertSame(2, $v2->number);
        $this->assertSame(2, $model->versions()->count());
        $this->assertTrue($model->currentVersion->is($v2));
        Storage::disk(CalcoModelVersion::DISK)->assertExists($v1->path);
    }

    public function test_only_png_masters_are_accepted(): void
    {
        $model = CalcoModel::factory()->create();
        $jpeg = $this->temporaryFile();
        $image = imagecreatetruecolor(1563, 1563);
        imagejpeg($image, $jpeg);

        try {
            app(StoreCalcoMasterVersion::class)->handle($model, $jpeg);
            $this->fail('A JPEG master was accepted.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $model->versions()->count());
        }

        $this->artisan('app:import-calco-master', ['path' => $jpeg, '--model' => $model->slug])->assertFailed();
        $this->artisan('app:import-calco-master', ['path' => '/nope.png', '--model' => $model->slug])->assertFailed();
    }

    public function test_an_unknown_model_slug_fails(): void
    {
        $this->artisan('app:import-calco-master', ['path' => $this->png(10, 10), '--model' => 'nope'])->assertFailed();
    }

    public function test_required_pixels_cover_the_cut_line_plus_bleed(): void
    {
        $model = CalcoModel::factory()->make();

        $this->assertEqualsWithDelta(107.6, $model->canvasWidthMm(), 0.001);
        $this->assertSame(1271, $model->requiredWidthPx());
        $this->assertSame(1271, $model->requiredHeightPx());
        $this->assertSame(369, $model->effectiveDpi(1563, 1563));
        $this->assertSame(236, $model->effectiveDpi(1000, 1000));
    }

    public function test_a_model_without_a_master_cannot_be_published(): void
    {
        $model = CalcoModel::factory()->create();

        $this->assertSame('Todavía no se cargó el archivo maestro.', $model->printabilityIssue());
        $this->expectException(DomainException::class);

        $model->publish();
    }

    public function test_a_low_resolution_master_blocks_publishing_and_says_what_is_missing(): void
    {
        $model = CalcoModel::factory()->create();
        app(StoreCalcoMasterVersion::class)->handle($model, $this->png(1000, 1000));

        $this->artisan('app:import-calco-master', ['path' => $this->png(1000, 1000, color: 0x111111), '--model' => $model->slug, '--publish' => true])
            ->expectsOutputToContain('hacen falta al menos 1271 × 1271 px')
            ->assertFailed();

        $this->assertFalse($model->refresh()->isPublished());
    }

    public function test_a_master_with_other_proportions_blocks_publishing(): void
    {
        $model = CalcoModel::factory()->create();
        app(StoreCalcoMasterVersion::class)->handle($model, $this->png(2000, 1500));

        $this->assertStringContainsString('proporciones', (string) $model->printabilityIssue());
    }

    public function test_a_master_at_print_resolution_publishes(): void
    {
        $model = CalcoModel::factory()->create();

        $this->artisan('app:import-calco-master', ['path' => $this->png(1563, 1563), '--model' => $model->slug, '--publish' => true])
            ->assertSuccessful();

        $this->assertTrue($model->refresh()->isPublished());
        $this->assertSame([$model->id], CalcoModel::query()->published()->pluck('id')->all());
    }

    public function test_the_cut_line_of_a_circle_sits_on_the_trim_inside_the_bleed_canvas(): void
    {
        $svg = (string) app(DieCutSvg::class)->build(CalcoModel::factory()->make());

        $this->assertStringContainsString('width="107.6mm" height="107.6mm" viewBox="0 0 107.6 107.6"', $svg);
        $this->assertStringContainsString('<circle cx="53.8" cy="53.8" r="50.8"/>', $svg);
        $this->assertStringContainsString('id="CutContour"', $svg);
        $this->assertNotFalse(simplexml_load_string($svg));
    }

    public function test_the_cut_line_of_a_rounded_rectangle_keeps_its_corner_radius(): void
    {
        $svg = (string) app(DieCutSvg::class)->build(CalcoModel::factory()->roundedRectangle(150, 50, 5)->make());

        $this->assertStringContainsString('width="156mm" height="56mm"', $svg);
        $this->assertStringContainsString('<rect x="3" y="3" width="150" height="50" rx="5"/>', $svg);
    }

    public function test_a_custom_contour_gets_no_generated_cut_line(): void
    {
        $model = CalcoModel::factory()->create(['shape' => CalcoShape::Contour]);

        $version = app(StoreCalcoMasterVersion::class)->handle($model, $this->png(1563, 1563));

        $this->assertNull($version->die_cut_path);
        $this->assertNull($version->die_cut_sha256);
    }

    public function test_the_seeder_describes_the_circular_calco_and_can_run_again(): void
    {
        $this->seed(CalcoModelsSeeder::class);
        $this->seed(CalcoModelsSeeder::class);

        $model = CalcoModel::query()->where('slug', 'circular-101')->sole();

        $this->assertSame(CalcoShape::Circle, $model->shape);
        $this->assertSame(101.6, $model->width_mm);
        $this->assertFalse($model->isPublished());
    }

    private function png(int $width, int $height, int $color = 0x555555): string
    {
        $path = $this->temporaryFile();
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, $color);
        imagepng($image, $path);

        return $path;
    }

    private function temporaryFile(): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'calco');
        $this->temporaryFiles[] = $path;

        return $path;
    }
}
