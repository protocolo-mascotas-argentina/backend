<?php

namespace Tests\Feature;

use App\Enums\CalcoAccessRequestStatus;
use App\Enums\CalcoAccessState;
use App\Http\Controllers\Admin\CalcoAccessBlocksAdminController;
use App\Http\Controllers\Admin\CalcoAccessRequestsAdminController;
use App\Mail\CalcoAccessApproved;
use App\Mail\CalcoAccessRejected;
use App\Models\CalcoAccessRequest;
use App\Models\CalcoModel;
use App\Models\User;
use App\Services\Calcos\CalcoAccess;
use App\Services\Calcos\CalcoAccessReview;
use App\Settings\CalcoSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\BuildsCalcoFixtures;
use Tests\TestCase;

#[CoversClass(CalcoAccessRequestsAdminController::class)]
#[CoversClass(CalcoAccessBlocksAdminController::class)]
#[CoversClass(CalcoAccessReview::class)]
class CalcoAccessAdminTest extends TestCase
{
    use BuildsCalcoFixtures;
    use DatabaseTransactions;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCalcos();
        Mail::fake();
        Permission::findOrCreate('manage calco downloads');
        $this->staff = User::factory()->create();
        $this->staff->givePermissionTo('manage calco downloads');
    }

    protected function tearDown(): void
    {
        $this->tearDownCalcos();

        parent::tearDown();
    }

    public function test_only_staff_with_the_permission_see_the_queue(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.calcos.requests.index'))->assertForbidden();

        $model = $this->printableModel();
        CalcoAccessRequest::factory()->forModels([$model])->create(['city' => 'Bahía Blanca']);

        $this->actingAs($this->staff)->get(route('admin.calcos.requests.index'))
            ->assertOk()
            ->assertSee('Bahía Blanca')
            ->assertSee('Aprobar por 90 días');
    }

    public function test_approving_covers_the_ticked_models_for_the_configured_days_and_emails_the_person(): void
    {
        $settings = app(CalcoSettings::class);
        $settings->approvalDays = 30;
        $settings->save();
        $asked = $this->printableModel(['name' => 'Circular']);
        $extra = $this->printableModel(['name' => 'Rectangular']);
        $request = CalcoAccessRequest::factory()->forModels([$asked])->create();

        $this->actingAs($this->staff)
            ->post(route('admin.calcos.requests.approve', $request), ['models' => [$asked->id, $extra->id], 'note' => '¡Gracias!'])
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame(CalcoAccessRequestStatus::Approved, $request->status);
        $this->assertTrue($request->approved_until->isSameDay(now()->addDays(30)));
        $this->assertSame($this->staff->id, $request->reviewed_by);
        $this->assertEqualsCanonicalizing([$asked->id, $extra->id], $request->approvedModels()->pluck('calco_models.id')->all());
        $this->assertSame([$asked->id], $request->requestedModels()->pluck('calco_models.id')->all());
        $this->assertSame(CalcoAccessState::Approved, app(CalcoAccess::class)->statusFor($request->user)->state);
        Mail::assertSent(CalcoAccessApproved::class, fn (CalcoAccessApproved $mail): bool => $mail->hasTo($request->user->email)
            && str_contains($mail->render(), 'Circular, Rectangular'));
    }

    public function test_an_asked_model_left_unticked_is_not_granted(): void
    {
        $asked = $this->printableModel();
        $other = $this->printableModel();
        $request = CalcoAccessRequest::factory()->forModels([$asked, $other])->create();

        $this->actingAs($this->staff)->post(route('admin.calcos.requests.approve', $request), ['models' => [$asked->id]]);

        $this->assertSame([$asked->id], $request->approvedModels()->pluck('calco_models.id')->all());
        $this->assertSame(2, $request->requestedModels()->count());
    }

    public function test_rejecting_needs_a_reason_and_emails_it(): void
    {
        $request = CalcoAccessRequest::factory()->forModels([$this->printableModel()])->create();

        $this->actingAs($this->staff)->post(route('admin.calcos.requests.reject', $request), ['note' => ''])
            ->assertSessionHasErrors(['note' => 'Escribí el motivo: se lo enviamos por email.']);

        $this->actingAs($this->staff)->post(route('admin.calcos.requests.reject', $request), ['note' => 'No pudimos verificar el comercio.']);

        $this->assertSame(CalcoAccessRequestStatus::Rejected, $request->refresh()->status);
        Mail::assertSent(CalcoAccessRejected::class, fn (CalcoAccessRejected $mail): bool => str_contains($mail->render(), 'No pudimos verificar el comercio.'));
        $this->assertSame(CalcoAccessState::CanRequest, app(CalcoAccess::class)->statusFor($request->user)->state);
    }

    public function test_a_reviewed_request_cannot_be_reviewed_again(): void
    {
        $model = $this->printableModel();
        $request = CalcoAccessRequest::factory()->rejected()->forModels([$model])->create();

        $this->actingAs($this->staff)->post(route('admin.calcos.requests.approve', $request), ['models' => [$model->id]])
            ->assertSessionHas('error', 'Este pedido ya fue revisado.');

        $this->assertSame(CalcoAccessRequestStatus::Rejected, $request->refresh()->status);
        Mail::assertNothingSent();
    }

    public function test_only_published_models_can_be_approved(): void
    {
        $request = CalcoAccessRequest::factory()->forModels([$this->printableModel()])->create();
        $draft = CalcoModel::factory()->create();

        $this->actingAs($this->staff)->post(route('admin.calcos.requests.approve', $request), ['models' => [$draft->id]])
            ->assertSessionHasErrors('models.0');
    }

    public function test_blocking_closes_pending_requests_quietly_and_unblocking_lets_them_ask_again(): void
    {
        $request = CalcoAccessRequest::factory()->forModels([$this->printableModel()])->create();
        $user = $request->user;

        $this->actingAs($this->staff)->post(route('admin.calcos.blocks.store', $user), ['reason' => 'Revendió calcos impresas'])
            ->assertSessionHas('success');

        $this->assertSame(CalcoAccessRequestStatus::Rejected, $request->refresh()->status);
        $this->assertSame(CalcoAccessState::Blocked, app(CalcoAccess::class)->statusFor($user)->state);
        Mail::assertNothingSent();
        $this->assertDatabaseHas('activity_log', ['subject_type' => User::class, 'subject_id' => $user->id, 'description' => 'bloqueó la cuenta para los archivos de calcos']);

        $this->actingAs($this->staff)->delete(route('admin.calcos.blocks.destroy', $user));

        $this->assertSame(CalcoAccessState::CanRequest, app(CalcoAccess::class)->statusFor($user->fresh())->state);
    }
}
