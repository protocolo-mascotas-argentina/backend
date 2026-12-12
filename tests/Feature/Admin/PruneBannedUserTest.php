<?php

namespace Tests\Feature\Admin;

use App\Console\Commands\PruneBannedUsers;
use App\Enums\BannedIdentifierType;
use App\Http\Controllers\Admin\PruneBannedUserController;
use App\Models\Conversation;
use App\Models\LostPet;
use App\Models\Message;
use App\Models\Pet;
use App\Models\User;
use App\Models\Vote;
use App\Services\AccountDeletion\PruneBannedUser;
use App\Services\Bans\BanList;
use BeyondCode\Comments\Comment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(PruneBannedUser::class)]
#[CoversClass(PruneBannedUserController::class)]
#[CoversClass(PruneBannedUsers::class)]
class PruneBannedUserTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram-bot-api.business_chat_id' => null, 'services.telegram-bot-api.chat_id' => null]);

        foreach (['view dashboard', 'ban users', 'system'] as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
        Role::firstOrCreate(['name' => 'root']);

        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo(['view dashboard', 'ban users', 'system']);
    }

    public function test_the_confirmation_screen_lists_what_goes(): void
    {
        $banned = $this->bannedUser();
        LostPet::factory()->create(['user_id' => $banned->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.prune.show', $banned))
            ->assertOk()
            ->assertSee('1 publicaciones')
            ->assertSee($banned->email);
    }

    public function test_moderators_without_system_can_ban_but_not_prune(): void
    {
        $moderator = User::factory()->create();
        $moderator->givePermissionTo(['view dashboard', 'ban users']);
        $banned = $this->bannedUser();

        $this->actingAs($moderator)->get(route('admin.users.prune.show', $banned))->assertForbidden();
        $this->actingAs($moderator)->delete(route('admin.users.prune.destroy', $banned), ['confirm_email' => $banned->email])->assertForbidden();

        $this->assertModelExists($banned);
    }

    public function test_accounts_that_are_not_banned_root_or_yourself_are_refused(): void
    {
        $active = User::factory()->create();
        $root = $this->bannedUser();
        $root->assignRole('root');
        $this->admin->forceFill(['banned_at' => null])->save();

        foreach ([$active, $root, $this->admin] as $user) {
            $this->actingAs($this->admin)
                ->delete(route('admin.users.prune.destroy', $user), ['confirm_email' => $user->email])
                ->assertRedirect(route('admin.users.index'))
                ->assertSessionHas('error');

            $this->assertModelExists($user);
        }
    }

    public function test_a_wrong_confirmation_email_deletes_nothing(): void
    {
        $banned = $this->bannedUser();

        $this->actingAs($this->admin)
            ->from(route('admin.users.prune.show', $banned))
            ->delete(route('admin.users.prune.destroy', $banned), ['confirm_email' => 'nope@example.com'])
            ->assertSessionHasErrors('confirm_email');

        $this->assertModelExists($banned);
    }

    public function test_pruning_deletes_the_account_and_its_content_and_leaves_it_on_the_ban_list(): void
    {
        $banned = $this->bannedUser(['email' => 'Spam.User@gmail.com', 'google_id' => 'g-spam']);
        $post = LostPet::factory()->create(['user_id' => $banned->id]);
        $petId = $post->petable_id;
        $thread = Conversation::factory()->create(['starter_id' => $banned->id]);
        $otherThread = Conversation::factory()->create();
        $message = Message::factory()->create(['user_id' => $banned->id, 'conversation_id' => $otherThread->id, 'messageable_type' => LostPet::class, 'messageable_id' => $otherThread->subject_id]);
        $comment = Comment::query()->forceCreate(['commentable_type' => Pet::class, 'commentable_id' => $petId, 'comment' => 'spam', 'user_id' => $banned->id, 'is_approved' => true]);
        $vote = Vote::query()->forceCreate(['user_id' => $banned->id, 'votable_type' => Pet::class, 'votable_id' => $petId, 'vote_type' => 'up_vote']);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.prune.destroy', $banned), ['confirm_email' => 'spam.user@gmail.com'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($banned);
        $this->assertDatabaseMissing('lost_pets', ['id' => $post->id]);
        $this->assertDatabaseMissing('pets', ['id' => $petId]);
        $this->assertModelMissing($thread);
        $this->assertModelExists($otherThread);
        $this->assertModelMissing($message);
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
        $this->assertDatabaseMissing(config('vote.votes_table'), ['id' => $vote->id]);

        $banList = app(BanList::class);
        $this->assertTrue($banList->blocks(BannedIdentifierType::Email, 'spamuser@gmail.com'));
        $this->assertTrue($banList->blocks(BannedIdentifierType::Google, 'g-spam'));
        $this->assertDatabaseMissing('banned_identifiers', ['user_id' => $banned->id]);

        $log = Activity::query()->where('description', 'Usuario bloqueado eliminado definitivamente')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($this->admin->id, $log->causer_id);
        $this->assertSame('s***@gmail.com', $log->properties['email']);
        $this->assertSame(1, $log->properties['posts_deleted']);
    }

    public function test_the_command_backfills_the_ban_list_and_prunes_only_banned_accounts(): void
    {
        $bannedBeforeTheList = $this->bannedUser(['email' => 'old@example.com']);
        $active = User::factory()->create();

        $this->artisan('app:prune-banned-users', ['--dry-run' => true])
            ->expectsOutputToContain('[dry-run] #'.$bannedBeforeTheList->id)
            ->assertSuccessful();

        $this->assertModelExists($bannedBeforeTheList);
        $this->assertDatabaseCount('banned_identifiers', 0);

        $this->artisan('app:prune-banned-users', ['--user' => [$bannedBeforeTheList->id]])->assertSuccessful();

        $this->assertModelMissing($bannedBeforeTheList);
        $this->assertModelExists($active);
        $this->assertTrue(app(BanList::class)->blocks(BannedIdentifierType::Email, 'old@example.com'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function bannedUser(array $attributes = []): User
    {
        return User::factory()->create([...$attributes, 'banned_at' => now(), 'ban_reason' => 'Perfil sospechoso']);
    }
}
