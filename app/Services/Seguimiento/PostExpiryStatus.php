<?php

namespace App\Services\Seguimiento;

use Illuminate\Support\Carbon;

class PostExpiryStatus
{
    public const SOON_DAYS = 3;

    public readonly bool $hasDate;

    public readonly bool $isExpired;

    public readonly bool $isExpiringSoon;

    public readonly ?int $daysUntil;

    public function __construct(
        public readonly ?Carbon $expiresAt,
        public readonly int $soonDays = self::SOON_DAYS,
    ) {
        $this->hasDate = $expiresAt instanceof Carbon;

        if (! $this->hasDate) {
            $this->isExpired = false;
            $this->isExpiringSoon = false;
            $this->daysUntil = null;

            return;
        }

        $diff = now()->diffInDays($expiresAt, false);
        $this->daysUntil = (int) floor($diff);
        $this->isExpired = $expiresAt->isPast();
        $this->isExpiringSoon = ! $this->isExpired && $this->daysUntil <= $soonDays;
    }

    public static function from(mixed $expiresAt, int $soonDays = self::SOON_DAYS): self
    {
        return new self($expiresAt instanceof Carbon ? $expiresAt : null, $soonDays);
    }

    public function justExpiredSince(?Carbon $since): bool
    {
        if (! $this->hasDate || ! $this->isExpired || $since === null) {
            return false;
        }

        return $this->expiresAt->gt($since);
    }

    /**
     * @return array{expires_at:?string,is_expired:bool,is_expiring_soon:bool,days_until_expiry:?int}
     */
    public function toArray(): array
    {
        return [
            'expires_at' => $this->expiresAt?->toIso8601String(),
            'is_expired' => $this->isExpired,
            'is_expiring_soon' => $this->isExpiringSoon,
            'days_until_expiry' => $this->daysUntil,
        ];
    }
}
