<?php

namespace App\Utils\Enums;

enum AnnouncementType: string
{
    case NOTE = 'note';

    case INFO = 'info';

    case SUCCESS = 'success';

    case WARN = 'warn';

    case DANGER = 'danger';
}
