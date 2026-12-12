<?php

namespace App\Enums;

/**
 * Why a lost pet's owner was alerted about a pair: the engine's structural
 * score alone, or photos that look alike while the structural score sat just
 * below the threshold. Kept on the pair to calibrate the escalation later.
 */
enum MatchAlertReason: string
{
    case Structural = 'structural';
    case Photo = 'photo';
}
