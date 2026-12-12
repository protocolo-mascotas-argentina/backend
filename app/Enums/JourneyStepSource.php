<?php

namespace App\Enums;

/**
 * Whether a step was ticked by a person or detected by the platform. Auto
 * completions come from a handler noticing the work was already done — the
 * poster exists, the group was published in — so the family is never asked for
 * something they already did.
 */
enum JourneyStepSource: string
{
    case Manual = 'M';
    case Auto = 'A';
}
