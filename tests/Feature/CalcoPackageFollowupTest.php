<?php

namespace Tests\Feature;

use App\Actions\Calcos\GenerateCalcoPackage;
use App\Actions\Calcos\RevokeCalcoPackage;
use App\Console\Commands\SendCalcoPackageFollowups;
use App\Enums\CalcoPrintOutcome;
use App\Http\Controllers\Store\CalcoPackageFollowupController;
use App\Mail\CalcoPackageFollowup;
use App\Models\CalcoAccessBlock;
use App\Models\CalcoModel;
use App\Models\CalcoPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\BuildsCalcoFixtures;
use Tests\TestCase;

#[CoversClass(SendCalcoPackageFollowups::class)]
#[CoversClass(CalcoPackageFollowupController::class)]
#[CoversClass(CalcoPackageFollowup::class)]
class CalcoPackageFollowupTest extends TestCase
{
    use BuildsCalcoFixtures;
    use DatabaseTransactions;

    private CalcoModel $model;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCalcos();
        Storage::fake(CalcoPackage::DISK);
        Mail::fake();
        $this->model = $this->printableModel();
    }

    protected function tearDown(): void
    {
        $this->tearDownCalcos();

        parent::tearDown();
    }

    public function test_holders_of_downloaded_packages_are_asked_once_a_week_after_the_window_closes(): void
    {
        $asked = $this->downloadedPackage('asked@example.com');
        $neverDownloaded = app(GenerateCalcoPackage::class)->handle($this->approvedUser([$this->model]), [$this->model->id], null);
        $revoked = $this->downloadedPackage('revoked@example.com');
        app(RevokeCalcoPackage::class)->handle($revoked, User::factory()->create(), 'Reventa');
        $blocked = $this->downloadedPackage('blocked@example.com');
        CalcoAccessBlock::factory()->create(['user_id' => $blocked->user_id]);

        $this->travel(13)->days();
        $this->artisan('app:send-calco-package-followups')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travel(1)->days();
        $this->artisan('app:send-calco-package-followups', ['--dry-run' => true])->expectsOutputToContain('asked@example.com')->assertSuccessful();
        Mail::assertNothingSent();

        $this->artisan('app:send-calco-package-followups')->assertSuccessful();
        $this->artisan('app:send-calco-package-followups')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(CalcoPackageFollowup::class, fn (CalcoPackageFollowup $mail): bool => $mail->hasTo('asked@example.com')
            && str_contains($mail->render(), route('store.calcos.print.packages.followup', $asked)));
        $this->assertNotNull($asked->refresh()->followup_sent_at);
        $this->assertNull($neverDownloaded->refresh()->followup_sent_at);
    }

    public function test_packages_older_than_the_lookback_are_left_alone(): void
    {
        $this->downloadedPackage('old@example.com');

        $this->travel(SendCalcoPackageFollowups::LOOKBACK_DAYS + 1)->days();
        $this->artisan('app:send-calco-package-followups')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_the_holder_answers_and_can_change_the_answer(): void
    {
        $package = $this->downloadedPackage('holder@example.com');
        $holder = $package->user;

        $this->actingAs(User::factory()->create())->get(route('store.calcos.print.packages.followup', $package))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('store.calcos.print.packages.followup.store', $package), ['print_outcome' => 'printed', 'printed_quantity' => 5])->assertForbidden();

        $this->actingAs($holder)->get(route('store.calcos.print.packages.followup', $package))->assertOk()->assertSee('¿Qué pasó con tus calcos?');
        $this->actingAs($holder)->post(route('store.calcos.print.packages.followup.store', $package), ['print_outcome' => 'printed'])
            ->assertSessionHasErrors(['printed_quantity' => 'Contanos cuántas imprimiste, aunque sea aproximado.']);

        $this->actingAs($holder)->post(route('store.calcos.print.packages.followup.store', $package), [
            'print_outcome' => 'printed', 'printed_quantity' => 25, 'placed_at' => 'Veterinaria San Roque y mi auto',
        ])->assertRedirect(route('store.calcos.print').'#paquetes');

        $package->refresh();
        $this->assertSame(CalcoPrintOutcome::Printed, $package->print_outcome);
        $this->assertSame(25, $package->printed_quantity);
        $this->assertSame('Veterinaria San Roque y mi auto', $package->placed_at);
        $this->assertNotNull($package->followup_answered_at);

        $this->actingAs($holder)->post(route('store.calcos.print.packages.followup.store', $package), ['print_outcome' => 'not_yet', 'printed_quantity' => 25]);
        $this->assertSame(CalcoPrintOutcome::NotYet, $package->refresh()->print_outcome);
        $this->assertNull($package->printed_quantity);

        $this->actingAs($holder)->get(route('store.calcos.print'))->assertSee('cambiar lo que nos contaste');
    }

    private function downloadedPackage(string $email): CalcoPackage
    {
        $user = $this->approvedUser([$this->model], ['email' => $email]);
        $package = app(GenerateCalcoPackage::class)->handle($user, [$this->model->id], null);
        $package->hits()->create(['user_id' => $user->id, 'ip' => '127.0.0.1']);

        return $package;
    }
}
