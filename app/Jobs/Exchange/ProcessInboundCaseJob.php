<?php

namespace App\Jobs\Exchange;

use App\Models\ExchangeInboundCase;
use App\Services\Exchange\Inbound\InboundCases;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Processes a found case a partner pushed: photos, duplicate check, then
 * publish, hold or update. A burst of pushes for the same case collapses into
 * one run, which reads the latest document.
 */
class ProcessInboundCaseJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $inboundCaseId) {}

    public function uniqueId(): string
    {
        return (string) $this->inboundCaseId;
    }

    public function handle(InboundCases $cases): void
    {
        $inbound = ExchangeInboundCase::query()->with('partner')->find($this->inboundCaseId);

        if ($inbound !== null) {
            $cases->process($inbound);
        }
    }
}
