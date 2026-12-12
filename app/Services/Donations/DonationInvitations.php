<?php

namespace App\Services\Donations;

use Illuminate\Support\Arr;

/**
 * Draws the donation line that rides along an outbound email.
 *
 * The lines live in `lang/es/donations.php` so the list can grow without
 * touching code, and one is picked at random per render: the same reader gets a
 * different reason to collaborate each time instead of learning to ignore one.
 */
class DonationInvitations
{
    public function enabled(): bool
    {
        return (bool) config('donations.enabled') && filled(config('donations.url')) && $this->lines() !== [];
    }

    /**
     * @return list<string>
     */
    public function lines(): array
    {
        $lines = __('donations.inspirations');

        if (! is_array($lines)) {
            return [];
        }

        return array_values(array_filter($lines, static fn ($line): bool => is_string($line) && trim($line) !== ''));
    }

    public function random(): ?DonationInvitation
    {
        if (! $this->enabled()) {
            return null;
        }

        return new DonationInvitation(
            line: (string) Arr::random($this->lines()),
            url: (string) config('donations.url'),
        );
    }
}
