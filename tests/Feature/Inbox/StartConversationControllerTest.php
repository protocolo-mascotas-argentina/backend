<?php

namespace Tests\Feature\Inbox;

use App\Enums\ConversationKind;
use App\Http\Controllers\StartConversationController;
use App\Models\Conversation;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(StartConversationController::class)]
class StartConversationControllerTest extends TestCase
{
    use BuildsInboxThreads;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_guests_log_in_first_and_come_back_to_the_compose_page(): void
    {
        $post = $this->lostPost(User::factory()->create());

        $this->get(route('inbox.compose', $post->petable))->assertRedirect(route('login'));

        $this->assertSame(route('inbox.compose', $post->petable), session('url.intended'));
    }

    public function test_guests_cannot_post_a_message(): void
    {
        $post = $this->lostPost(User::factory()->create());

        $this->post(route('inbox.start', $post->petable), ['body' => 'Hola'])->assertRedirect(route('login'));

        $this->assertSame(0, Conversation::query()->count());
    }

    public function test_a_member_sees_the_compose_form(): void
    {
        $post = $this->lostPost(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('inbox.compose', $post->petable))
            ->assertOk()
            ->assertSee('Escribile a la familia de Toby')
            ->assertSee(route('inbox.start', $post->petable), false);
    }

    public function test_sending_opens_a_thread_and_lands_in_it(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $finder = User::factory()->create();

        $response = $this->actingAs($finder)->post(route('inbox.start', $post->petable), ['body' => 'La vi en Caballito.']);

        $conversation = Conversation::query()->sole();
        $response->assertRedirect(route('inbox.show', $conversation));
        $this->assertSame(ConversationKind::Post, $conversation->kind);
        $this->assertNotNull($conversation->participantFor($owner));
    }

    public function test_a_member_with_a_thread_is_sent_into_it(): void
    {
        [$conversation, , $finder] = $this->postThread();

        $this->actingAs($finder)
            ->get(route('inbox.compose', $conversation->pet()))
            ->assertRedirect(route('inbox.show', $conversation));

        $this->actingAs($finder)
            ->post(route('inbox.start', $conversation->pet()), ['body' => 'Una cosa más.'])
            ->assertRedirect(route('inbox.show', $conversation));

        $this->assertSame(1, Conversation::query()->count());
        $this->assertSame(2, $conversation->messages()->count());
    }

    public function test_the_owner_cannot_write_to_their_own_post(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);

        $this->actingAs($owner)
            ->get(route('inbox.compose', $post->petable))
            ->assertOk()
            ->assertSee('data-start-blocker', false);

        $this->actingAs($owner)
            ->post(route('inbox.start', $post->petable), ['body' => 'Hola'])
            ->assertRedirect(route('inbox.compose', $post->petable));

        $this->assertSame(0, Conversation::query()->count());
    }

    public function test_closed_posts_refuse_new_threads(): void
    {
        $post = $this->lostPost(User::factory()->create(), ['status' => PostStatus::DECEASED->value]);

        $this->actingAs(User::factory()->create())
            ->post(route('inbox.start', $post->petable), ['body' => 'Hola'])
            ->assertSessionHas('error');

        $this->assertSame(0, Conversation::query()->count());
    }

    public function test_posts_without_an_account_still_take_messages(): void
    {
        $post = $this->lostPost();

        $this->actingAs(User::factory()->create())
            ->post(route('inbox.start', $post->petable), ['body' => 'La vi en Flores.'])
            ->assertSessionHas('success');

        $this->assertSame(1, Conversation::query()->sole()->participants()->count());
    }

    public function test_new_threads_are_capped_per_day(): void
    {
        $finder = User::factory()->create();
        RateLimiter::clear('inbox-new-thread:'.$finder->id);

        foreach (range(1, StartConversationController::NEW_THREADS_PER_DAY) as $i) {
            $this->actingAs($finder)
                ->post(route('inbox.start', $this->lostPost(User::factory()->create())->petable), ['body' => "Mensaje {$i}"])
                ->assertSessionHas('success');
        }

        $this->actingAs($finder)
            ->post(route('inbox.start', $this->lostPost(User::factory()->create())->petable), ['body' => 'Uno más'])
            ->assertSessionHas('error');

        $this->assertSame(StartConversationController::NEW_THREADS_PER_DAY, Conversation::query()->count());
    }

    public function test_a_member_can_write_to_the_team(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get(route('inbox.team'))->assertOk()->assertSee('Escribile al equipo de Misión Mascota');

        $this->actingAs($member)->post(route('inbox.team.store'), ['body' => 'No puedo renovar mi publicación.']);

        $conversation = Conversation::query()->sole();
        $this->assertSame(ConversationKind::Staff, $conversation->kind);
        $this->assertTrue($conversation->isUnreadForStaff());

        $this->actingAs($member)->get(route('inbox.team'))->assertRedirect(route('inbox.show', $conversation));
    }
}
