<?php

namespace App\Utils\Enums;

enum BookletMode: string
{
    case GENERAL_PUBLIC = 'general-public';
    case MEMBERS_ONLY = 'members-only';
}
