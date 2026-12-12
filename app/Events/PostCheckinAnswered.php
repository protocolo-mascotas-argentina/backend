<?php

namespace App\Events;

use App\Models\PostCheckin;
use App\Utils\Enums\PostCheckinAnswer;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * The person behind a case answered the "¿seguís ahí?" check-in. Carries the
 * status the answer moved the post to, when it moved one, because the post is
 * already saved by the time anyone listens.
 */
class PostCheckinAnswered
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public PostCheckin $checkin,
        public PostCheckinAnswer $answer,
        public ?PostStatus $appliedStatus = null,
    ) {}
}
