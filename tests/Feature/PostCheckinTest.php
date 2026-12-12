<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PetCheckinController;
use App\Http\Controllers\PostCheckinController;
use App\Listeners\NotifyCheckinAnswer;
use App\Mail\PostCheckinEmail;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostCheckin;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\PostCheckinAnswered as PostCheckinAnsweredNotification;
use App\Services\Checkin\CheckinQuestionnaire;
use App\Services\Checkin\RecordCheckinAnswer;
use App\Services\Checkin\SendPostCheckin;
use App\Utils\Enums\PostCheckinAnswer;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetCheckinController::class)]
#[CoversClass(PostCheckinController::class)]
#[CoversClass(SendPostCheckin::class)]
#[CoversClass(RecordCheckinAnswer::class)]
#[CoversClass(CheckinQuestionnaire::class)]
#[CoversClass(NotifyCheckinAnswer::class)]
#[CoversClass(PostCheckinAnsweredNotification::class)]
class PostCheckinTest extends TestCase
{
    use DatabaseTransactions;

    private function moderator(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage posts');
        $user->givePermissionTo('manage posts');

        return $user;
    }

    private function lostCase(?User $owner = null, array $attributes = []): LostPet
    {
        $pet = Pet::factory()->create(['name' => 'Rocco']);

        return LostPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'pet_name' => 'Rocco',
            'user_id' => $owner?->id,
            'contact_id' => Contact::factory()->create(['email' => 'familia@example.com'])->id,
            'status' => PostStatus::ACTIVE->value,
        ], $attributes));
    }

    private function checkinFor(LostPet|FoundPet|SeenPet $post, array $attributes = []): PostCheckin
    {
        return PostCheckin::factory()->create(array_merge([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->getKey(),
            'pet_id' => $post->petable_id,
            'email' => 'familia@example.com',
            'name' => 'Ana',
        ], $attributes));
    }

    public function test_moderator_sends_a_checkin_and_it_is_recorded(): void
    {
        Mail::fake();

        $post = $this->lostCase();

        $this->actingAs($this->moderator())
            ->post(route('admin.pets.checkin.send', $post->petable_id))
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(PostCheckinEmail::class, fn (PostCheckinEmail $mail): bool => $mail->hasTo('familia@example.com'));

        $checkin = PostCheckin::query()->where('post_id', $post->id)->firstOrFail();

        $this->assertNotNull($checkin->sent_at);
        $this->assertNull($checkin->responded_at);
        $this->assertSame($post->petable_id, $checkin->pet_id);
    }

    public function test_the_account_email_wins_over_the_form_contact(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['email' => 'cuenta@example.com']);
        $post = $this->lostCase($owner);

        $this->actingAs($this->moderator())
            ->post(route('admin.pets.checkin.send', $post->petable_id))
            ->assertSessionHas('success');

        Mail::assertSent(PostCheckinEmail::class, fn (PostCheckinEmail $mail): bool => $mail->hasTo('cuenta@example.com'));
    }

    public function test_a_case_without_any_email_cannot_be_checked(): void
    {
        Mail::fake();

        $post = $this->lostCase(null, [
            'contact_id' => Contact::factory()->create(['email' => null])->id,
        ]);

        $this->actingAs($this->moderator())
            ->post(route('admin.pets.checkin.send', $post->petable_id))
            ->assertSessionHas('error');

        Mail::assertNothingSent();
        $this->assertSame(0, PostCheckin::query()->where('post_id', $post->id)->count());
    }

    public function test_a_second_checkin_is_blocked_while_the_first_is_unanswered(): void
    {
        Mail::fake();

        $post = $this->lostCase();
        $this->checkinFor($post);

        $this->actingAs($this->moderator())
            ->post(route('admin.pets.checkin.send', $post->petable_id))
            ->assertSessionHas('error');

        Mail::assertNothingSent();
    }

    public function test_forcing_resends_the_checkin(): void
    {
        Mail::fake();

        $post = $this->lostCase();
        $this->checkinFor($post);

        $this->actingAs($this->moderator())
            ->post(route('admin.pets.checkin.send', $post->petable_id), ['force' => 1])
            ->assertSessionHas('success');

        Mail::assertSent(PostCheckinEmail::class);
        $this->assertSame(2, PostCheckin::query()->where('post_id', $post->id)->count());
    }

    public function test_users_without_the_permission_cannot_send_a_checkin(): void
    {
        Mail::fake();

        $post = $this->lostCase();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.pets.checkin.send', $post->petable_id))
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_the_email_renders_one_link_per_option(): void
    {
        $post = $this->lostCase();
        $checkin = $this->checkinFor($post);

        $rendered = (new PostCheckinEmail($checkin))->render();

        $this->assertStringContainsString('¿Seguís buscando a Rocco?', $rendered);
        $this->assertStringContainsString($checkin->url().'?opcion='.PostCheckinAnswer::StillOpen->value, $rendered);
        $this->assertStringContainsString($checkin->url().'?opcion='.PostCheckinAnswer::Closed->value, $rendered);
        $this->assertStringNotContainsString('opcion='.PostCheckinAnswer::Adopted->value, $rendered);
    }

    public function test_the_checkin_page_asks_the_question_for_a_lost_pet(): void
    {
        $checkin = $this->checkinFor($this->lostCase());

        $this->get($checkin->url())
            ->assertOk()
            ->assertSee('¿Seguís buscando a Rocco?')
            ->assertSee('Sí, la seguimos buscando');

        $this->assertNotNull($checkin->refresh()->opened_at);
    }

    public function test_the_option_from_the_email_link_arrives_pre_selected(): void
    {
        $checkin = $this->checkinFor($this->lostCase());

        $html = $this->get($checkin->url().'?opcion='.PostCheckinAnswer::Closed->value)
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/value="'.PostCheckinAnswer::Closed->value.'"[^>]*checked/',
            $html,
            'the option named in the link should arrive checked'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/value="'.PostCheckinAnswer::StillOpen->value.'"[^>]*checked/',
            $html,
            'only the option named in the link should be checked'
        );
    }

    public function test_the_checkin_page_asks_the_transit_question_for_a_found_pet(): void
    {
        $pet = Pet::factory()->create(['name' => 'Luna']);
        $post = FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'pet_name' => 'Luna',
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->get($this->checkinFor($post)->url())
            ->assertOk()
            ->assertSee('¿Luna sigue con vos?')
            ->assertSee('Quedó en adopción');
    }

    public function test_an_unknown_token_is_a_404(): void
    {
        $this->get(route('post-checkin.show', ['postCheckin' => 'nope']))->assertNotFound();
    }

    public function test_answering_that_the_case_is_open_keeps_the_post_and_records_a_heartbeat(): void
    {
        $post = $this->lostCase(null, ['last_heartbeat_at' => now()->subMonth()]);
        $checkin = $this->checkinFor($post);

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::StillOpen->value,
            'note' => 'La vimos cerca de la plaza',
        ])->assertRedirect($checkin->url());

        $checkin->refresh();
        $this->assertSame(PostCheckinAnswer::StillOpen, $checkin->answer);
        $this->assertSame('La vimos cerca de la plaza', $checkin->note);
        $this->assertNotNull($checkin->responded_at);

        $post->refresh();
        $this->assertSame(PostStatus::ACTIVE->value, $post->status);
        $this->assertTrue($post->last_heartbeat_at->isToday());
    }

    public function test_answering_that_the_search_stopped_closes_the_post(): void
    {
        $post = $this->lostCase();
        $checkin = $this->checkinFor($post);

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::Closed->value,
        ])->assertRedirect($checkin->url());

        $this->assertSame(PostStatus::DESISTED->value, $post->refresh()->status);
    }

    public function test_answering_reunited_sends_the_family_to_the_reunion_form(): void
    {
        $post = $this->lostCase();
        $checkin = $this->checkinFor($post);

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::Reunited->value,
        ])->assertRedirect(route('pet.action.reunited.create', $post->petable_id));

        $this->assertSame(PostCheckinAnswer::Reunited, $checkin->refresh()->answer);
        $this->assertSame(PostStatus::ACTIVE->value, $post->refresh()->status, 'the reunion form closes the post, not the check-in');
    }

    public function test_an_answer_that_does_not_belong_to_the_post_type_is_rejected(): void
    {
        $post = $this->lostCase();
        $checkin = $this->checkinFor($post);

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::Adopted->value,
        ])->assertSessionHasErrors('answer');

        $this->assertNull($checkin->refresh()->answer);
        $this->assertSame(PostStatus::ACTIVE->value, $post->refresh()->status);
    }

    public function test_an_already_answered_checkin_cannot_be_answered_again(): void
    {
        $post = $this->lostCase();
        $checkin = $this->checkinFor($post, [
            'answer' => PostCheckinAnswer::StillOpen->value,
            'responded_at' => now()->subDay(),
        ]);

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::Closed->value,
        ])->assertSessionHas('error');

        $this->assertSame(PostCheckinAnswer::StillOpen, $checkin->refresh()->answer);
        $this->assertSame(PostStatus::ACTIVE->value, $post->refresh()->status);
    }

    public function test_an_expired_link_cannot_be_answered(): void
    {
        $post = $this->lostCase();
        $checkin = $this->checkinFor($post, ['expires_at' => now()->subDay()]);

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::Closed->value,
        ])->assertSessionHas('error');

        $this->assertNull($checkin->refresh()->answer);
        $this->assertSame(PostStatus::ACTIVE->value, $post->refresh()->status);
    }

    public function test_a_post_already_resolved_by_someone_else_is_left_alone(): void
    {
        $post = $this->lostCase(null, ['status' => PostStatus::REUNITED->value]);
        $checkin = $this->checkinFor($post);

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::Closed->value,
        ])->assertRedirect($checkin->url());

        $this->assertSame(PostStatus::REUNITED->value, $post->refresh()->status);
        $this->assertSame(PostCheckinAnswer::Closed, $checkin->refresh()->answer);
    }

    public function test_the_board_lists_answered_checkins_by_default(): void
    {
        $answered = $this->checkinFor($this->lostCase(), [
            'email' => 'respondio@example.com',
            'answer' => PostCheckinAnswer::Reunited,
            'responded_at' => now(),
            'note' => 'Apareció en la plaza',
        ]);
        $pending = $this->checkinFor($this->lostCase(), ['email' => 'espera@example.com']);

        $this->actingAs($this->moderator())
            ->get(route('admin.checkins.index'))
            ->assertOk()
            ->assertSee('respondio@example.com')
            ->assertSee('Apareció en la plaza')
            ->assertSee(PostCheckinAnswer::Reunited->label())
            ->assertDontSee($pending->email);

        $this->assertNotNull($answered->responded_at);
    }

    public function test_the_board_filters_by_state_and_by_answer(): void
    {
        $this->checkinFor($this->lostCase(), [
            'email' => 'respondio@example.com',
            'answer' => PostCheckinAnswer::StillOpen,
            'responded_at' => now(),
        ]);
        $this->checkinFor($this->lostCase(), ['email' => 'espera@example.com']);
        $this->checkinFor($this->lostCase(), [
            'email' => 'vencio@example.com',
            'expires_at' => now()->subDay(),
        ]);

        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->get(route('admin.checkins.index', ['estado' => 'pendientes']))
            ->assertOk()
            ->assertSee('espera@example.com')
            ->assertDontSee('vencio@example.com')
            ->assertDontSee('respondio@example.com');

        $this->actingAs($moderator)
            ->get(route('admin.checkins.index', ['estado' => 'vencidos']))
            ->assertOk()
            ->assertSee('vencio@example.com')
            ->assertDontSee('espera@example.com');

        $this->actingAs($moderator)
            ->get(route('admin.checkins.index', ['respuesta' => PostCheckinAnswer::Deceased->value]))
            ->assertOk()
            ->assertDontSee('respondio@example.com')
            ->assertSee('No hay chequeos con este filtro.');
    }

    public function test_the_board_searches_by_pet_reference_and_email(): void
    {
        $post = $this->lostCase();
        $this->checkinFor($post, [
            'email' => 'buscada@example.com',
            'answer' => PostCheckinAnswer::StillOpen,
            'responded_at' => now(),
        ]);
        $this->checkinFor($this->lostCase(), [
            'email' => 'otra@example.com',
            'answer' => PostCheckinAnswer::StillOpen,
            'responded_at' => now(),
        ]);

        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->get(route('admin.checkins.index', ['q' => $post->petable->reference()]))
            ->assertOk()
            ->assertSee('buscada@example.com')
            ->assertDontSee('otra@example.com');

        $this->actingAs($moderator)
            ->get(route('admin.checkins.index', ['q' => 'otra@example.com']))
            ->assertOk()
            ->assertSee('otra@example.com')
            ->assertDontSee('buscada@example.com');
    }

    public function test_the_board_is_closed_to_users_without_the_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.checkins.index'))
            ->assertForbidden();
    }

    public function test_the_widget_shows_on_the_pet_post_for_moderators_only(): void
    {
        $post = $this->lostCase(null, []);

        $this->actingAs($this->moderator())
            ->get(route('pet.profile', $post->petable_id))
            ->assertOk()
            ->assertSee('Chequeo de estado');

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $post->petable_id))
            ->assertOk()
            ->assertDontSee('Chequeo de estado');
    }

    public function test_an_answer_alerts_the_moderation_chat(): void
    {
        config(['services.telegram-bot-api.chat_id' => '-100999']);
        Notification::fake();

        $post = $this->lostCase();
        $checkin = $this->checkinFor($post);

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::Closed->value,
            'note' => 'Se mudaron y dejaron de buscar',
        ])->assertRedirect($checkin->url());

        Notification::assertSentOnDemand(
            PostCheckinAnsweredNotification::class,
            function (PostCheckinAnsweredNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($checkin): bool {
                $text = $notification->toTelegram($notifiable)->getPayloadValue('text');

                return $channels === ['telegram']
                    && $notifiable->routes['telegram'] === '-100999'
                    && $notification->checkin->is($checkin)
                    && str_contains($text, 'Rocco')
                    && str_contains($text, PostCheckinAnswer::Closed->label())
                    && str_contains($text, PostStatus::DESISTED->label())
                    && str_contains($text, 'Se mudaron y dejaron de buscar');
            }
        );
    }

    public function test_the_alert_quotes_a_long_note_only_up_to_the_limit(): void
    {
        config(['services.telegram-bot-api.chat_id' => '-100999']);
        Notification::fake();

        $checkin = $this->checkinFor($this->lostCase());

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::StillOpen->value,
            'note' => str_repeat('a', 400),
        ]);

        Notification::assertSentOnDemand(
            PostCheckinAnsweredNotification::class,
            function (PostCheckinAnsweredNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
                $text = $notification->toTelegram($notifiable)->getPayloadValue('text');

                return str_contains($text, str_repeat('a', 300).'...')
                    && ! str_contains($text, str_repeat('a', 301));
            }
        );
    }

    public function test_no_alert_is_sent_when_no_moderation_chat_is_configured(): void
    {
        config(['services.telegram-bot-api.chat_id' => null]);
        Notification::fake();

        $checkin = $this->checkinFor($this->lostCase());

        $this->post(route('post-checkin.answer', ['postCheckin' => $checkin->token]), [
            'answer' => PostCheckinAnswer::StillOpen->value,
        ]);

        Notification::assertNothingSent();
    }
}
