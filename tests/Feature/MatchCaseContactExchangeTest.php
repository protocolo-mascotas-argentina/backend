<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MatchCaseController as AdminMatchCaseController;
use App\Http\Controllers\MatchCaseController;
use App\Mail\MatchCaseInvitation;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\MatchCase\MatchCaseContacts;
use App\Services\MatchCase\MatchCaseOpener;
use App\Services\Notifications\NotificationCenter;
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

#[CoversClass(MatchCaseContacts::class)]
#[CoversClass(MatchCaseController::class)]
#[CoversClass(AdminMatchCaseController::class)]
class MatchCaseContactExchangeTest extends TestCase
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

    public function test_opening_a_case_shares_the_contact_details_of_both_sides(): void
    {
        $matchCase = app(MatchCaseOpener::class)->open($this->comparison(), null);

        $this->assertNotNull($matchCase->contacts_revealed_at);
        $this->assertTrue($matchCase->contactsAreVisible());
        $this->assertTrue(
            $matchCase->events()->where('type', MatchCaseEventType::ContactsRevealed->value)->exists()
        );

        $lost = $matchCase->participantFor(MatchCaseRole::Lost);
        $this->assertSame('11 5555 1111', $lost->mobile);
    }

    public function test_a_participant_sees_the_counterpart_phone_and_email(): void
    {
        $matchCase = $this->openedCase();
        $lost = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($lost->user)
            ->get(route('match-cases.show', $matchCase))
            ->assertOk()
            ->assertSee('11 5555 2222')
            ->assertSee('encontrado@test.com')
            ->assertSee('https://wa.me/5491155552222');
    }

    public function test_a_family_without_an_account_sees_them_through_its_token(): void
    {
        $matchCase = $this->openedCase();
        $found = $matchCase->participantFor(MatchCaseRole::Found);

        $this->get(route('match-cases.show-token', ['matchCase' => $matchCase->id, 'token' => $found->token]))
            ->assertOk()
            ->assertSee('11 5555 1111')
            ->assertSee('perdido@test.com');
    }

    public function test_a_moderator_sees_both_sides_on_the_case_page(): void
    {
        $matchCase = $this->openedCase();

        $this->actingAs($this->moderator())
            ->get(route('match-cases.show', $matchCase))
            ->assertOk()
            ->assertSee('11 5555 1111')
            ->assertSee('11 5555 2222');
    }

    public function test_a_logged_in_stranger_gets_nothing(): void
    {
        $matchCase = $this->openedCase();

        $this->actingAs(User::factory()->create())
            ->get(route('match-cases.show', $matchCase))
            ->assertForbidden();
    }

    public function test_the_invitation_email_carries_the_counterpart_details(): void
    {
        $matchCase = app(MatchCaseOpener::class)->open($this->comparison(), null);
        $lost = $matchCase->participantFor(MatchCaseRole::Lost);

        Mail::assertSent(MatchCaseInvitation::class, function (MatchCaseInvitation $mail) use ($lost): bool {
            if ($mail->participant->id !== $lost->id) {
                return false;
            }

            $rendered = $mail->render();

            return str_contains($rendered, '11 5555 2222') && str_contains($rendered, 'encontrado@test.com');
        });
    }

    public function test_a_moderator_can_take_the_details_back_and_give_them_again(): void
    {
        $matchCase = $this->openedCase();
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->from(route('admin.match-cases.show', $matchCase))
            ->post(route('admin.match-cases.contacts', $matchCase), ['note' => 'pidieron plata'])
            ->assertRedirect(route('admin.match-cases.show', $matchCase));

        $matchCase->refresh();

        $this->assertFalse($matchCase->contactsAreVisible());
        $this->assertSame($moderator->id, $matchCase->contacts_hidden_by_user_id);
        $this->assertTrue(
            $matchCase->events()->where('type', MatchCaseEventType::ContactsHidden->value)->exists()
        );

        $lost = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($lost->user)
            ->get(route('match-cases.show', $matchCase))
            ->assertOk()
            ->assertDontSee('11 5555 2222');

        $this->actingAs($moderator)->post(route('admin.match-cases.contacts', $matchCase));

        $this->assertTrue($matchCase->refresh()->contactsAreVisible());
    }

    public function test_the_moderation_console_shows_the_details_and_the_switch(): void
    {
        $matchCase = $this->openedCase();

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.show', $matchCase))
            ->assertOk()
            ->assertSee('11 5555 1111')
            ->assertSee('Ocultar los datos');
    }

    public function test_a_closed_case_stops_showing_the_details(): void
    {
        $matchCase = $this->openedCase();
        $matchCase->forceFill(['state' => MatchCaseState::Discarded, 'closed_at' => now()])->save();

        $this->assertFalse($matchCase->refresh()->contactsAreVisible());
    }

    public function test_the_first_look_is_recorded_once(): void
    {
        $matchCase = $this->openedCase();
        $lost = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($lost->user)->get(route('match-cases.show', $matchCase))->assertOk();
        $this->actingAs($lost->user)->get(route('match-cases.show', $matchCase))->assertOk();

        $this->assertNotNull($lost->refresh()->contacts_seen_at);
        $this->assertSame(
            1,
            $matchCase->events()->where('type', MatchCaseEventType::ContactsSeen->value)->count()
        );
    }

    public function test_a_family_can_report_a_problem_and_the_team_hears_about_it(): void
    {
        $matchCase = $this->openedCase();
        $moderator = $this->moderator();
        $lost = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($lost->user)
            ->post(route('match-cases.report', $matchCase), ['note' => 'me pidieron una transferencia'])
            ->assertRedirect(route('match-cases.show', $matchCase));

        $matchCase->refresh();

        $this->assertNotNull($matchCase->abuse_reported_at);
        $this->assertTrue(
            $matchCase->events()->where('type', MatchCaseEventType::AbuseReported->value)->exists()
        );
        $this->assertGreaterThan(0, app(NotificationCenter::class)->unreadCount($moderator));
    }

    public function test_a_report_needs_an_explanation(): void
    {
        $matchCase = $this->openedCase();
        $lost = $matchCase->participantFor(MatchCaseRole::Lost);

        $this->actingAs($lost->user)
            ->from(route('match-cases.show', $matchCase))
            ->post(route('match-cases.report', $matchCase), ['note' => 'mal'])
            ->assertSessionHasErrors('note');

        $this->assertNull($matchCase->refresh()->abuse_reported_at);
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('manage posts');

        return $user;
    }

    private function comparison(): PetComparison
    {
        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory()->create([
                'email' => 'perdido@test.com',
                'mobile' => '11 5555 1111',
            ]),
            'user_id' => User::factory(),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory()->create([
                'email' => 'encontrado@test.com',
                'mobile' => '11 5555 2222',
            ]),
            'status' => PostStatus::ACTIVE->value,
        ]);

        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }

    private function openedCase(): MatchCase
    {
        return app(MatchCaseOpener::class)->open($this->comparison(), null)->load('participants');
    }
}
