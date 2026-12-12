<?php

use App\Services\Journey\Handlers\CheckMatchesStep;
use App\Services\Journey\Handlers\GeneratePosterStep;
use App\Services\Journey\Handlers\ImprovePhotoStep;
use App\Services\Journey\Handlers\OutreachGroupsStep;
use App\Services\Journey\Handlers\RenewPostStep;
use App\Services\Journey\Handlers\ShareWhatsAppStep;
use App\Services\Journey\Handlers\WatchVideoStep;

return [
    /*
    |--------------------------------------------------------------------------
    | Step Handlers
    |--------------------------------------------------------------------------
    | Maps a journey step's `action_key` to the class that gives it a call to
    | action and, where the platform can tell, notices the family already did it.
    | Steps themselves are database rows the team writes; this map is the code
    | side of the contract, so a key listed here gets behaviour and a key missing
    | from here is informational only.
    |
    | Handlers must implement App\Contracts\JourneyStepHandler.
    */
    'handlers' => [
        'poster' => GeneratePosterStep::class,
        'outreach_groups' => OutreachGroupsStep::class,
        'share_whatsapp' => ShareWhatsAppStep::class,
        'check_matches' => CheckMatchesStep::class,
        'renew_post' => RenewPostStep::class,
        'improve_photo' => ImprovePhotoStep::class,
        'watch_video' => WatchVideoStep::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Email
    |--------------------------------------------------------------------------
    | The journey rides the existing pet search reminder digest rather than
    | opening a fourth mail stream, so `max_steps_per_email` is what the digest
    | shows before it starts to read like a homework list.
    */
    'email' => [
        'max_steps_per_email' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Snooze
    |--------------------------------------------------------------------------
    | How long "para más adelante" hides a step from the checklist and the mail.
    */
    'snooze_days' => 7,
];
