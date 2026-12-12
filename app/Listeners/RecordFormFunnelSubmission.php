<?php

namespace App\Listeners;

use App\Events\FormSubmitted;
use App\Services\Forms\FormFunnel;

class RecordFormFunnelSubmission
{
    public function __construct(private FormFunnel $funnel) {}

    public function handle(FormSubmitted $event): void
    {
        $this->funnel->submitted($event->submission);
    }
}
