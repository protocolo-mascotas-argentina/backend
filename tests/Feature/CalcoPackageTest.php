<?php

namespace Tests\Feature;

use App\Actions\Calcos\GenerateCalcoPackage;
use App\Actions\Calcos\RevokeCalcoPackage;
use App\Console\Commands\PurgeCalcoPackages;
use App\Http\Controllers\Admin\CalcoPackagesAdminController;
use App\Http\Controllers\Store\CalcoPackageController;
use App\Models\CalcoAccessBlock;
use App\Models\CalcoModel;
use App\Models\CalcoPackage;
use App\Models\User;
use App\Services\Calcos\CalcoAccessReview;
use App\Services\Calcos\CalcoPackageBuilder;
use App\Settings\CalcoSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\BuildsCalcoFixtures;
use Tests\TestCase;
use ZipArchive;

#[CoversClass(GenerateCalcoPackage::class)]
#[CoversClass(CalcoPackageBuilder::class)]
#[CoversClass(CalcoPackageController::class)]
#[CoversClass(RevokeCalcoPackage::class)]
#[CoversClass(PurgeCalcoPackages::class)]
#[CoversClass(CalcoPackagesAdminController::class)]
#[CoversClass(CalcoPackage::class)]
class CalcoPackageTest extends TestCase
{
    use BuildsCalcoFixtures;
    use DatabaseTransactions;

    private CalcoModel $model;

    /** @var array<int, string> */
    private array $extracted = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCalcos();
        Storage::fake(CalcoPackage::DISK);
        $this->model = $this->printableModel(['slug' => 'circular-101', 'name' => 'Calco circular']);
    }

    protected function tearDown(): void
    {
        $this->tearDownCalcos();
        foreach ($this->extracted as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function test_an_approved_person_generates_a_traceable_package_of_untouched_masters(): void
    {
        $user = $this->approvedUser([$this->model], ['name' => 'Ana María Vallejo']);

        $this->actingAs($user)
            ->post(route('store.calcos.print.packages.store'), ['models' => [$this->model->id], 'terms' => '1'])
            ->assertRedirect(route('store.calcos.print').'#paquetes')
            ->assertSessionHas('calcos', fn (string $message): bool => str_contains($message, 'MisionMascotaCalco-'));

        $package = CalcoPackage::query()->sole();
        $this->assertSame('MisionMascotaCalco-'.$package->id, $package->code());
        $this->assertSame('A. M. V., Mar del Plata', $package->holder_label);
        $this->assertSame(CalcoPackage::TERMS_VERSION, $package->terms_version);
        $this->assertSame('127.0.0.1', $package->terms_ip);
        $this->assertTrue($package->expires_at->isSameDay(now()->addDays(7)));
        $this->assertSame([$this->model->currentVersion->id], $package->versions()->pluck('calco_model_versions.id')->all());

        $zipBytes = (string) Storage::disk(CalcoPackage::DISK)->get($package->path);
        $this->assertSame(hash('sha256', $zipBytes), $package->sha256);
        $this->assertSame(strlen($zipBytes), $package->bytes);

        $files = $this->unzip($zipBytes);
        $folder = $package->code();
        $this->assertEqualsCanonicalizing([
            "{$folder}/circular-101-v1.png",
            "{$folder}/circular-101-v1-troquel.svg",
            "{$folder}/instrucciones-imprenta.pdf",
            "{$folder}/LEEME.txt",
            "{$folder}/SHA256SUMS.txt",
        ], array_keys($files));
        $this->assertSame(Storage::disk('media-private')->get($this->model->currentVersion->path), $files["{$folder}/circular-101-v1.png"]);
        $this->assertStringStartsWith('%PDF', $files["{$folder}/instrucciones-imprenta.pdf"]);
        $this->assertStringContainsString($package->verifyUrl(), $files["{$folder}/LEEME.txt"]);

        foreach (array_filter(explode("\n", $files["{$folder}/SHA256SUMS.txt"])) as $line) {
            [$hash, $name] = explode('  ', $line);
            $this->assertSame($hash, hash('sha256', $files["{$folder}/{$name}"]), $name);
        }
        $this->assertCount(4, array_filter(explode("\n", $files["{$folder}/SHA256SUMS.txt"])));

        $this->assertDatabaseHas('activity_log', ['subject_type' => CalcoPackage::class, 'subject_id' => $package->id]);
    }

    public function test_terms_must_be_accepted_and_only_approved_models_fit(): void
    {
        $other = $this->printableModel();
        $user = $this->approvedUser([$this->model]);

        $this->actingAs($user)->post(route('store.calcos.print.packages.store'), ['models' => [$this->model->id]])
            ->assertSessionHasErrors(['terms' => 'Para generar el paquete tenés que aceptar las condiciones de uso.']);
        $this->actingAs($user)->post(route('store.calcos.print.packages.store'), ['models' => [$other->id], 'terms' => '1'])
            ->assertSessionHasErrors(['models.0' => 'Solo podés incluir modelos con acceso aprobado.']);
        $this->actingAs(User::factory()->create())->post(route('store.calcos.print.packages.store'), ['models' => [$this->model->id], 'terms' => '1'])
            ->assertSessionHasErrors('models.0');

        $this->assertSame(0, CalcoPackage::query()->count());
    }

    public function test_the_monthly_cap_counts_every_package_and_resets_next_month(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(2));
        $settings = app(CalcoSettings::class);
        $settings->monthlyPackages = 2;
        $settings->save();
        $user = $this->approvedUser([$this->model]);
        $generate = app(GenerateCalcoPackage::class);

        $first = $generate->handle($user, [$this->model->id], null);
        app(RevokeCalcoPackage::class)->handle($first, $user, 'Prueba');
        $generate->handle($user, [$this->model->id], null);

        $this->actingAs($user)->post(route('store.calcos.print.packages.store'), ['models' => [$this->model->id], 'terms' => '1'])
            ->assertSessionHas('calcos', 'Ya generaste 2 paquetes este mes. Vas a poder generar otro el mes que viene.');
        $this->assertSame(2, CalcoPackage::query()->count());

        $this->travelTo(now()->addMonth()->startOfMonth());

        $generate->handle($user, [$this->model->id], null);
        $this->assertSame(3, CalcoPackage::query()->count());
    }

    public function test_only_the_holder_downloads_while_the_window_is_open_and_every_download_is_logged(): void
    {
        $user = $this->approvedUser([$this->model]);
        $package = app(GenerateCalcoPackage::class)->handle($user, [$this->model->id], null);

        $response = $this->actingAs($user)->withHeader('User-Agent', 'Imprenta/1.0')
            ->get(route('store.calcos.print.packages.download', $package))
            ->assertOk()
            ->assertDownload($package->filename());
        $this->assertSame($package->sha256, hash('sha256', (string) $response->streamedContent()));
        $this->assertDatabaseHas('calco_download_hits', ['calco_package_id' => $package->id, 'user_id' => $user->id, 'user_agent' => 'Imprenta/1.0']);

        $this->actingAs(User::factory()->create())->get(route('store.calcos.print.packages.download', $package))->assertForbidden();
        $this->get(route('store.calcos.print.packages.download', $package));

        $this->travel(8)->days();
        $this->actingAs($user)->get(route('store.calcos.print.packages.download', $package))
            ->assertRedirect(route('store.calcos.print').'#paquetes');

        $this->assertSame(1, $package->hits()->count());
    }

    public function test_a_blocked_holder_cannot_download_even_inside_the_window(): void
    {
        $user = $this->approvedUser([$this->model]);
        $package = app(GenerateCalcoPackage::class)->handle($user, [$this->model->id], null);
        CalcoAccessBlock::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('store.calcos.print.packages.download', $package))->assertForbidden();
    }

    public function test_purging_deletes_expired_files_and_keeps_the_record(): void
    {
        $user = $this->approvedUser([$this->model]);
        $expired = app(GenerateCalcoPackage::class)->handle($user, [$this->model->id], null);
        $this->travel(5)->days();
        $fresh = app(GenerateCalcoPackage::class)->handle($user, [$this->model->id], null);
        $this->travel(3)->days();

        $this->artisan('app:purge-calco-packages', ['--dry-run' => true])->expectsOutputToContain($expired->code())->assertSuccessful();
        Storage::disk(CalcoPackage::DISK)->assertExists($expired->path);

        $this->artisan('app:purge-calco-packages')->assertSuccessful();

        Storage::disk(CalcoPackage::DISK)->assertMissing($expired->path);
        Storage::disk(CalcoPackage::DISK)->assertExists($fresh->path);
        $this->assertNotNull($expired->refresh()->purged_at);
        $this->assertNull($fresh->refresh()->purged_at);
        $this->assertSame(2, CalcoPackage::query()->count());
    }

    public function test_staff_revoke_a_package_and_may_block_the_holder(): void
    {
        Permission::findOrCreate('manage calco downloads');
        $staff = User::factory()->create();
        $staff->givePermissionTo('manage calco downloads');
        $user = $this->approvedUser([$this->model]);
        $package = app(GenerateCalcoPackage::class)->handle($user, [$this->model->id], null);
        $other = app(GenerateCalcoPackage::class)->handle($user, [$this->model->id], null);

        $this->actingAs($user)->post(route('admin.calcos.packages.revoke', $package), ['reason' => 'Revendido'])->assertForbidden();

        $this->actingAs($staff)->post(route('admin.calcos.packages.revoke', $package), ['reason' => 'Calcos revendidas', 'block' => '1'])
            ->assertSessionHas('success');

        $package->refresh();
        $this->assertNotNull($package->revoked_at);
        $this->assertSame('Calcos revendidas', $package->revoke_reason);
        Storage::disk(CalcoPackage::DISK)->assertMissing($package->path);
        $this->assertTrue($user->calcoAccessBlock()->exists());
        $this->assertNotNull($other->refresh()->revoked_at, 'Blocking revokes the rest of their packages too.');
    }

    public function test_blocking_from_the_requests_queue_revokes_live_packages(): void
    {
        $staff = User::factory()->create();
        $user = $this->approvedUser([$this->model]);
        $package = app(GenerateCalcoPackage::class)->handle($user, [$this->model->id], null);

        app(CalcoAccessReview::class)->block($user, $staff, 'Abuso');

        $this->assertSame('Cuenta bloqueada: Abuso', $package->refresh()->revoke_reason);
    }

    public function test_the_page_lists_the_holders_packages_with_what_is_left_this_month(): void
    {
        $user = $this->approvedUser([$this->model]);
        $package = app(GenerateCalcoPackage::class)->handle($user, [$this->model->id], null);

        $this->actingAs($user)->get(route('store.calcos.print'))
            ->assertOk()
            ->assertSee('Generar mi paquete de archivos')
            ->assertSee($package->code())
            ->assertSee('Calco circular v1')
            ->assertSee(route('store.calcos.print.packages.download', $package), false)
            ->assertSee('Te quedan 2 este mes');
    }

    /**
     * @return array<string, string>
     */
    private function unzip(string $bytes): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'calco-zip');
        $this->extracted[] = $path;
        file_put_contents($path, $bytes);

        $zip = new ZipArchive;
        $zip->open($path);
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            $files[$name] = (string) $zip->getFromIndex($i);
        }
        $zip->close();

        return $files;
    }
}
