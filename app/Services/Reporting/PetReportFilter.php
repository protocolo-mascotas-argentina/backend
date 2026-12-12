<?php

namespace App\Services\Reporting;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class PetReportFilter extends Data
{
    public function __construct(
        public ?string $type = null,              // 'lost', 'found', etc.
        public ?string $preset = 'this_week',     // default: this week
    ) {}

    public function dateRange(): array
    {
        $now = CarbonImmutable::now();

        return match ($this->preset) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            'yesterday' => [$now->subDay()->startOfDay(), $now->subDay()->endOfDay()],
            'this_week' => [$now->subDays(7)->startOfDay(), $now->endOfDay()],
            'last_month' => [$now->subMonth()->startOfMonth(), $now->subMonth()->endOfMonth()],
            'last_cut' => [
                $now->copy()->previous(Carbon::MONDAY)->startOfDay()->subWeek(),
                $now->copy()->previous(Carbon::MONDAY)->startOfDay(),
            ],
            'last_cut_prev' => [
                $now->copy()->previous(Carbon::MONDAY)->startOfDay(),
                $now->copy()->next(Carbon::MONDAY)->startOfDay(),
            ],
            default => [$now->subDays(7)->startOfDay(), $now->endOfDay()],
        };
    }

    public function isLost(): bool
    {
        return $this->type === 'lost' || $this->type === null;
    }

    public function isFound(): bool
    {
        return $this->type === 'found' || $this->type === null;
    }

    public function isReunited(): bool
    {
        return $this->type === 'reunited' || $this->type === null;
    }
}
