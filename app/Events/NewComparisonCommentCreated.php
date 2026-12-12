<?php

namespace App\Events;

use App\Models\PetComparison;
use BeyondCode\Comments\Comment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewComparisonCommentCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Comment $comment,
        public PetComparison $petComparison
    ) {
        //
    }
}
