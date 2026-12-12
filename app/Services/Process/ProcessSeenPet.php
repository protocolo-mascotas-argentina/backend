<?php

namespace App\Services\Process;

use App\Models\FormSubmission;

class ProcessSeenPet extends ProcessFormSubmission
{
    public function execute(FormSubmission $formSubmission): void
    {
        // Quick sightseeing forms (SP type) are stored as submissions only
        // They are not automatically processed into SeenPet entities
        // The sighting_datetime is stored in the payload for future use
        logger()->info('Quick sightseeing submission stored. No automatic processing.');

    }
}
