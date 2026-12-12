<?php

namespace Tests\Feature;

use App\Actions\Calcos\GenerateCalcoPackage;
use App\Actions\Calcos\RevokeCalcoPackage;
use App\Actions\Calcos\StoreCalcoMasterVersion;
use App\Http\Controllers\CalcoVerifyController;
use App\Models\CalcoModel;
use App\Models\CalcoPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\BuildsCalcoFixtures;
use Tests\TestCase;

#[CoversClass(CalcoVerifyController::class)]
class CalcoVerifyTest extends TestCase
{
    use BuildsCalcoFixtures;
    use DatabaseTransactions;

    private CalcoModel $model;

    private User $holder;

    private CalcoPackage $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCalcos();
        Storage::fake(CalcoPackage::DISK);
        $this->model = $this->printableModel(['name' => 'Calco circular']);
        $this->holder = $this->approvedUser([$this->model], ['name' => 'Ana Vallejo', 'email' => 'ana@example.com']);
        $this->package = app(GenerateCalcoPackage::class)->handle($this->holder, [$this->model->id], null);
    }

    protected function tearDown(): void
    {
        $this->tearDownCalcos();

        parent::tearDown();
    }

    public function test_a_genuine_code_shows_what_it_carried_without_identifying_the_holder(): void
    {
        $this->get(route('calcos.verify', ['code' => $this->package->code()]))
            ->assertOk()
            ->assertSee('Paquete original de Misión Mascota')
            ->assertSee('A. V., Mar del Plata')
            ->assertSee('Calco circular')
            ->assertSee($this->model->currentVersion->sha256)
            ->assertSee($this->package->sha256)
            ->assertSee('noindex', false)
            ->assertDontSee('Ana Vallejo')
            ->assertDontSee('ana@example.com');
    }

    public function test_codes_are_read_the_way_people_type_them(): void
    {
        $this->get(route('calcos.verify', ['code' => 'misionmascotacalco '.$this->package->id]))->assertOk();
        $this->get(route('calcos.verify.lookup', ['codigo' => ' '.$this->package->code()]))
            ->assertRedirect(route('calcos.verify', ['code' => $this->package->code()]));
        $this->get(route('calcos.verify.lookup'))->assertOk()->assertSee('MisionMascotaCalco-123');
    }

    public function test_an_unknown_code_is_a_404_that_says_so(): void
    {
        $this->get(route('calcos.verify', ['code' => 'MisionMascotaCalco-999999']))
            ->assertNotFound()
            ->assertSee('No encontramos el código');
        $this->get(route('calcos.verify', ['code' => 'cualquier-cosa']))->assertNotFound();
    }

    public function test_an_expired_download_still_verifies_as_genuine(): void
    {
        $this->travel(10)->days();

        $this->get(route('calcos.verify', ['code' => $this->package->code()]))
            ->assertSee('Paquete original de Misión Mascota')
            ->assertSee('La descarga venció el');
    }

    public function test_a_revoked_package_says_not_to_print_it(): void
    {
        app(RevokeCalcoPackage::class)->handle($this->package, User::factory()->create(), 'Revendido');

        $this->get(route('calcos.verify', ['code' => $this->package->code()]))
            ->assertOk()
            ->assertSee('Paquete revocado')
            ->assertDontSee('Paquete original de Misión Mascota')
            ->assertDontSee('Revendido');
    }

    public function test_a_package_of_an_older_master_points_to_the_current_one(): void
    {
        app(StoreCalcoMasterVersion::class)->handle($this->model, $this->calcoPng(1563, 1563, color: 0x222222));

        $this->get(route('calcos.verify', ['code' => $this->package->code()]))
            ->assertSee('Versión anterior · la vigente es v2');
    }
}
