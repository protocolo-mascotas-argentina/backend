<?php

namespace Tests\Feature;

use App\Enums\CalcoAccessRequestStatus;
use App\Enums\CalcoAccessState;
use App\Enums\ReputationLevel;
use App\Http\Controllers\Store\CalcoAccessRequestController;
use App\Http\Requests\StoreCalcoAccessRequestRequest;
use App\Models\CalcoAccessBlock;
use App\Models\CalcoAccessRequest;
use App\Models\CalcoModel;
use App\Models\User;
use App\Notifications\CalcoAccessRequestedTelegram;
use App\Services\Calcos\CalcoAccess;
use App\Services\Calcos\CalcoAccessReview;
use App\Settings\IntakeSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\BuildsCalcoFixtures;
use Tests\TestCase;

#[CoversClass(CalcoAccessRequestController::class)]
#[CoversClass(StoreCalcoAccessRequestRequest::class)]
#[CoversClass(CalcoAccess::class)]
#[CoversClass(CalcoAccessReview::class)]
class CalcoAccessRequestTest extends TestCase
{
    use BuildsCalcoFixtures;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCalcos();
        Notification::fake();
        config(['services.telegram-bot-api.business_chat_id' => '-100123']);
    }

    protected function tearDown(): void
    {
        $this->tearDownCalcos();

        parent::tearDown();
    }

    public function test_guests_are_sent_to_log_in_and_unverified_accounts_to_verify(): void
    {
        $this->printableModel();

        $this->get(route('store.calcos.print.request'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('store.calcos.print.request'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_sending_a_request_stores_it_logs_it_and_tells_the_team(): void
    {
        $model = $this->printableModel(['name' => 'Calco circular']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('store.calcos.print.request'))->assertOk()->assertSee('Calco circular');

        $this->actingAs($user)
            ->post(route('store.calcos.print.request.store'), $this->payload(['models' => [$model->id], 'print_shop' => '  Gráfica Sur ']))
            ->assertRedirect(route('store.calcos.print'))
            ->assertSessionHas('calcos');

        $request = CalcoAccessRequest::query()->sole();
        $this->assertSame(CalcoAccessRequestStatus::Pending, $request->status);
        $this->assertSame('Gráfica Sur', $request->print_shop);
        $this->assertSame(['veterinaria', 'auto'], $request->placements);
        $this->assertSame([$model->id], $request->requestedModels()->pluck('calco_models.id')->all());
        $this->assertSame([], $request->approvedModels()->pluck('calco_models.id')->all());
        Notification::assertSentOnDemand(CalcoAccessRequestedTelegram::class);
        $this->assertDatabaseHas('activity_log', ['subject_type' => CalcoAccessRequest::class, 'subject_id' => $request->id]);

        $this->actingAs($user)->get(route('store.calcos.print'))->assertSee('Pedido en revisión');
    }

    public function test_confirmed_collaborators_are_approved_without_review(): void
    {
        Mail::fake();
        $model = $this->printableModel();
        $user = User::factory()->create(['reputation_level' => ReputationLevel::Silver]);

        $this->actingAs($user)
            ->post(route('store.calcos.print.request.store'), $this->payload(['models' => [$model->id]]))
            ->assertRedirect(route('store.calcos.print'))
            ->assertSessionHas('calcos', fn (string $message): bool => str_contains($message, 'sin esperar la revisión'));

        $request = CalcoAccessRequest::query()->sole();
        $this->assertSame(CalcoAccessRequestStatus::Approved, $request->status);
        $this->assertSame(CalcoAccessReview::AUTO_APPROVAL_NOTE, $request->review_note);
        $this->assertSame([$model->id], $request->approvedModels()->pluck('calco_models.id')->all());
    }

    public function test_restricted_accounts_cannot_ask_for_calcos(): void
    {
        $this->printableModel();
        $user = User::factory()->create(['reputation_level' => ReputationLevel::Restricted]);

        $this->assertFalse(app(CalcoAccess::class)->canRequest($user));
        $this->assertFalse(app(CalcoAccess::class)->statusFor($user)->canRequest);
    }

    public function test_validation_explains_what_is_missing_in_spanish(): void
    {
        $this->printableModel();
        $draft = CalcoModel::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('store.calcos.print.request.store'), $this->payload(['models' => [$draft->id], 'province' => 'Narnia', 'reason' => 'corto', 'placements' => ['luna']]))
            ->assertSessionHasErrors([
                'models.0' => 'Uno de los modelos elegidos no está disponible.',
                'province' => 'Elegí una provincia de la lista.',
                'reason' => 'Contanos un poco más (al menos 20 caracteres).',
                'placements.0',
            ]);

        $this->assertSame(0, CalcoAccessRequest::query()->count());
    }

    public function test_one_request_waits_at_a_time(): void
    {
        $model = $this->printableModel();
        $user = User::factory()->create();
        CalcoAccessRequest::factory()->forModels([$model])->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('store.calcos.print.request'))->assertRedirect(route('store.calcos.print'));
        $this->actingAs($user)->post(route('store.calcos.print.request.store'), $this->payload(['models' => [$model->id]]))
            ->assertRedirect(route('store.calcos.print'));

        $this->assertSame(1, CalcoAccessRequest::query()->count());
    }

    public function test_an_approved_person_can_only_ask_for_models_they_do_not_have(): void
    {
        $circle = $this->printableModel(['name' => 'Circular']);
        $user = User::factory()->create();
        CalcoAccessRequest::factory()->approved()->forModels([$circle])->create(['user_id' => $user->id]);

        $status = app(CalcoAccess::class)->statusFor($user);
        $this->assertSame(CalcoAccessState::Approved, $status->state);
        $this->assertFalse($status->canRequest);
        $this->actingAs($user)->get(route('store.calcos.print'))->assertSee('Acceso aprobado hasta el')->assertDontSee('Pedir otros modelos');

        $this->printableModel(['name' => 'Rectangular']);

        $this->actingAs($user)->get(route('store.calcos.print'))->assertSee('Pedir otros modelos');
        $this->actingAs($user)->get(route('store.calcos.print.request'))->assertOk()->assertSee('Rectangular')->assertDontSee('>Circular<', false);
    }

    public function test_expired_access_asks_again_with_the_last_answers_filled_in(): void
    {
        $model = $this->printableModel();
        $user = User::factory()->create();
        CalcoAccessRequest::factory()->approved(days: 90)->forModels([$model])->create(['user_id' => $user->id, 'city' => 'Tandil', 'print_shop' => 'Gráfica Norte']);

        $this->travel(91)->days();

        $this->assertSame(CalcoAccessState::CanRequest, app(CalcoAccess::class)->statusFor($user)->state);
        $this->actingAs($user)->get(route('store.calcos.print.request'))
            ->assertOk()
            ->assertSee('Completamos el formulario con lo que nos contaste')
            ->assertSee('value="Tandil"', false)
            ->assertSee('value="Gráfica Norte"', false);
    }

    public function test_a_blocked_account_cannot_ask_and_is_told_so_without_detail(): void
    {
        $model = $this->printableModel();
        $user = User::factory()->create();
        CalcoAccessBlock::factory()->create(['user_id' => $user->id, 'reason' => 'Revendió calcos']);

        $this->actingAs($user)->get(route('store.calcos.print'))
            ->assertSee('Tu cuenta no puede pedir los archivos para imprenta')
            ->assertDontSee('Revendió calcos');
        $this->actingAs($user)->post(route('store.calcos.print.request.store'), $this->payload(['models' => [$model->id]]))
            ->assertRedirect(route('store.calcos.print'));

        $this->assertSame(0, CalcoAccessRequest::query()->count());
    }

    public function test_the_request_form_is_past_the_intake_wall(): void
    {
        $settings = app(IntakeSettings::class);
        $settings->enabled = true;
        $settings->graceDays = 2;
        $settings->save();
        $this->printableModel();

        $this->actingAs(User::factory()->create(['created_at' => now()->subDays(10)]))
            ->get(route('store.calcos.print.request'))
            ->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'quantity' => 30,
            'city' => 'Mar del Plata',
            'province' => 'Buenos Aires',
            'placements' => ['veterinaria', 'auto'],
            'print_shop' => null,
            'reason' => 'Tengo una veterinaria y quiero pegarlas en los locales del barrio.',
            ...$overrides,
        ];
    }
}
