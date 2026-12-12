<?php

namespace Tests\Feature;

use App\Enums\UserIdentity;
use App\Enums\UserIntent;
use App\Http\Controllers\Admin\UserIntakeAdminController;
use App\Http\Requests\Admin\SendIntakeFollowupsRequest;
use App\Http\Requests\Admin\UpdateIntakeSettingsRequest;
use App\Http\Requests\Admin\UserIntakeReportRequest;
use App\Mail\IntakeFollowupEmail;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Models\UserIntake;
use App\Services\Intake\IntakeReport;
use App\Settings\IntakeSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(UserIntakeAdminController::class)]
#[CoversClass(UserIntakeReportRequest::class)]
#[CoversClass(UpdateIntakeSettingsRequest::class)]
#[CoversClass(SendIntakeFollowupsRequest::class)]
#[CoversClass(IntakeReport::class)]
class UserIntakeAdminTest extends TestCase
{
    use DatabaseTransactions;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        UserIntake::query()->delete();
        Permission::findOrCreate('system');
        $this->staff = User::factory()->create();
        $this->staff->givePermissionTo('system');
    }

    public function test_only_system_staff_get_in(): void
    {
        $this->get(route('admin.intake.index'))->assertRedirect(route('login'));

        foreach (['admin.intake.index', 'admin.intake.export'] as $route) {
            $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
        }

        $this->actingAs(User::factory()->create())
            ->post(route('admin.intake.followups'), ['intake_ids' => [1]])
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->get(route('admin.intake.index'))
            ->assertOk()
            ->assertSee('Todavía no hay contactos.')
            ->assertSee('Nadie pendiente de seguimiento.');
    }

    public function test_it_breaks_answers_down_by_intent_identity_and_period_and_counts_snoozes(): void
    {
        UserIntake::factory()->intending([UserIntent::LostPet, UserIntent::Help])->create();
        UserIntake::factory()->intending([UserIntent::Help])->business(UserIdentity::PetShop)->create();
        UserIntake::factory()->intending([UserIntent::Adopt])->create(['answered_at' => now()->subDays(40), 'created_at' => now()->subDays(41), 'snooze_count' => 1]);
        UserIntake::factory()->unanswered()->create(['snooze_count' => 2]);

        $report = app(IntakeReport::class);

        $this->assertSame(2, $report->intentCounts()[UserIntent::Help->value]);
        $this->assertSame(1, $report->intentCounts()[UserIntent::Adopt->value]);
        $this->assertSame(0, $report->intentCounts(now()->subDays(30))[UserIntent::Adopt->value]);
        $this->assertSame(2, $report->identityCounts()[UserIdentity::Individual->value]);
        $this->assertSame(1, $report->identityCounts()[UserIdentity::PetShop->value]);
        $this->assertSame(['asked' => 4, 'answered' => 3, 'answered_after_snooze' => 1, 'snoozing' => 1], $report->rates());
        $this->assertSame(3, $report->rates(now()->subDays(30))['asked']);

        $this->actingAs($this->staff)
            ->get(route('admin.intake.index', ['period' => '30d']))
            ->assertOk()
            ->assertSee(UserIntent::Help->label());

        $this->actingAs($this->staff)
            ->get(route('admin.intake.index', ['period' => 'forever']))
            ->assertSessionHasErrors('period');
    }

    public function test_business_leads_are_listed_filtered_and_exported(): void
    {
        $vet = UserIntake::factory()->business(UserIdentity::Veterinary)->create(['business_name' => 'Vet San Roque']);
        UserIntake::factory()->business(UserIdentity::Rescuer)->create(['business_name' => 'Refugio Patitas']);
        UserIntake::factory()->create();

        $this->actingAs($this->staff)
            ->get(route('admin.intake.index'))
            ->assertSee('Vet San Roque')
            ->assertSee('Refugio Patitas');

        $this->actingAs($this->staff)
            ->get(route('admin.intake.index', ['identity' => UserIdentity::Veterinary->value]))
            ->assertSee('Vet San Roque')
            ->assertDontSee('Refugio Patitas');

        $csv = $this->actingAs($this->staff)
            ->get(route('admin.intake.export', ['identity' => UserIdentity::Veterinary->value]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Vet San Roque', $csv);
        $this->assertStringContainsString($vet->user->email, $csv);
        $this->assertStringNotContainsString('Refugio Patitas', $csv);
    }

    public function test_settings_are_saved_and_logged(): void
    {
        $this->actingAs($this->staff)
            ->put(route('admin.intake.settings'), ['enabled' => '0', 'grace_days' => 4, 'sighting_grace_days' => 20, 'snooze_days' => 7, 'max_snoozes' => 1])
            ->assertRedirect(route('admin.intake.index'));

        $settings = app(IntakeSettings::class)->refresh();
        $this->assertFalse($settings->enabled);
        $this->assertSame(4, $settings->graceDays);
        $this->assertSame(20, $settings->sightingGraceDays);
        $this->assertSame(7, $settings->snoozeDays);
        $this->assertSame(1, $settings->maxSnoozes);

        $this->actingAs($this->staff)
            ->put(route('admin.intake.settings'), ['enabled' => '1', 'grace_days' => -1, 'snooze_days' => 0, 'max_snoozes' => 1])
            ->assertSessionHasErrors(['grace_days', 'sighting_grace_days', 'snooze_days']);
    }

    public function test_only_lost_or_found_answers_without_posts_wait_for_the_follow_up(): void
    {
        $lost = UserIntake::factory()->intending([UserIntent::LostPet])->create();
        $found = UserIntake::factory()->intending([UserIntent::FoundPet, UserIntent::Help])->create();
        $curious = UserIntake::factory()->intending([UserIntent::Curious])->create();
        $alreadySent = UserIntake::factory()->intending([UserIntent::LostPet])->create(['followup_sent_at' => now()]);
        $posted = UserIntake::factory()->intending([UserIntent::LostPet])->create();
        LostPet::factory()->create(['user_id' => $posted->user_id]);
        $unanswered = UserIntake::factory()->unanswered()->create();
        $onlySighted = UserIntake::factory()->intending([UserIntent::LostPet])->create();
        SeenPet::factory()->create(['user_id' => $onlySighted->user_id]);

        $candidates = app(IntakeReport::class)->followupCandidates()->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$lost->id, $found->id, $onlySighted->id], $candidates);
        $this->assertNotContains($curious->id, $candidates);
        $this->assertNotContains($alreadySent->id, $candidates);
        $this->assertNotContains($unanswered->id, $candidates);
    }

    public function test_follow_ups_go_out_only_by_hand_once_per_person(): void
    {
        Mail::fake();
        $lost = UserIntake::factory()->intending([UserIntent::LostPet])->create();
        $found = UserIntake::factory()->intending([UserIntent::FoundPet])->create();
        $curious = UserIntake::factory()->intending([UserIntent::Curious])->create();

        Mail::assertNothingSent();

        $this->actingAs($this->staff)
            ->from(route('admin.intake.index'))
            ->post(route('admin.intake.followups'), ['intake_ids' => [$lost->id, $found->id, $curious->id]])
            ->assertRedirect(route('admin.intake.index'))
            ->assertSessionHas('success', 'Seguimiento encolado para 2 personas. 1 ya no estaban pendientes y se omitieron.');

        Mail::assertSent(IntakeFollowupEmail::class, 2);
        Mail::assertSent(IntakeFollowupEmail::class, fn (IntakeFollowupEmail $mail): bool => $mail->hasTo($lost->user->email)
            && $mail->envelope()->subject === '¿Seguís buscando a tu mascota? Publicar es gratis');
        $this->assertNotNull($lost->refresh()->followup_sent_at);
        $this->assertNull($curious->refresh()->followup_sent_at);

        $this->actingAs($this->staff)->post(route('admin.intake.followups'), ['intake_ids' => [$lost->id]]);
        Mail::assertSent(IntakeFollowupEmail::class, 2);

        $this->actingAs($this->staff)
            ->post(route('admin.intake.followups'), ['intake_ids' => []])
            ->assertSessionHasErrors(['intake_ids' => 'Elegí al menos una persona.']);
    }

    public function test_the_follow_up_email_renders_the_right_forms(): void
    {
        $intake = UserIntake::factory()->intending([UserIntent::FoundPet])->create();

        $html = (new IntakeFollowupEmail($intake))->render();

        $this->assertStringContainsString(route('found-dogs.create'), $html);
        $this->assertStringNotContainsString(route('lost-dogs.create'), $html);
    }

    public function test_the_account_page_shows_what_the_user_told_us(): void
    {
        $this->staff->assignRole(Role::findOrCreate('root'));

        $intake = UserIntake::factory()->intending([UserIntent::Spread])->business(UserIdentity::Organization)->create(['business_name' => 'ONG Huellitas']);
        $silent = User::factory()->create();

        $this->actingAs($this->staff)
            ->get(route('admin.users.show', $intake->user))
            ->assertOk()
            ->assertSee(UserIntent::Spread->label())
            ->assertSee('ONG Huellitas');

        $this->actingAs($this->staff)
            ->get(route('admin.users.show', $silent))
            ->assertSee('No se le preguntó todavía.');
    }
}
