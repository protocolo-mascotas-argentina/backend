<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MatchCaseController as AdminMatchCaseController;
use App\Http\Controllers\MatchCaseController;
use App\Mail\MatchCaseClosed;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Services\MatchCase\MatchCaseFlow;
use App\Utils\Enums\MatchCaseDecision;
use App\Utils\Enums\MatchCaseDecisionReason;
use App\Utils\Enums\MatchCaseEventType;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\Enums\MatchCaseState;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(MatchCaseController::class)]
#[CoversClass(AdminMatchCaseController::class)]
#[CoversClass(MatchCaseFlow::class)]
class MatchCaseProcessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Permission::findOrCreate('manage posts');

        // These pages build the shareable picture: keep it out of the real storage.
        Storage::fake('public');
    }

    public function test_a_discard_with_a_reason_closes_the_case(): void
    {
        $matchCase = $this->matchCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($participant->user)
            ->post(route('match-cases.decide', $matchCase), [
                'decision' => MatchCaseDecision::Discard->value,
                'reason' => MatchCaseDecisionReason::NotMyPet->value,
            ])
            ->assertRedirect(route('match-cases.show', $matchCase));

        $matchCase->refresh();

        $this->assertSame(MatchCaseState::Discarded, $matchCase->state);
        $this->assertNotNull($matchCase->closed_at);
        $this->assertSame(MatchCaseDecisionReason::NotMyPet, $participant->refresh()->decision_reason);
    }

    public function test_a_discard_without_a_reason_is_rejected(): void
    {
        $matchCase = $this->matchCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($participant->user)
            ->from(route('match-cases.show', $matchCase))
            ->post(route('match-cases.decide', $matchCase), [
                'decision' => MatchCaseDecision::Discard->value,
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame(MatchCaseState::Pending, $matchCase->refresh()->state);
    }

    public function test_a_discard_does_not_close_a_case_the_other_side_already_engaged_with(): void
    {
        $matchCase = $this->matchCase();
        $flow = app(MatchCaseFlow::class);

        $flow->recordDecision($matchCase, $matchCase->participantFor(MatchCaseRole::Found), MatchCaseDecision::Confirm);

        $matchCase->refresh()->load('participants');

        $flow->recordDecision(
            $matchCase,
            $matchCase->participantFor(MatchCaseRole::Lost),
            MatchCaseDecision::Discard,
            MatchCaseDecisionReason::NotMyPet,
        );

        $matchCase->refresh();

        $this->assertTrue($matchCase->isOpen());
        $this->assertSame(MatchCaseState::Verifying, $matchCase->state);
    }

    public function test_both_confirmations_wait_for_a_moderator_before_any_reunion_exists(): void
    {
        $matchCase = $this->matchCase();
        $flow = app(MatchCaseFlow::class);

        foreach ([MatchCaseRole::Lost, MatchCaseRole::Found] as $role) {
            $matchCase->refresh()->load('participants');
            $flow->recordDecision($matchCase, $matchCase->participantFor($role), MatchCaseDecision::Confirm);
        }

        $matchCase->refresh();

        $this->assertSame(MatchCaseState::ReunionPending, $matchCase->state);
        $this->assertDatabaseCount('reunited_pets', 0);
        $this->assertSame(PostStatus::ACTIVE->value, $matchCase->lostPet->status);

        $moderator = $this->moderator();
        $this->actingAs($moderator)
            ->post(route('admin.match-cases.finalize', $matchCase))
            ->assertRedirect();

        $matchCase->refresh();

        $this->assertSame(MatchCaseState::ClosedReunited, $matchCase->state);
        $this->assertInstanceOf(ReunitedPet::class, $matchCase->reunitedPet);
        $this->assertSame(PostStatus::REUNITED->value, $matchCase->lostPet->refresh()->status);
        $this->assertSame(PostStatus::REUNITED->value, $matchCase->foundPet->refresh()->status);
    }

    public function test_an_outsider_cannot_read_or_write_in_a_case(): void
    {
        $matchCase = $this->matchCase();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->get(route('match-cases.show', $matchCase))->assertForbidden();

        $this->actingAs($outsider)
            ->post(route('match-cases.messages.store', $matchCase), ['body' => 'hola'])
            ->assertForbidden();

        $this->assertDatabaseCount('match_case_messages', 0);
    }

    public function test_a_moderator_writes_on_behalf_of_a_family_without_an_account(): void
    {
        $matchCase = $this->matchCase(lostHasAccount: false);
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($this->moderator())
            ->post(route('match-cases.messages.store', $matchCase), [
                'body' => 'Nos dijo por teléfono que reconoce la mancha del lomo.',
                'on_behalf_of' => $participant->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('match_case_messages', [
            'match_case_id' => $matchCase->id,
            'on_behalf_of_participant_id' => $participant->id,
        ]);

        $this->assertDatabaseHas('match_case_events', [
            'match_case_id' => $matchCase->id,
            'type' => MatchCaseEventType::MessagePosted->value,
        ]);
    }

    public function test_a_moderator_records_a_decision_on_behalf_of_a_family(): void
    {
        $matchCase = $this->matchCase(lostHasAccount: false);
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->post(route('match-cases.decide', $matchCase), [
                'decision' => MatchCaseDecision::Verify->value,
                'participant_id' => $participant->id,
            ])
            ->assertRedirect();

        $participant->refresh();

        $this->assertSame(MatchCaseDecision::Verify, $participant->decision);
        $this->assertSame($moderator->id, $participant->acted_by_user_id);
        $this->assertSame(MatchCaseState::Verifying, $matchCase->refresh()->state);
    }

    public function test_the_personal_link_lets_a_family_answer_without_logging_in(): void
    {
        $matchCase = $this->matchCase(lostHasAccount: false);
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->get(route('match-cases.show-token', ['matchCase' => $matchCase->id, 'token' => $participant->token]))
            ->assertOk();

        $this->post(route('match-cases.decide', $matchCase), [
            'decision' => MatchCaseDecision::Verify->value,
            'token' => $participant->token,
        ])->assertRedirect();

        $this->assertSame(MatchCaseDecision::Verify, $participant->refresh()->decision);
    }

    public function test_a_revoked_link_and_a_closed_case_both_stop_the_token(): void
    {
        $matchCase = $this->matchCase(lostHasAccount: false);
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $participant->forceFill(['token_revoked_at' => now()])->save();

        $this->get(route('match-cases.show-token', ['matchCase' => $matchCase->id, 'token' => $participant->token]))
            ->assertForbidden();

        $participant->forceFill(['token_revoked_at' => null])->save();
        app(MatchCaseFlow::class)->cancel($matchCase, $this->moderator());

        $this->get(route('match-cases.show-token', ['matchCase' => $matchCase->id, 'token' => $participant->token]))
            ->assertForbidden();
    }

    public function test_the_session_wins_over_a_forwarded_link(): void
    {
        $matchCase = $this->matchCase();
        $lost = $matchCase->participantFor(MatchCaseRole::Lost);
        $found = $matchCase->participantFor(MatchCaseRole::Found);

        $this->actingAs($found->user)
            ->post(route('match-cases.decide', $matchCase), [
                'decision' => MatchCaseDecision::Verify->value,
                'token' => $lost->token,
            ])
            ->assertRedirect();

        $this->assertSame(MatchCaseDecision::Verify, $found->refresh()->decision);
        $this->assertSame(MatchCaseDecision::None, $lost->refresh()->decision);
    }

    public function test_a_family_finds_its_cases_in_the_dashboard_list(): void
    {
        $matchCase = $this->matchCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);
        $participant->user->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($participant->user)
            ->get(route('match-cases.index'))
            ->assertOk()
            ->assertSee('Mis coincidencias');
    }

    public function test_a_moderator_sees_the_queue_and_the_case_detail(): void
    {
        $matchCase = $this->matchCase();

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.index'))
            ->assertOk()
            ->assertSee($matchCase->reference());

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.show', $matchCase))
            ->assertOk()
            ->assertSee('Coincidencia '.$matchCase->reference());
    }

    public function test_a_moderator_closes_a_reunion_with_what_both_families_told_them(): void
    {
        $matchCase = $this->matchCase();
        $moderator = $this->moderator();

        foreach ($matchCase->participants as $participant) {
            $this->actingAs($moderator)
                ->post(route('admin.match-cases.decide', [$matchCase, $participant]), [
                    'decision' => MatchCaseDecision::Confirm->value,
                    'note' => 'nos lo confirmó por teléfono',
                ])
                ->assertRedirect();
        }

        $matchCase->refresh();

        $this->assertSame(MatchCaseState::ReunionPending, $matchCase->state);

        foreach ($matchCase->participants as $participant) {
            $this->assertSame($moderator->id, $participant->refresh()->acted_by_user_id);
        }

        $this->actingAs($moderator)
            ->post(route('admin.match-cases.finalize', $matchCase))
            ->assertRedirect();

        $matchCase->refresh();

        $this->assertSame(MatchCaseState::ClosedReunited, $matchCase->state);
        $this->assertInstanceOf(ReunitedPet::class, $matchCase->reunitedPet);
        $this->assertSame(PostStatus::REUNITED->value, $matchCase->lostPet->refresh()->status);
        $this->assertSame(PostStatus::REUNITED->value, $matchCase->foundPet->refresh()->status);

        Mail::assertSent(MatchCaseClosed::class, 2);

        Mail::assertSent(MatchCaseClosed::class, function (MatchCaseClosed $mail): bool {
            return $mail->reunited && str_contains($mail->render(), 'Confirmamos el reencuentro');
        });
    }

    public function test_a_moderator_closes_a_case_a_family_discarded_off_the_site(): void
    {
        $matchCase = $this->matchCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($this->moderator())
            ->post(route('admin.match-cases.decide', [$matchCase, $participant]), [
                'decision' => MatchCaseDecision::Discard->value,
                'reason' => MatchCaseDecisionReason::NotMyPet->value,
                'note' => 'nos escribió por WhatsApp',
            ])
            ->assertRedirect();

        $matchCase->refresh();

        $this->assertSame(MatchCaseState::Discarded, $matchCase->state);
        $this->assertSame(MatchCaseDecisionReason::NotMyPet, $participant->refresh()->decision_reason);
        $this->assertSame('nos escribió por WhatsApp', $participant->decision_note);
    }

    public function test_the_closing_mail_tells_both_families_that_the_search_goes_on(): void
    {
        $matchCase = $this->matchCase();

        $this->actingAs($this->moderator())
            ->post(route('admin.match-cases.decide', [$matchCase, $matchCase->participantFor(MatchCaseRole::Lost)]), [
                'decision' => MatchCaseDecision::Discard->value,
                'reason' => MatchCaseDecisionReason::NotMyPet->value,
            ])
            ->assertRedirect();

        Mail::assertSent(MatchCaseClosed::class, 2);

        Mail::assertSent(MatchCaseClosed::class, function (MatchCaseClosed $mail): bool {
            $rendered = $mail->render();

            return ! $mail->reunited
                && str_contains($rendered, 'No aflojes')
                && str_contains($rendered, 'Tu publicación sigue activa');
        });
    }

    public function test_a_moderator_cannot_record_an_answer_on_a_closed_case(): void
    {
        $matchCase = $this->matchCase();
        $matchCase->forceFill(['state' => MatchCaseState::Cancelled->value, 'closed_at' => now()])->save();

        $this->actingAs($this->moderator())
            ->from(route('admin.match-cases.show', $matchCase))
            ->post(route('admin.match-cases.decide', [$matchCase, $matchCase->participantFor(MatchCaseRole::Found)]), [
                'decision' => MatchCaseDecision::Confirm->value,
            ])
            ->assertRedirect(route('admin.match-cases.show', $matchCase))
            ->assertSessionHas('error');

        $this->assertSame(MatchCaseDecision::None, $matchCase->participantFor(MatchCaseRole::Found)->refresh()->decision);
    }

    public function test_a_family_cannot_reach_the_admin_answer_form(): void
    {
        $matchCase = $this->matchCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($participant->user)
            ->post(route('admin.match-cases.decide', [$matchCase, $participant]), [
                'decision' => MatchCaseDecision::Confirm->value,
            ])
            ->assertForbidden();
    }

    public function test_a_participant_of_another_case_cannot_be_answered_for(): void
    {
        $matchCase = $this->matchCase();
        $other = $this->matchCase();

        $this->actingAs($this->moderator())
            ->post(route('admin.match-cases.decide', [$matchCase, $other->participantFor(MatchCaseRole::Lost)]), [
                'decision' => MatchCaseDecision::Confirm->value,
            ])
            ->assertNotFound();
    }

    public function test_the_admin_case_page_offers_a_form_for_each_family(): void
    {
        $matchCase = $this->matchCase();

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.show', $matchCase))
            ->assertOk()
            ->assertSeeInOrder(['Registrar su respuesta', 'Registrar su respuesta'])
            ->assertSee('¿Qué respondió?');
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('manage posts');

        return $user;
    }

    private function matchCase(bool $lostHasAccount = true): MatchCase
    {
        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'perdido@test.com']),
            'user_id' => $lostHasAccount ? User::factory() : null,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'encontrado@test.com']),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $matchCase = MatchCase::factory()->create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
        ]);

        foreach ([[MatchCaseRole::Lost, $lostPet], [MatchCaseRole::Found, $foundPet]] as [$role, $post]) {
            MatchCaseParticipant::factory()->create([
                'match_case_id' => $matchCase->id,
                'role' => $role,
                'user_id' => $post->user_id,
                'contact_id' => $post->contact_id,
                'email' => $post->contact?->email,
                'name' => $post->contact?->fullname,
            ]);
        }

        return $matchCase->load('participants');
    }
}
