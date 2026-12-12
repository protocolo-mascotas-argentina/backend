<?php

namespace App\Utils\Enums;

enum LinkVisibility: string
{
    case VISIBILITY_PUBLIC = 'P';
    case VISIBILITY_PRIVATE = 'V';

    public function isPublic(): bool
    {
        return $this === self::VISIBILITY_PUBLIC;
    }

    public function isPrivate(): bool
    {
        return $this === self::VISIBILITY_PRIVATE;
    }
}
