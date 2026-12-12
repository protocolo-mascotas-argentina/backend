<?php

namespace App\Events;

use App\Models\FormSubmission;
use App\Models\Pet;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired right after a reunion form is submitted from a pet profile, regardless of
 * whether it was processed on the spot (authenticated reporter) or parked for
 * moderator approval (guest reporter). Listeners alert the staff so the pending
 * queue never goes unnoticed.
 */
class ReunitedPetSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public FormSubmission $submission,
        public Pet $pet,
        public bool $pendingApproval,
    ) {}
}
