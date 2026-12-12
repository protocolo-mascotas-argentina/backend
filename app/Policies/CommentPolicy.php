<?php

namespace App\Policies;

use App\Models\User;
use BeyondCode\Comments\Comment;
use Carbon\Carbon;

class CommentPolicy
{
    /**
     * Determine if the user can update the comment.
     */
    public function update(User $user, Comment $comment): bool
    {
        // Must be comment author
        if ($comment->user_id !== $user->id) {
            return false;
        }

        // Check if within time window
        $editWindow = config('comments.edit_time_window_minutes', 30);
        $deadline = $comment->created_at->addMinutes($editWindow);

        if (Carbon::now()->greaterThan($deadline)) {
            return false;
        }

        // Check max edits
        $maxEdits = config('comments.max_edits_allowed', 3);
        if ($comment->edit_count >= $maxEdits) {
            return false;
        }

        return true;
    }

    /**
     * Determine if the user can delete the comment.
     */
    public function delete(User $user, Comment $comment): bool
    {
        // Must be comment author or admin/moderator
        if ($comment->user_id === $user->id) {
            // Check if within time window
            $deleteWindow = config('comments.delete_time_window_minutes', 60);
            $deadline = $comment->created_at->addMinutes($deleteWindow);

            return Carbon::now()->lessThanOrEqualTo($deadline);
        }

        // Admins/moderators can always delete
        return $user->hasRole(['admin', 'moderator']);
    }
}
