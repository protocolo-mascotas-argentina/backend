<?php

namespace App\Console\Commands;

use App\Models\PetComparison;
use App\Notifications\PotentialMatchFound;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class TestTelegram extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-telegram';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $petComparison = PetComparison::first();

        Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
            ->notify(new PotentialMatchFound($petComparison));
    }
}
