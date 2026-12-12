<?php

namespace App\Services\AccountDeletion;

use App\Actions\DeletePetPost;
use App\Enums\BannedIdentifierType;
use App\Models\Conversation;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Message;
use App\Models\SeenPet;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\BannedUserPrunedTelegram;
use App\Services\Bans\BanList;
use BeyondCode\Comments\Comment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Throwable;

/**
 * Deletes a banned account for good. Its identifiers are put on the ban list
 * first (so the backlog of accounts banned before the list existed is covered
 * too), then its posts, threads, messages, comments and votes are deleted and
 * the account goes through DeleteAccountService. Orders stay, with no owner,
 * because they are accounting records.
 */
class PruneBannedUser
{
    public function __construct(
        private BanList $banList,
        private DeletePetPost $deletePetPost,
        private DeleteAccountService $deleteAccountService,
    ) {}

    /**
     * What the confirmation screen warns about before anything is deleted.
     *
     * @return array{posts: int, form_submissions: int, conversations: int, messages: int, comments: int, votes: int}
     */
    public function preview(User $user): array
    {
        return [
            'posts' => $user->lostPets()->count() + $user->foundPets()->count() + $user->seenPets()->count(),
            'form_submissions' => FormSubmission::withTrashed()->where('user_id', $user->id)->count(),
            'conversations' => Conversation::query()->where('starter_id', $user->id)->count(),
            'messages' => Message::query()->where('user_id', $user->id)->count(),
            'comments' => Comment::query()->where('user_id', $user->id)->count(),
            'votes' => Vote::query()->where('user_id', $user->id)->count(),
        ];
    }

    /**
     * @return array{user_id: int, email: string, ban_reason: ?string, posts_deleted: int, form_submissions_deleted: int, conversations_deleted: int, messages_deleted: int, comments_deleted: int, votes_deleted: int, outcome: string, pruned_by: ?string}
     */
    public function execute(User $user, ?User $prunedBy = null): array
    {
        if (! $user->isBanned()) {
            throw new InvalidArgumentException("User {$user->id} is not banned.");
        }

        if ($user->hasRole('root')) {
            throw new InvalidArgumentException("User {$user->id} is root.");
        }

        $this->banList->banUser($user, $user->ban_reason, $prunedBy);

        $summary = [
            'user_id' => $user->id,
            'email' => BanList::mask(BannedIdentifierType::Email, $user->email),
            'ban_reason' => $user->ban_reason,
            'posts_deleted' => $this->deletePosts($user),
            'form_submissions_deleted' => $this->deleteFormSubmissions($user),
            'conversations_deleted' => Conversation::query()->where('starter_id', $user->id)->get()->each->delete()->count(),
            'messages_deleted' => Message::query()->where('user_id', $user->id)->delete(),
            'comments_deleted' => Comment::query()->where('user_id', $user->id)->delete(),
            'votes_deleted' => Vote::query()->where('user_id', $user->id)->delete(),
        ];

        $deletion = $this->deleteAccountService->execute($user, 'Usuario bloqueado: '.($user->ban_reason ?? 'sin motivo'));

        $summary['outcome'] = $deletion['outcome'];
        $summary['pruned_by'] = $prunedBy?->email;

        $log = activity()->withProperties(['type' => 'warning', ...$summary]);

        if ($prunedBy !== null) {
            $log->causedBy($prunedBy);
        }

        $log->log('Usuario bloqueado eliminado definitivamente');

        $this->announce($summary);

        return $summary;
    }

    private function deletePosts(User $user): int
    {
        $deleted = 0;

        foreach ([LostPet::class, FoundPet::class, SeenPet::class] as $postClass) {
            $postClass::query()->where('user_id', $user->id)->get()->each(function (LostPet|FoundPet|SeenPet $post) use (&$deleted): void {
                $pet = $post->petable;

                if ($pet !== null) {
                    $this->deletePetPost->execute($pet);
                } else {
                    $post->forceDelete();
                }

                $deleted++;
            });
        }

        return $deleted;
    }

    /**
     * What is left once the posts are gone: drafts, failed or unprocessed
     * submissions. Only the rows go; files under uploads/ are left alone.
     */
    private function deleteFormSubmissions(User $user): int
    {
        return FormSubmission::withTrashed()
            ->where('user_id', $user->id)
            ->get()
            ->each
            ->forceDelete()
            ->count();
    }

    /**
     * @param  array{user_id: int, email: string, ban_reason: ?string, posts_deleted: int, outcome: string, pruned_by: ?string}  $summary
     */
    private function announce(array $summary): void
    {
        $chatId = config('services.telegram-bot-api.business_chat_id')
            ?: config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)->notify(new BannedUserPrunedTelegram($summary));
        } catch (Throwable $e) {
            Log::error('Failed to announce a pruned banned user.', ['user_id' => $summary['user_id'], 'error' => $e->getMessage()]);
        }
    }
}
