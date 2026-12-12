<?php

namespace App\Console\Commands\Support;

use App\Services\Mail\OutboundMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;

class ShowEmailBudget extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:email-budget';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show how much of the global outbound email budget is left and how many emails are waiting';

    public function handle(): int
    {
        $perHour = (int) config('biz.email.max_per_hour');
        $perMinute = (int) config('biz.email.max_per_minute');
        $queue = (string) config('biz.email.queue');
        $priorityQueue = (string) config('biz.email.priority_queue');

        $this->table(['Límite', 'Máximo', 'Disponible'], [
            ['Por hora', $perHour, RateLimiter::remaining(OutboundMail::counterFor(OutboundMail::HOURLY_KEY), $perHour)],
            ['Por minuto', $perMinute, RateLimiter::remaining(OutboundMail::counterFor(OutboundMail::MINUTE_KEY), $perMinute)],
        ]);

        $this->line("Cola '{$priorityQueue}': ".Queue::size($priorityQueue).' email(s) esperando.');
        $this->line("Cola '{$queue}': ".Queue::size($queue).' email(s) esperando.');

        if (RateLimiter::remaining(OutboundMail::counterFor(OutboundMail::HOURLY_KEY), $perHour) <= 0) {
            $this->warn('Presupuesto horario agotado: los envíos se están reencolando.');
        }

        return self::SUCCESS;
    }
}
