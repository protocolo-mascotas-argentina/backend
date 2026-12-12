<?php

namespace App\Enums;

/**
 * Why a gathering was offered as a collaborator on a case.
 */
enum InstagramCollaboratorReason: string
{
    /**
     * The gathering took the lost or found case on (gathering_lost_pet / found_pet_gathering, active).
     */
    case Assigned = 'assigned';

    /**
     * The case is inside the gathering's radius.
     */
    case Nearby = 'nearby';

    /**
     * Staff added it by hand on the preview.
     */
    case Staff = 'staff';
}
