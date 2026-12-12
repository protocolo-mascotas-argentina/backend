<?php

namespace App\Services\QuickPost;

use App\Enums\NotificationType;
use App\Mail\CompleteYourPost;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostDraft;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\Mail;

/**
 * Asks the family of a quick post to complete it: a bell as soon as the post
 * is up, an email two hours later if anything is still missing, and one last
 * email a day later only if size or colour still are, since without them the
 * matching engine cannot compare the post at all.
 *
 * Emails go to the holder only (co-managers get the bell), and a lost post's
 * need its essentials grant, like every other automated lost-post email.
 */
class PostCompletionReminders
{
    public const FIRST_AFTER_HOURS = 2;

    public const LAST_CALL_AFTER_HOURS = 24;

    /**
     * Drafts older than this are left alone, so switching the reminders on
     * never mails a backlog.
     */
    private const LOOKBACK_DAYS = 3;

    public function __construct(
        private PostCompletion $completion,
        private UserNotifier $notifier,
    ) {}

    public function bell(LostPet|FoundPet|SeenPet $post): void
    {
        if ($post instanceof SeenPet || $post->petable === null || ! $this->cameFromQuickForm($post)) {
            return;
        }

        $gaps = $this->completion->gaps($post);

        if ($gaps === []) {
            return;
        }

        $name = $this->petName($post);

        foreach ($post->managers() as $manager) {
            $this->notifier->send(
                $manager,
                NotificationType::PostLifecycle,
                "Completá el aviso de {$name}",
                'Unos toques más y el buscador lo compara con muchos más casos.',
                route('pet.completion.show', $post->petable),
            );
        }
    }

    /**
     * @return array{first: int, last_call: int} emails sent
     */
    public function sendDue(): array
    {
        return [
            'first' => $this->sweep('completion_reminded_at', self::FIRST_AFTER_HOURS, lastCall: false),
            'last_call' => $this->sweep('completion_last_call_at', self::LAST_CALL_AFTER_HOURS, lastCall: true),
        ];
    }

    private function sweep(string $stampColumn, int $afterHours, bool $lastCall): int
    {
        $sent = 0;

        PostDraft::query()
            ->whereNotNull('submitted_at')
            ->whereNull($stampColumn)
            ->where('submitted_at', '<=', now()->subHours($afterHours))
            ->where('submitted_at', '>=', now()->subDays(self::LOOKBACK_DAYS))
            ->with(['formSubmission.reportable.petable.media', 'formSubmission.reportable.user'])
            ->each(function (PostDraft $draft) use ($stampColumn, $lastCall, &$sent): void {
                $draft->forceFill([$stampColumn => now()])->save();

                $sent += $this->remind($draft, $lastCall) ? 1 : 0;
            });

        return $sent;
    }

    private function remind(PostDraft $draft, bool $lastCall): bool
    {
        $post = $draft->formSubmission?->reportable;

        if (! ($post instanceof LostPet || $post instanceof FoundPet)
            || $post->status !== PostStatus::ACTIVE->value
            || $post->petable === null) {
            return false;
        }

        $gaps = $lastCall ? $this->completion->essentialGaps($post) : $this->completion->gaps($post);
        $holder = $post->user;

        if ($gaps === [] || ! $holder instanceof User || blank($holder->email)) {
            return false;
        }

        Mail::to($holder->email)->queue(new CompleteYourPost($post, $gaps, $lastCall));

        return true;
    }

    private function cameFromQuickForm(LostPet|FoundPet $post): bool
    {
        return PostDraft::query()->where('event_id', $post->token)->whereNotNull('submitted_at')->exists();
    }

    private function petName(LostPet|FoundPet $post): string
    {
        return trim((string) $post->pet_name) ?: ($post instanceof LostPet ? 'tu mascota' : 'la mascota');
    }
}
