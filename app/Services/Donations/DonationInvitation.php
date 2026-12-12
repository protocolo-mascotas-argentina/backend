<?php

namespace App\Services\Donations;

/**
 * One donation ask: the inspiration line that was drawn plus where it points.
 */
final class DonationInvitation
{
    public function __construct(
        public readonly string $line,
        public readonly string $url,
    ) {}
}
