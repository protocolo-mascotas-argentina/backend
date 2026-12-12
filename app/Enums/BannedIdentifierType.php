<?php

namespace App\Enums;

/**
 * What a ban-list entry blocks: an email address (normalized, stored hashed)
 * or the account id a social login hands back.
 */
enum BannedIdentifierType: string
{
    case Email = 'email';
    case Google = 'google';
    case Facebook = 'facebook';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Google => 'Google',
            self::Facebook => 'Facebook',
        };
    }
}
