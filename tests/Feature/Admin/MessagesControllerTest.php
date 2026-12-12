<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\MessagesController;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Inbox\Inbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Inbox\BuildsInboxThreads;
use Tests\TestCase;

#[CoversClass(MessagesController::class)]
class MessagesControllerTest extends TestCase
{
    use BuildsInboxThreads;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_a_user_without_the_permission_cannot_read_the_messages(): void
    {
        [$conversation] = $this->postThread();
        $member = User::factory()->create();

        $this->actingAs($member)->get(route('admin.messages.index'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.messages.show', $conversation))->assertForbidden();
    }

    public function test_the_list_shows_every_kind_of_thread(): void
    {
        $this->postThread();
        $this->legacyThread($this->lostPost(User::factory()->create()), ['name' => 'Vecina Marta']);
        app(Inbox::class)->send(app(Inbox::class)->teamThreadFor(User::factory()->create(['name' => 'Juan Consulta'])), User::factory()->create(), 'Hola equipo');

        $this->actingAs($this->moderator())
            ->get(route('admin.messages.index'))
            ->assertOk()
            ->assertSee('Marta Gómez → Familia Pérez')
            ->assertSee('Vecina Marta')
            ->assertSee('Juan Consulta')
            ->assertSee('3 conversaciones');
    }

    public function test_pending_lists_team_threads_waiting_for_an_answer(): void
    {
        $inbox = app(Inbox::class);
        $waiting = $inbox->teamThreadFor(User::factory()->create(['name' => 'Espera Respuesta']));
        $inbox->send($waiting, $waiting->starter, 'Ayuda');
        $answered = $inbox->teamThreadFor(User::factory()->create(['name' => 'Ya Atendido']));
        $inbox->send($answered, $answered->starter, 'Ayuda');
        $inbox->send($answered->fresh(), $this->moderator(), 'Listo', asStaff: true);
        $this->postThread();

        $this->actingAs($this->moderator())
            ->get(route('admin.messages.index', ['filter' => 'pending']))
            ->assertOk()
            ->assertSee('Espera Respuesta')
            ->assertDontSee('Ya Atendido')
            ->assertDontSee('Marta Gómez');
    }

    public function test_reported_and_flagged_filters(): void
    {
        [$reported, $owner] = $this->postThread('Hola, la vi.');
        app(Inbox::class)->report($reported->messages->sole(), $owner, null);
        app(Inbox::class)->startAbout(User::factory()->create(['name' => 'Estafador']), $this->lostPost(User::factory()->create()), 'Transferime al CBU 0000003100000000000000');

        $moderator = $this->moderator();

        $this->actingAs($moderator)->get(route('admin.messages.index', ['filter' => 'reported']))
            ->assertSee('Marta Gómez')->assertDontSee('Estafador');

        $this->actingAs($moderator)->get(route('admin.messages.index', ['filter' => 'flagged']))
            ->assertSee('Estafador')->assertDontSee('Marta Gómez');
    }

    public function test_unaddressed_lists_threads_no_family_reads(): void
    {
        app(Inbox::class)->startAbout(User::factory()->create(['name' => 'Sin Destino']), $this->lostPost(), 'La vi.');
        $this->postThread();

        $this->actingAs($this->moderator())
            ->get(route('admin.messages.index', ['filter' => 'unaddressed']))
            ->assertSee('Sin Destino')
            ->assertDontSee('Marta Gómez');
    }

    public function test_search_matches_message_text_and_member_names(): void
    {
        $this->postThread('Está cerca del río');
        app(Inbox::class)->startAbout(User::factory()->create(['name' => 'Otro Vecino']), $this->lostPost(User::factory()->create()), 'Nada que ver');

        $moderator = $this->moderator();

        $this->actingAs($moderator)->get(route('admin.messages.index', ['search' => 'río']))
            ->assertSee('Marta Gómez')->assertDontSee('Otro Vecino');

        $this->actingAs($moderator)->get(route('admin.messages.index', ['search' => 'Otro Vecino']))
            ->assertSee('Otro Vecino')->assertDontSee('Marta Gómez');
    }

    public function test_reading_a_member_thread_is_logged_and_read_only(): void
    {
        [$conversation] = $this->postThread();
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->get(route('admin.messages.show', $conversation))
            ->assertOk()
            ->assertSee('Creo que vi a Toby en la plaza.')
            ->assertSee('Solo lectura')
            ->assertDontSee(route('admin.messages.reply', $conversation), false);

        $this->assertTrue(Activity::query()
            ->where('causer_id', $moderator->id)
            ->where('subject_type', Conversation::class)
            ->where('subject_id', $conversation->id)
            ->exists());

        $this->actingAs($moderator)
            ->post(route('admin.messages.reply', $conversation), ['body' => 'Hola'])
            ->assertSessionHas('error');
    }

    public function test_legacy_contact_details_are_shown_to_the_team(): void
    {
        $conversation = $this->legacyThread($this->lostPost(), ['mobile' => '1155667788', 'email' => 'vecina@example.com']);

        $this->actingAs($this->moderator())
            ->get(route('admin.messages.show', $conversation))
            ->assertSee('1155667788')
            ->assertSee('vecina@example.com');
    }

    public function test_the_team_answers_and_the_member_sees_the_team_name(): void
    {
        $member = User::factory()->create();
        $thread = app(Inbox::class)->teamThreadFor($member);
        app(Inbox::class)->send($thread, $member, 'No puedo renovar.');
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->post(route('admin.messages.reply', $thread), ['body' => 'Ya lo renovamos.'])
            ->assertRedirect(route('admin.messages.show', $thread));

        $reply = $thread->messages()->get()->last();
        $this->assertTrue($reply->sent_as_staff);
        $this->assertSame($moderator->id, $reply->user_id);

        $this->actingAs($member)
            ->get(route('inbox.show', $thread))
            ->assertSee('Equipo Misión Mascota')
            ->assertDontSee('Moderadora Ana');
    }

    public function test_opening_a_team_thread_marks_it_read_and_it_can_be_unread(): void
    {
        $member = User::factory()->create();
        $thread = app(Inbox::class)->teamThreadFor($member);
        app(Inbox::class)->send($thread, $member, 'Hola');
        $moderator = $this->moderator();

        $this->actingAs($moderator)->get(route('admin.messages.show', $thread))->assertOk();
        $this->assertFalse($thread->fresh()->isUnreadForStaff());

        $this->actingAs($moderator)->post(route('admin.messages.mark-unread', $thread))->assertRedirect(route('admin.messages.index'));
        $this->assertTrue($thread->fresh()->isUnreadForStaff());

        $this->actingAs($moderator)->post(route('admin.messages.mark-read', $thread));
        $this->assertFalse($thread->fresh()->isUnreadForStaff());
    }

    public function test_a_moderator_can_start_a_team_thread_with_a_member(): void
    {
        $member = User::factory()->create();

        $this->actingAs($this->moderator())
            ->post(route('admin.messages.start', $member))
            ->assertRedirect(route('admin.messages.show', app(Inbox::class)->teamThreadFor($member)));

        $this->assertSame(1, Conversation::query()->count());
    }

    public function test_a_report_can_be_marked_reviewed(): void
    {
        [$conversation, $owner] = $this->postThread();
        $report = app(Inbox::class)->report($conversation->messages->sole(), $owner, 'Spam');
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->post(route('admin.messages.reports.resolve', $report))
            ->assertSessionHas('success');

        $this->assertSame($moderator->id, $report->fresh()->resolved_by);
    }

    public function test_a_thread_whose_post_lost_its_pet_still_renders(): void
    {
        [$conversation] = $this->postThread();
        $conversation->pet()->delete();

        $moderator = $this->moderator();

        $this->actingAs($moderator)->get(route('admin.messages.index'))->assertOk()->assertSee('Publicación eliminada');
        $this->actingAs($moderator)->get(route('admin.messages.show', $conversation))->assertOk();
    }

    public function test_an_unknown_filter_or_page_size_falls_back(): void
    {
        $this->postThread();

        $this->actingAs($this->moderator())
            ->get(route('admin.messages.index', ['filter' => 'nope', 'per_page' => 7]))
            ->assertOk()
            ->assertViewHas('filter', null)
            ->assertViewHas('perPage', 50);
    }
}
