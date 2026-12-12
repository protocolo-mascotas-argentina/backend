<?php

namespace App\Events;

use App\Models\PosterImage;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PosterGenerated
{
    use Dispatchable, SerializesModels;

    public function __construct(public PosterImage $posterImage) {}
}
