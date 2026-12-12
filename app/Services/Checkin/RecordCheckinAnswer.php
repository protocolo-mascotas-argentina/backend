<?php

namespace App\Services\Checkin;

use App\Contracts\Heartbeatable;
use App\Events\PostCheckinAnswered;
use App\Models\PostCheckin;
use App\Utils\Enums\PostCheckinAnswer;
use App\Utils\Enums\PostStatus;

/**
 * Stores what the person answered and moves the post accordingly: a case that
 * is still open counts as a sign of life, a closing answer changes the status.
 *
 * A reunion is the exception — it is left to the reunion form, which collects
 * the story before closing the post.
 */
class RecordCheckinAnswer
{
    /**
     * Statuses a check-in answer is allowed to move the post out of. Anything
     * else was already resolved by someone else and is left alone.
     *
     * @var array<int, string>
     */
    private const OPEN_STATUSES = [
        PostStatus::ACTIVE->value,
        PostStatus::EXPIRED->value,
        PostStatus::UNREACHABLE->value,
    ];

    public function handle(PostCheckin $checkin, PostCheckinAnswer $answer, ?string $note = null): void
    {
        $note = trim((string) $note);

        $checkin->update([
            'answer' => $answer,
            'note' => $note !== '' ? $note : null,
            'responded_at' => now(),
        ]);

        $post = $checkin->post;

        if ($post === null) {
            PostCheckinAnswered::dispatch($checkin, $answer);

            return;
        }

        if ($post instanceof Heartbeatable) {
            $post->recordHeartbeat();
        }

        $status = $answer->resultingStatus();
        $appliedStatus = null;

        if ($status !== null && $answer !== PostCheckinAnswer::Reunited && in_array($post->status, self::OPEN_STATUSES, true)) {
            $post->update(['status' => $status->value]);
            $appliedStatus = $status;
        }

        activity()
            ->performedOn($post)
            ->withProperties([
                'type' => 'info',
                'answer' => $answer->value,
                'checkin_id' => $checkin->id,
            ])
            ->log('respondió el chequeo de estado: '.$answer->label());

        PostCheckinAnswered::dispatch($checkin, $answer, $appliedStatus);
    }
}
