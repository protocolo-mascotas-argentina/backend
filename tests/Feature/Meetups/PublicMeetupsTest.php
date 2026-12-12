<?php

namespace Tests\Feature\Meetups;

use App\Http\Controllers\MeetupsController;
use App\Mail\MeetupRsvpConfirmed;
use App\Models\Meetup;
use App\Models\User;
use App\Services\Meetups\MeetupCalendar;
use App\Services\Meetups\MeetupRsvp;
use App\Utils\Enums\MeetupAudience;
use App\View\Components\NextMeetupPill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MeetupsController::class)]
#[CoversClass(MeetupRsvp::class)]
#[CoversClass(MeetupCalendar::class)]
#[CoversClass(NextMeetupPill::class)]
class PublicMeetupsTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    private function detailedMeetup(array $attributes = []): Meetup
    {
        return Meetup::factory()->published()->create(array_merge([
            'title' => 'Cómo difundir un caso',
            'summary' => 'Resumen reservado',
            'description' => 'Descripción **reservada**',
            'host_name' => 'Equipo Rosario',
            'venue_name' => 'Centro Cultural Secreto',
            'address' => 'Mitre 1234',
            'city' => 'Rosario',
            'province' => 'Santa Fe',
            'whatsapp_url' => 'https://chat.whatsapp.com/GrupoSecreto123',
            'virtual_url' => null,
            'audiences' => [MeetupAudience::Transit],
        ], $attributes));
    }

    public function test_guests_only_see_a_teaser(): void
    {
        $meetup = $this->detailedMeetup();

        $response = $this->get(route('meetups.show', $meetup));

        $response->assertOk();
        $response->assertSee('Cómo difundir un caso');
        $response->assertSee('Presencial');
        $response->assertSee('Rosario, Santa Fe');
        $response->assertSee(route('meetups.login', $meetup), false);
        $response->assertDontSee('Resumen reservado');
        $response->assertDontSee('reservada');
        $response->assertDontSee('Centro Cultural Secreto');
        $response->assertDontSee('Mitre 1234');
        $response->assertDontSee('Equipo Rosario');
        $response->assertDontSee('Tránsitos');
        $response->assertDontSee('GrupoSecreto123');
    }

    public function test_guests_see_the_attendee_count_only_when_someone_signed_up(): void
    {
        $meetup = $this->detailedMeetup();

        $this->get(route('meetups.show', $meetup))->assertDontSee('personas van')->assertDontSee('persona va');

        $meetup->attendees()->attach(User::factory()->count(3)->create());

        $this->get(route('meetups.show', $meetup))->assertSee('3 personas van');
    }

    public function test_the_login_link_brings_guests_back_to_the_charla(): void
    {
        $meetup = $this->detailedMeetup();

        $this->get(route('meetups.login', $meetup))->assertRedirect(route('login'));
        $this->assertSame(route('meetups.login', $meetup), session('url.intended'));

        $this->actingAs($this->verifiedUser())
            ->get(route('meetups.login', $meetup))
            ->assertRedirect(route('meetups.show', $meetup));
    }

    public function test_new_accounts_come_back_to_the_charla_after_verifying_their_email(): void
    {
        $meetup = $this->detailedMeetup();

        $this->get(route('meetups.show', $meetup))->assertSee(route('meetups.signup', $meetup), false);

        $this->get(route('meetups.signup', $meetup))->assertRedirect(route('register'));
        $this->assertSame(route('meetups.show', $meetup), session('url.intended'));

        $user = User::factory()->create(['email_verified_at' => null]);
        $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($verificationUrl)->assertRedirect(route('meetups.show', $meetup));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_users_are_sent_to_verify_and_brought_back(): void
    {
        $meetup = $this->detailedMeetup();
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)->get(route('meetups.signup', $meetup))->assertRedirect(route('verification.notice'));
        $this->assertSame(route('meetups.show', $meetup), session('url.intended'));
    }

    public function test_verified_users_go_straight_to_the_charla_from_the_signup_link(): void
    {
        $meetup = $this->detailedMeetup();

        $this->actingAs($this->verifiedUser())
            ->get(route('meetups.signup', $meetup))
            ->assertRedirect(route('meetups.show', $meetup));
    }

    public function test_signup_link_of_a_draft_is_not_found(): void
    {
        $this->get(route('meetups.signup', Meetup::factory()->create()))->assertNotFound();
    }

    public function test_logged_in_users_see_details_but_not_the_private_links(): void
    {
        $meetup = $this->detailedMeetup(['modality' => 'hybrid', 'virtual_url' => 'https://meet.google.com/llamada-secreta']);

        $response = $this->actingAs($this->verifiedUser())->get(route('meetups.show', $meetup));

        $response->assertOk();
        $response->assertSee('Resumen reservado');
        $response->assertSee('<strong>reservada</strong>', false);
        $response->assertSee('Centro Cultural Secreto');
        $response->assertSee('Equipo Rosario');
        $response->assertSee('Tránsitos');
        $response->assertSee('Voy, anotarme');
        $response->assertDontSee('GrupoSecreto123');
        $response->assertDontSee('llamada-secreta');
    }

    public function test_attendees_see_the_whatsapp_group_call_link_and_calendar(): void
    {
        $meetup = $this->detailedMeetup(['modality' => 'hybrid', 'virtual_url' => 'https://meet.google.com/llamada-secreta']);
        $user = $this->verifiedUser();
        $meetup->attendees()->attach($user);

        $response = $this->actingAs($user)->get(route('meetups.show', $meetup));

        $response->assertSee('https://chat.whatsapp.com/GrupoSecreto123', false);
        $response->assertSee('https://meet.google.com/llamada-secreta', false);
        $response->assertSee('calendar.google.com', false);
        $response->assertSee(route('meetups.calendar', $meetup), false);
        $response->assertSee('desanotarme');
    }

    public function test_online_charla_without_call_link_points_to_the_group(): void
    {
        $meetup = Meetup::factory()->published()->virtual()->create(['virtual_url' => null]);
        $user = $this->verifiedUser();
        $meetup->attendees()->attach($user);

        $this->actingAs($user)->get(route('meetups.show', $meetup))
            ->assertSee('El link de la llamada se comparte en el grupo de WhatsApp.');
    }

    public function test_signing_up_reveals_the_group_and_sends_the_confirmation(): void
    {
        Mail::fake();
        $meetup = $this->detailedMeetup();
        $user = $this->verifiedUser();

        $this->actingAs($user)
            ->post(route('meetups.attend', $meetup))
            ->assertRedirect(route('meetups.show', $meetup));

        $this->assertTrue($meetup->hasAttendee($user));
        Mail::assertSent(MeetupRsvpConfirmed::class, function (MeetupRsvpConfirmed $mail) use ($user, $meetup): bool {
            return $mail->hasTo($user->email)
                && $mail->meetup->is($meetup)
                && str_contains($mail->render(), 'GrupoSecreto123');
        });
    }

    public function test_signing_up_twice_does_not_duplicate_nor_resend(): void
    {
        Mail::fake();
        $meetup = $this->detailedMeetup();
        $user = $this->verifiedUser();

        $this->actingAs($user)->post(route('meetups.attend', $meetup));
        $this->actingAs($user)->post(route('meetups.attend', $meetup));

        $this->assertSame(1, $meetup->attendees()->count());
        Mail::assertSentCount(1);
    }

    public function test_unverified_users_cannot_sign_up(): void
    {
        $meetup = $this->detailedMeetup();
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)->get(route('meetups.show', $meetup))
            ->assertSee('Verificá tu email')
            ->assertSee(route('meetups.signup', $meetup), false);
        $this->actingAs($user)->post(route('meetups.attend', $meetup))->assertRedirect(route('verification.notice'));

        $this->assertFalse($meetup->hasAttendee($user));
    }

    public function test_guests_cannot_sign_up(): void
    {
        $meetup = $this->detailedMeetup();

        $this->post(route('meetups.attend', $meetup))->assertRedirect(route('login'));
        $this->assertSame(0, $meetup->attendees()->count());
    }

    public function test_a_full_charla_rejects_new_sign_ups(): void
    {
        Mail::fake();
        $meetup = $this->detailedMeetup(['capacity' => 1]);
        $meetup->attendees()->attach(User::factory()->create());
        $user = $this->verifiedUser();

        $this->actingAs($user)->get(route('meetups.show', $meetup))->assertSee('Cupo completo.');

        $this->actingAs($user)
            ->from(route('meetups.show', $meetup))
            ->post(route('meetups.attend', $meetup))
            ->assertSessionHas('error', 'El cupo de esta charla ya está completo.');

        $this->assertFalse($meetup->hasAttendee($user));
        Mail::assertNothingSent();
    }

    public function test_attendees_can_withdraw_before_it_starts(): void
    {
        $meetup = $this->detailedMeetup();
        $user = $this->verifiedUser();
        $meetup->attendees()->attach($user);

        $this->actingAs($user)->delete(route('meetups.withdraw', $meetup))->assertRedirect(route('meetups.show', $meetup));

        $this->assertFalse($meetup->hasAttendee($user));
    }

    public function test_sign_up_changes_are_closed_once_it_started(): void
    {
        $meetup = Meetup::factory()->published()->inProgress()->create();
        $attendee = $this->verifiedUser();
        $meetup->attendees()->attach($attendee);
        $newcomer = $this->verifiedUser();

        $this->actingAs($newcomer)->post(route('meetups.attend', $meetup))->assertSessionHas('error');
        $this->actingAs($attendee)->delete(route('meetups.withdraw', $meetup))->assertSessionHas('error');

        $this->assertFalse($meetup->hasAttendee($newcomer));
        $this->assertTrue($meetup->hasAttendee($attendee));
        $this->actingAs($attendee)->get(route('meetups.show', $meetup))
            ->assertSee('Esta charla ya comenzó.')
            ->assertSee($meetup->whatsapp_url, false);
    }

    public function test_cancelled_charla_shows_a_banner_and_rejects_sign_ups(): void
    {
        $meetup = Meetup::factory()->cancelled()->create(['cancellation_reason' => 'Lluvia intensa']);
        $user = $this->verifiedUser();

        $this->get(route('meetups.show', $meetup))->assertSee('Esta charla fue cancelada.')->assertSee('Lluvia intensa');

        $this->actingAs($user)->post(route('meetups.attend', $meetup))->assertSessionHas('error', 'Esta charla fue cancelada.');
        $this->assertFalse($meetup->hasAttendee($user));
    }

    public function test_drafts_are_hidden_from_everyone_but_managers(): void
    {
        $meetup = Meetup::factory()->create();

        $this->get(route('meetups.show', $meetup))->assertNotFound();
        $this->actingAs($this->verifiedUser())->get(route('meetups.show', $meetup))->assertNotFound();
        $this->actingAs($this->verifiedUser())->post(route('meetups.attend', $meetup))->assertNotFound();
        $this->get(route('meetups.index'))->assertDontSee($meetup->title);
    }

    public function test_index_lists_upcoming_then_past_charlas(): void
    {
        Meetup::factory()->published()->create(['title' => 'Charla de la semana que viene', 'starts_at' => now()->addWeek()]);
        Meetup::factory()->published()->create(['title' => 'Charla de mañana', 'starts_at' => now()->addDay()]);
        Meetup::factory()->published()->past()->create(['title' => 'Charla pasada']);

        $this->get(route('meetups.index'))
            ->assertOk()
            ->assertSeeInOrder(['Próximas charlas', 'Charla de mañana', 'Charla de la semana que viene', 'Pasadas', 'Charla pasada']);
    }

    public function test_index_shows_the_charlas_the_user_signed_up_for(): void
    {
        $user = $this->verifiedUser();
        $mine = Meetup::factory()->published()->create(['title' => 'Mi charla']);
        $mine->attendees()->attach($user);

        $this->actingAs($user)->get(route('meetups.index'))->assertSeeInOrder(['Te anotaste', 'Mi charla', 'Próximas charlas']);
        $this->actingAs($this->verifiedUser())->get(route('meetups.index'))->assertDontSee('Te anotaste');
    }

    public function test_index_filters_by_audience(): void
    {
        Meetup::factory()->published()->create(['title' => 'Para tránsitos', 'audiences' => [MeetupAudience::Transit]]);
        Meetup::factory()->published()->create(['title' => 'Para rescatistas', 'audiences' => [MeetupAudience::Rescuers]]);

        $this->actingAs($this->verifiedUser())
            ->get(route('meetups.index', ['publico' => 'transit']))
            ->assertSee('Para tránsitos')
            ->assertDontSee('Para rescatistas');
    }

    public function test_calendar_file_is_only_for_attendees(): void
    {
        $meetup = $this->detailedMeetup();
        $user = $this->verifiedUser();

        $this->actingAs($user)->get(route('meetups.calendar', $meetup))->assertForbidden();

        $meetup->attendees()->attach($user);

        $response = $this->actingAs($user)->get(route('meetups.calendar', $meetup));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $this->assertStringContainsString('BEGIN:VEVENT', $response->getContent());
        $this->assertStringContainsString('SUMMARY:Cómo difundir un caso', $response->getContent());
        $this->assertStringContainsString('Centro Cultural Secreto\, Mitre 1234', $response->getContent());
    }

    public function test_calendar_times_are_in_utc(): void
    {
        $meetup = Meetup::factory()->published()->create([
            'starts_at' => '2026-12-01 19:00:00',
            'duration_minutes' => 90,
        ]);

        $calendar = app(MeetupCalendar::class);

        $this->assertStringContainsString('DTSTART:20261201T220000Z', $calendar->ics($meetup));
        $this->assertStringContainsString('DTEND:20261201T233000Z', $calendar->ics($meetup));
        $this->assertStringContainsString('dates=20261201T220000Z%2F20261201T233000Z', $calendar->googleUrl($meetup));
    }

    public function test_landing_pill_points_to_the_next_charla_and_can_be_dismissed(): void
    {
        Meetup::factory()->published()->create(['title' => 'La siguiente', 'starts_at' => now()->addWeeks(2)]);
        $next = Meetup::factory()->published()->create(['title' => 'La próxima', 'starts_at' => now()->addDays(2)]);
        Meetup::factory()->create(['title' => 'Borrador antes', 'starts_at' => now()->addDay()]);

        $html = $this->blade('<x-next-meetup-pill />');

        $html->assertSee('La próxima');
        $html->assertDontSee('La siguiente');
        $html->assertSee(route('meetups.show', $next), false);
        $html->assertSee('meetup_pill_dismissed_'.$next->id, false);
    }

    public function test_landing_pill_hides_without_upcoming_charlas(): void
    {
        Meetup::factory()->published()->past()->create();

        $this->assertSame('', trim((string) $this->blade('<x-next-meetup-pill />')));
    }
}
