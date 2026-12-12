<?php

namespace App\Jobs\Exchange;

use App\Models\ExchangeOutboundMatch;
use App\Services\Exchange\Inbound\OutboundMatchSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends a verified coincidence to the partner's POST /matches.
 */
class SendOutboundMatchJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $outboundMatchId) {}

    public function handle(OutboundMatchSender $sender): void
    {
        $match = ExchangeOutboundMatch::query()->with(['inboundCase.partner', 'comparison.lostPet.petable', 'partner'])->find($this->outboundMatchId);

        if ($match !== null && $match->status !== ExchangeOutboundMatch::SENT) {
            $sender->send($match);
        }
    }
}
