<?php

namespace App\Events;

use App\Models\PetComparison;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired the first time a lost vs found comparison scores above the match
 * threshold. Represents a fresh potential match the algorithm just surfaced;
 * listeners may alert admins or notify the owners of both posts.
 */
class PetMatchDetected
{
    use Dispatchable, SerializesModels;

    public function __construct(public PetComparison $petComparison) {}
}
