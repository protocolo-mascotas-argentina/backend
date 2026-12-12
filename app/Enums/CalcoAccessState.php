<?php

namespace App\Enums;

/**
 * Where a visitor stands on the way to downloading the print files, which is
 * what the download button on the calco page says and does.
 */
enum CalcoAccessState: string
{
    case Guest = 'guest';
    case Blocked = 'blocked';
    case Pending = 'pending';
    case Approved = 'approved';
    case CanRequest = 'can_request';
}
