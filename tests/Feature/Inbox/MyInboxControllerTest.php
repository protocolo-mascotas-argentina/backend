<?php

namespace Tests\Feature\Inbox;

use App\Http\Controllers\ConversationMessagesController;
use App\Http\Controllers\MyInboxController;
use App\Models\User;
use App\Services\Inbox\Inbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(MyInboxController::class)]
#[CoversClass(ConversationMessagesController::class)]
class MyInboxControllerTest extends TestCase
{
    use BuildsInboxThreads;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get(route('inbox.index'))->assertRedirect(route('login'));
    }

    public function test_an_empty_inbox_says_so(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertSee('Todavía no recibiste mensajes.');
    }

    public function test_the_inbox_lists_threads_with_the_other_side_and_the_pet(): void
    {
        [, $owner, $finder] = $this->postThread();

        $this->actingAs($owner)
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertSee('Marta Gómez')
            ->assertSee('Creo que vi a Toby en la plaza.')
            ->assertSee('Sin leer', false);

        $this->actingAs($finder)
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertSee('Familia de Toby');
    }

    public function test_opening_a_thread_marks_it_read(): void
    {
        [$conversation, $owner] = $this->postThread();

        $this->actingAs($owner)
            ->get(route('inbox.show', $conversation))
            ->assertOk()
            ->assertSee('Creo que vi a Toby en la plaza.')
            ->assertSee(route('inbox.reply', $conversation), false);

        $this->assertSame(0, app(Inbox::class)->unreadThreadCount($owner));
    }

    public function test_strangers_cannot_open_a_thread(): void
    {
        [$conversation] = $this->postThread();

        $this->actingAs(User::factory()->create())
            ->get(route('inbox.show', $conversation))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('inbox.reply', $conversation), ['body' => 'Hola'])
            ->assertForbidden();
    }

    public function test_replying_without_javascript_redirects_back_to_the_thread(): void
    {
        [$conversation, $owner] = $this->postThread();

        $this->actingAs($owner)
            ->post(route('inbox.reply', $conversation), ['body' => '¡Gracias! ¿A qué hora?'])
            ->assertRedirect(route('inbox.show', $conversation).'#ultimo');

        $this->assertSame('¡Gracias! ¿A qué hora?', $conversation->messages()->get()->last()->body);
    }

    public function test_replying_with_javascript_returns_the_rendered_line(): void
    {
        [$conversation, $owner] = $this->postThread();

        $response = $this->actingAs($owner)
            ->postJson(route('inbox.reply', $conversation), ['body' => 'Te escribo enseguida.'])
            ->assertOk();

        $this->assertStringContainsString('Te escribo enseguida.', $response->json('html'));
        $this->assertSame($conversation->messages()->max('id'), $response->json('last_id'));
    }

    public function test_an_empty_reply_is_rejected(): void
    {
        [$conversation, $owner] = $this->postThread();

        $this->actingAs($owner)
            ->postJson(route('inbox.reply', $conversation), ['body' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');
    }

    public function test_a_legacy_thread_shows_why_it_cannot_be_answered(): void
    {
        $owner = User::factory()->create();
        $conversation = $this->legacyThread($this->lostPost($owner), ['name' => 'Vecina Marta', 'body' => 'La vi ayer.']);

        $this->actingAs($owner)
            ->get(route('inbox.show', $conversation))
            ->assertOk()
            ->assertSee('Vecina Marta')
            ->assertSee('no admite respuestas');

        $this->actingAs($owner)
            ->postJson(route('inbox.reply', $conversation), ['body' => 'Hola'])
            ->assertForbidden();
    }

    public function test_polling_returns_only_newer_lines_and_marks_them_read(): void
    {
        [$conversation, $owner, $finder] = $this->postThread();
        $firstId = $conversation->messages()->max('id');
        app(Inbox::class)->send($conversation, $finder, 'Ahora está en la esquina.');

        $response = $this->actingAs($owner)
            ->getJson(route('inbox.poll', ['conversation' => $conversation, 'after' => $firstId]))
            ->assertOk();

        $this->assertStringContainsString('Ahora está en la esquina.', $response->json('html'));
        $this->assertStringNotContainsString('Creo que vi a Toby', $response->json('html'));
        $this->assertSame(0, app(Inbox::class)->unreadThreadCount($owner));
    }

    public function test_archiving_moves_the_thread_to_the_archive_tab(): void
    {
        [$conversation, $owner] = $this->postThread();

        $this->actingAs($owner)->post(route('inbox.archive', $conversation))->assertRedirect(route('inbox.index'));

        $this->actingAs($owner)->get(route('inbox.index'))->assertDontSee('Marta Gómez');
        $this->actingAs($owner)->get(route('inbox.index', ['archivadas' => 1]))->assertSee('Marta Gómez');

        $this->actingAs($owner)->post(route('inbox.unarchive', $conversation))->assertRedirect(route('inbox.show', $conversation));
        $this->actingAs($owner)->get(route('inbox.index'))->assertSee('Marta Gómez');
    }

    public function test_risky_lines_carry_a_warning_for_the_reader(): void
    {
        [$conversation, $owner] = $this->postThread('Tengo a tu perro, pasame la recompensa por transferencia.');

        $this->actingAs($owner)
            ->get(route('inbox.show', $conversation))
            ->assertSee('data-risk-warning', false)
            ->assertSee('Nunca transfieras');
    }

    public function test_checking_the_inbox_counts_as_a_heartbeat_on_open_posts(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner, ['last_heartbeat_at' => null]);

        $this->actingAs($owner)->get(route('inbox.index'))->assertOk();

        $this->assertNotNull($post->fresh()->last_heartbeat_at);
    }
}
