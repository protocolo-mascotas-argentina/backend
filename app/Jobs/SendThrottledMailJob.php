<?php

namespace App\Jobs;

use App\Jobs\Concerns\ThrottledByEmailBudget;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Carries one outbound email through the global send budget. Over budget the
 * job releases itself back to the queue instead of blocking the caller, so a
 * bulk run drains at the provider's pace rather than all at once.
 */
class SendThrottledMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ThrottledByEmailBudget;

    /**
     * @param  string|array<int, string>|null  $to
     */
    public function __construct(
        public Mailable $mailable,
        public string|array|null $to = null,
    ) {}

    public function handle(): void
    {
        if ($this->to === null) {
            Mail::send($this->mailable);

            return;
        }

        Mail::to($this->to)->send($this->mailable);
    }
}
