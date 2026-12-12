<?php

namespace App\Events;

use App\Models\MessageReport;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageReported
{
    use Dispatchable, SerializesModels;

    public function __construct(public MessageReport $report) {}
}
