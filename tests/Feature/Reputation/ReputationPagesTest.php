<?php

namespace Tests\Feature\Reputation;

use App\Enums\ReputationLevel;
use App\Enums\ReputationSignal;
use App\Http\Controllers\Admin\ReputationAdminController;
use App\Http\Controllers\ReputationController;
use App\Models\FoundPet;
use App\Models\MessageReport;
use App\Models\PetComparison;
use App\Models\ReputationEvent;
use App\Models\User;
use App\Services\Inbox\Inbox;
use App\Services\Reputation\ReputationGate;
use App\Services\Reputation\ReputationLedger;
use App\Settings\ReputationSettings;
use App\View\Components\Reputation\Badge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\Inbox\BuildsInboxThreads;
use Tests\TestCase;

#[CoversClass(ReputationController::class)]
#[CoversClass(ReputationAdminController::class)]
#[CoversClass(ReputationGate::class)]
#[CoversClass(Badge::class)]
class ReputationPagesTest extends TestCase
{
    use BuildsInboxThreads;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Notification::fake();
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get(route('reputation.show'))->assertRedirect(route('login'));
    }

    public function test_a_person_reads_their_paw_what_adds_up_and_what_is_missing_without_numbers(): void
    {
        $user = User::factory()->create(['created_at' => now()->subYear()]);
        app(ReputationLedger::class)->record($user, ReputationSignal::SearchWalk, User::factory()->create(), 'Caminata de Palermo');

        $this->actingAs($user->fresh())
            ->get(route('reputation.show'))
            ->assertOk()
            ->assertSee('Ya colaboró')
            ->assertSee('Participó de una caminata solidaria')
            ->assertSee('Cómo llegar a «Colaboración confirmada»')
            ->assertDontSee('Puntaje');
    }

    public function test_a_restricted_person_sees_why_what_is_closed_and_how_to_appeal(): void
    {
        $user = User::factory()->create();
        app(ReputationLedger::class)->record($user, ReputationSignal::FraudulentPost, User::factory()->create(), 'Aviso falso con datos de otra persona');

        $this->actingAs($user->fresh())
            ->get(route('reputation.show'))
            ->assertOk()
            ->assertSee('Con restricciones')
            ->assertSee('El equipo quitó una publicación tuya por falsa o fraudulenta.')
            ->assertDontSee('datos de otra persona')
            ->assertSee(route('inbox.team'));
    }

    public function test_strangers_see_a_paw_but_never_a_restriction(): void
    {
        $bronze = User::factory()->create(['reputation_level' => ReputationLevel::Bronze]);
        $restricted = User::factory()->create(['reputation_level' => ReputationLevel::Restricted]);

        $this->blade('<x-reputation.badge :user="$user" />', ['user' => $bronze])
            ->assertSee('data-reputation="bronze"', false)
            ->assertSee('Ya colaboró')
            ->assertSee('Nunca pagues por adelantado');
        $this->assertSame('', trim((string) $this->blade('<x-reputation.badge :user="$user" />', ['user' => $restricted])));
        $this->blade('<x-reputation.badge :user="$user" :staff="true" />', ['user' => $restricted])
            ->assertSee('data-reputation="restricted"', false);
        $this->assertSame('', trim((string) $this->blade('<x-reputation.badge :user="$user" />', ['user' => User::factory()->create()])));
    }

    public function test_restricted_accounts_cannot_vote_matches(): void
    {
        $comparison = PetComparison::query()->create(['lost_pet_id' => $this->lostPost()->id, 'found_pet_id' => FoundPet::factory()->create()->id, 'score' => 900, 'match' => 90, 'distance' => 1, 'version' => 1]);

        $this->actingAs(User::factory()->create(['reputation_level' => ReputationLevel::Restricted]))
            ->postJson(route('pet.matches.upvote', $comparison))
            ->assertForbidden()
            ->assertJson(['message' => ReputationGate::BLOCKED_MESSAGE]);

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_only_reputation_staff_reach_the_admin_screens(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('admin.reputation.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.reputation.show', $user))->assertForbidden();

        $this->actingAs($this->reputationStaff())->get(route('admin.reputation.index'))->assertOk()->assertSee('Cuentas con restricciones');
        $this->actingAs($this->reputationStaff())->get(route('admin.reputation.show', $user))->assertOk()->assertSee('Puntaje interno');
    }

    public function test_staff_record_void_and_pin_from_the_account_page(): void
    {
        $staff = $this->reputationStaff();
        $user = User::factory()->create(['created_at' => now()->subYear()]);

        $this->actingAs($staff)
            ->post(route('admin.reputation.events.store', $user), ['signal' => ReputationSignal::StaffPenalty->value, 'weight' => 30, 'reason' => 'Insultos reiterados'])
            ->assertRedirect();

        $event = ReputationEvent::query()->sole();
        $this->assertSame(-30, $event->weight);
        $this->assertSame($staff->id, $event->actor_id);
        $this->assertSame(ReputationLevel::Restricted, $user->fresh()->reputation_level);

        $this->actingAs($staff)
            ->post(route('admin.reputation.events.void', [$user, $event]), ['void_reason' => 'Malentendido'])
            ->assertRedirect();
        $this->assertSame(ReputationLevel::Neutral, $user->fresh()->reputation_level);

        $this->actingAs($staff)
            ->post(route('admin.reputation.pin', $user), ['level' => 'gold', 'pin_reason' => 'Referente de la red', 'expires_at' => now()->addMonth()->toDateString()])
            ->assertRedirect();
        $this->assertSame(ReputationLevel::Gold, $user->fresh()->reputation_level);

        $this->actingAs($staff)->delete(route('admin.reputation.unpin', $user))->assertRedirect();
        $this->assertSame(ReputationLevel::Neutral, $user->fresh()->reputation_level);
    }

    public function test_automatic_signals_cannot_be_added_by_hand(): void
    {
        $this->actingAs($this->reputationStaff())
            ->post(route('admin.reputation.events.store', User::factory()->create()), ['signal' => ReputationSignal::FoundReturned->value, 'reason' => 'Intento'])
            ->assertSessionHasErrors('signal');

        $this->assertDatabaseCount('reputation_events', 0);
    }

    public function test_thresholds_and_weights_need_the_system_permission(): void
    {
        $payload = [
            'bronze_score' => 4, 'silver_score' => 30, 'restricted_score' => -20, 'silver_min_account_days' => 30,
            'positive_months' => 24, 'negative_months' => 12, 'community_active_months' => 6,
            'blocked_by_threshold' => 3, 'blocked_by_days' => 90,
            'weights' => [ReputationSignal::SightingReported->value => 2, ReputationSignal::EmailVerified->value => 1],
        ];

        $this->actingAs($this->reputationStaff())->put(route('admin.reputation.settings'), $payload)->assertForbidden();

        Permission::findOrCreate('system');
        $root = $this->reputationStaff();
        $root->givePermissionTo('system');

        $this->actingAs($root)->put(route('admin.reputation.settings'), $payload)->assertRedirect();

        $settings = app(ReputationSettings::class)->refresh();
        $this->assertSame(4, $settings->bronzeScore);
        $this->assertSame([ReputationSignal::SightingReported->value => 2], $settings->weights, 'Only weights that differ from the default are stored.');
    }

    public function test_confirming_a_message_report_costs_the_author_reputation(): void
    {
        [$conversation, , $finder] = $this->postThread();
        $message = $conversation->messages()->sole();
        $report = app(Inbox::class)->report($message, $conversation->post()->user, 'Me pidió plata');
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->post(route('admin.messages.reports.resolve', $report), ['uphold' => 1])
            ->assertRedirect();

        $this->assertNotNull($report->fresh()->resolved_at);
        $this->assertDatabaseHas('reputation_events', [
            'user_id' => $finder->id,
            'signal' => ReputationSignal::MessageReportUpheld->value,
            'source_type' => (new MessageReport)->getMorphClass(),
            'source_id' => $report->id,
            'actor_id' => $moderator->id,
        ]);
    }

    private function reputationStaff(): User
    {
        Permission::findOrCreate('manage reputation');

        $user = User::factory()->create();
        $user->givePermissionTo('manage reputation');

        return $user;
    }
}
