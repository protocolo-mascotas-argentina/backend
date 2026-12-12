<?php

namespace App\Services\PhotoLookup;

use RuntimeException;

/**
 * A search that could not start for a reason the person can act on.
 */
class PhotoLookupRefused extends RuntimeException
{
    public const LIMIT_REACHED = 'limit_reached';

    public const UNREADABLE_PHOTOS = 'unreadable_photos';

    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function limitReached(): self
    {
        return new self(self::LIMIT_REACHED, 'Ya usaste las búsquedas por foto de este mes.');
    }

    /**
     * The same refusal, told after the browser extension's free credits for
     * the day were spent too.
     */
    public function afterFreeCredits(int $daily): self
    {
        return new self($this->reason, "Ya usaste los {$daily} créditos gratis de hoy de la extensión. ".$this->getMessage());
    }

    public static function unreadablePhotos(): self
    {
        return new self(self::UNREADABLE_PHOTOS, 'No pudimos leer las fotos. Probá con otras.');
    }
}
