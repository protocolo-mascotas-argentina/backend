<?php

namespace App\Traits;

use App\Services\Renewal\PostRenewalService;
use Illuminate\Support\Carbon;

trait HasRenewalWindow
{
    public function renewalDays(): int
    {
        return app(PostRenewalService::class)->daysFor($this);
    }

    public function renewalExpiresAt(): Carbon
    {
        return app(PostRenewalService::class)->nextExpiryFor($this);
    }

    public function renewalWindowLabel(): string
    {
        return app(PostRenewalService::class)->windowLabelFor($this);
    }
}
