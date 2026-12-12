<?php

use BeyondCode\Comments\Comment;

return [

    /*
     * The comment class that should be used to store and retrieve
     * the comments.
     */
    'comment_class' => Comment::class,

    /*
     * The user model that should be used when associating comments with
     * commentators. If null, the default user provider from your
     * Laravel authentication configuration will be used.
     */
    'user_model' => null,

    /*
    |--------------------------------------------------------------------------
    | Comment Edit Time Window
    |--------------------------------------------------------------------------
    |
    | The number of minutes after creation that a user can edit their comment.
    | After this window expires, the comment can no longer be edited.
    |
    */

    'edit_time_window_minutes' => env('COMMENTS_EDIT_WINDOW', 30),

    /*
    |--------------------------------------------------------------------------
    | Comment Delete Time Window
    |--------------------------------------------------------------------------
    |
    | The number of minutes after creation that a user can delete their comment.
    | After this window expires, only admins/moderators can delete.
    |
    */

    'delete_time_window_minutes' => env('COMMENTS_DELETE_WINDOW', 60),

    /*
    |--------------------------------------------------------------------------
    | Maximum Edit Count
    |--------------------------------------------------------------------------
    |
    | The maximum number of times a comment can be edited. This prevents
    | excessive editing and maintains comment history integrity.
    |
    */

    'max_edits_allowed' => env('COMMENTS_MAX_EDITS', 3),

    /*
    |--------------------------------------------------------------------------
    | Post Owner Email Throttle
    |--------------------------------------------------------------------------
    |
    | Hours to wait before emailing the same post owner about a new comment on
    | the same post again. Comments that fall inside the window still raise a
    | bell notification. Set to 0 to email on every comment.
    |
    */

    'owner_email_throttle_hours' => env('COMMENTS_OWNER_EMAIL_THROTTLE_HOURS', 6),

];
