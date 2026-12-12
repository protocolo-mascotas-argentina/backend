<?php

namespace App\Enums;

use App\Policies\PetPostPolicy;

/**
 * What a person may do with a pet post because of who they are to it, as
 * answered by {@see PetPostPolicy}. Staff permissions are checked separately by
 * each call site; these abilities only describe the family's relation.
 *
 * - {@see self::Own}: the account that holds the post — deleting it, paying
 *   and cancelling, credentials, calcos, the check-in and the family itself.
 * - {@see self::Manage}: everyone running the search day to day — editing,
 *   photos, messages, matches, status changes and every search tool.
 * - {@see self::Support}: a stranger backing someone else's active case.
 */
enum PetPostAbility: string
{
    case Own = 'own';
    case Manage = 'manage';
    case Support = 'support';
}
